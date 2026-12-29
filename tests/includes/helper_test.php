<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\includes;

use alfredoramos\cloudflare\includes\cloudflare;
use alfredoramos\cloudflare\includes\helper;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use phpbb\captcha\factory as captcha_factory;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\request\request;
use phpbb\routing\helper as routing_helper;
use phpbb\template\template;

class helper_http_fixture extends helper
{
	public Client $http_client;
	public ?array $resolved_addresses = null;
	public array $requests = [];

	protected function resolve_public_addresses(string $host): ?array
	{
		if (filter_var($host, FILTER_VALIDATE_IP) !== false)
		{
			return parent::resolve_public_addresses($host);
		}

		return $this->resolved_addresses;
	}

	protected function get_client(?array $opts = null): Client
	{
		$this->client = $this->http_client;

		return $this->http_client;
	}
}

/**
 * @group includes
 */
class helper_test extends \phpbb_test_case
{
	public function test_public_network_validation_rejects_reserved_ranges()
	{
		$helper = $this->create_helper([]);

		$this->assertFalse($helper->is_public_network('0.0.0.0/0', 13, 29));
		$this->assertFalse($helper->is_public_network('100.64.0.0/10', 13, 29));
		$this->assertFalse($helper->is_public_network('192.0.0.0/13', 13, 29));
		$this->assertFalse($helper->is_public_network('2002::/29', 13, 29));
		$this->assertTrue($helper->is_public_network('104.16.0.0/13', 13, 29));
		$this->assertTrue($helper->is_public_network('2400:cb00::/32', 13, 29));
	}

	public function test_original_visitor_ip_requires_cloudflare_peer()
	{
		$helper = $this->create_helper([
			'HTTP_CF_CONNECTING_IP' => '203.0.113.9',
			'HTTP_CF_RAY' => 'ray-id',
			'REMOTE_ADDR' => '172.64.1.1'
		]);
		$this->assertSame('203.0.113.9', $helper->original_visitor_ip());

		$helper = $this->create_helper([
			'HTTP_CF_CONNECTING_IP' => '2001:db8::9',
			'HTTP_CF_RAY' => 'ray-id',
			'REMOTE_ADDR' => '2400:cb00::1'
		]);
		$this->assertSame('2001:db8::9', $helper->original_visitor_ip());

		$helper = $this->create_helper([
			'HTTP_CF_CONNECTING_IP' => '203.0.113.9',
			'HTTP_CF_RAY' => 'ray-id',
			'REMOTE_ADDR' => '203.0.113.10'
		]);
		$this->assertNull($helper->original_visitor_ip());
	}

	public function test_original_visitor_ip_uses_configured_ranges()
	{
		$helper = $this->create_helper([
			'HTTP_CF_CONNECTING_IP' => '203.0.113.9',
			'HTTP_CF_RAY' => 'ray-id',
			'REMOTE_ADDR' => '192.0.2.10'
		], new config([
			'cloudflare_ipv4_ranges' => '192.0.2.0/24',
			'cloudflare_ipv6_ranges' => ''
		]));

		$this->assertSame('203.0.113.9', $helper->original_visitor_ip());
	}

	public function test_is_domain_protected_rejects_loopback_addresses()
	{
		$helper = $this->create_http_helper([]);

		$this->assertFalse($helper->is_domain_protected('http://127.0.0.1'));
		$this->assertFalse($helper->is_domain_protected('http://[::1]'));
		$this->assertSame([], $helper->requests);
	}

	public function test_is_domain_protected_rejects_private_dns_results()
	{
		$helper = $this->create_http_helper(['1.1.1.1', '10.0.0.1']);

		$this->assertFalse($helper->is_domain_protected('https://board.example.com'));
		$this->assertSame([], $helper->requests);
	}

	public function test_is_domain_protected_pins_public_dns_result_and_bounds_requests()
	{
		if (!extension_loaded('curl'))
		{
			$this->markTestSkipped('The hostname request requires the cURL extension for DNS pinning.');
		}

		$helper = $this->create_http_helper(['1.1.1.1']);

		$this->assertTrue($helper->is_domain_protected('https://board.example.com'));
		$this->assertCount(1, $helper->requests);
		$this->assertSame('https://board.example.com/cdn-cgi/trace', (string) $helper->requests[0]['request']->getUri());
		$this->assertSame(
			['board.example.com:443:1.1.1.1'],
			$helper->requests[0]['options']['curl'][CURLOPT_RESOLVE]
		);
		$this->assertSame(5, $helper->requests[0]['options']['connect_timeout']);
		$this->assertSame(10, $helper->requests[0]['options']['timeout']);
	}

	private function create_http_helper(array $resolved_addresses): helper_http_fixture
	{
		$helper = new helper_http_fixture(
			new config([]),
			$this->createMock(request::class),
			$this->createMock(language::class),
			$this->createMock(template::class),
			$this->createMock(routing_helper::class),
			$this->createMock(captcha_factory::class),
			$this->createMock(cloudflare::class)
		);
		$helper->resolved_addresses = $resolved_addresses;

		$stack = HandlerStack::create(new MockHandler([
			new Response(200, ['Server' => 'cloudflare'])
		]));
		$stack->push(Middleware::history($helper->requests));
		$helper->http_client = new Client(['handler' => $stack]);

		return $helper;
	}

	private function create_helper(array $server_values, ?config $config = null): helper
	{
		$request = $this->createMock(request::class);
		$request->method('server')->willReturnCallback(
			static fn(string $key) => $server_values[$key] ?? ''
		);

		return new helper(
			$config ?? new config([
				'cloudflare_ipv4_ranges' => '172.64.0.0/13',
				'cloudflare_ipv6_ranges' => '2400:cb00::/32'
			]),
			$request,
			$this->createMock(language::class),
			$this->createMock(template::class),
			$this->createMock(routing_helper::class),
			$this->createMock(captcha_factory::class),
			$this->createMock(cloudflare::class)
		);
	}
}
