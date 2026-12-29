<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\cron\task;

use alfredoramos\cloudflare\cron\task\update_ip_ranges;
use alfredoramos\cloudflare\includes\helper;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use phpbb\config\config;

class update_ip_ranges_fixture extends update_ip_ranges
{
	public Client $http_client;
	public array $requests = [];

	public function __construct(config $config, helper $helper)
	{
		parent::__construct($config, $helper);
	}

	protected function get_client(?array $opts = null): Client
	{
		$this->client = $this->http_client;

		return $this->http_client;
	}
}

/**
 * @group cron
 */
class update_ip_ranges_test extends \phpbb_test_case
{
	public function test_should_run_once_per_day()
	{
		$recent_config = $this->createMock(config::class);
		$recent_config->method('offsetGet')->with('cloudflare_ip_ranges_last_check')->willReturn(time() - 3600);

		$due_config = $this->createMock(config::class);
		$due_config->method('offsetGet')->with('cloudflare_ip_ranges_last_check')->willReturn(time() - 86401);

		$helper = $this->createMock(helper::class);

		$this->assertFalse((new update_ip_ranges($recent_config, $helper))->should_run());
		$this->assertTrue((new update_ip_ranges($due_config, $helper))->should_run());
	}

	public function test_run_updates_changed_ranges_only_after_both_lists_are_valid()
	{
		$config_values = [
			'cloudflare_ip_ranges_last_check' => 0,
			'cloudflare_ipv4_ranges' => '192.0.2.0/24',
			'cloudflare_ipv6_ranges' => '2001:db8::/32'
		];
		$writes = [];
		$task = $this->create_task(
			$config_values,
			$writes,
			[
				new Response(200, [], "173.245.48.0/20\n103.21.244.0/22\n"),
				new Response(200, [], "2400:cb00::/32\n2606:4700::/32\n")
			]
		);

		$task->run();

		$this->assertSame('173.245.48.0/20,103.21.244.0/22', $config_values['cloudflare_ipv4_ranges']);
		$this->assertSame('2400:cb00::/32,2606:4700::/32', $config_values['cloudflare_ipv6_ranges']);
		$this->assertArrayHasKey('cloudflare_ip_ranges_last_check', $writes);
		$this->assertArrayHasKey('cloudflare_ipv4_ranges', $writes);
		$this->assertArrayHasKey('cloudflare_ipv6_ranges', $writes);
		$this->assertSame('https://www.cloudflare.com/ips-v4', (string) $task->requests[0]['request']->getUri());
		$this->assertSame('https://www.cloudflare.com/ips-v6', (string) $task->requests[1]['request']->getUri());
	}

	public function test_run_preserves_current_ranges_when_response_is_invalid()
	{
		$config_values = [
			'cloudflare_ip_ranges_last_check' => 0,
			'cloudflare_ipv4_ranges' => '192.0.2.0/24',
			'cloudflare_ipv6_ranges' => '2001:db8::/32'
		];
		$writes = [];
		$task = $this->create_task(
			$config_values,
			$writes,
			[
				new Response(200, [], "0.0.0.0/0\n"),
				new Response(200, [], "2400:cb00::/32\n")
			]
		);

		$task->run();

		$this->assertSame('192.0.2.0/24', $config_values['cloudflare_ipv4_ranges']);
		$this->assertSame('2001:db8::/32', $config_values['cloudflare_ipv6_ranges']);
		$this->assertSame(['cloudflare_ip_ranges_last_check'], array_keys($writes));
	}

	public function test_run_does_not_rewrite_unchanged_ranges()
	{
		$config_values = [
			'cloudflare_ip_ranges_last_check' => 0,
			'cloudflare_ipv4_ranges' => '173.245.48.0/20',
			'cloudflare_ipv6_ranges' => '2400:cb00::/32'
		];
		$writes = [];
		$task = $this->create_task(
			$config_values,
			$writes,
			[
				new Response(200, [], "173.245.48.0/20\n"),
				new Response(200, [], "2400:cb00::/32\n")
			]
		);

		$task->run();

		$this->assertSame(['cloudflare_ip_ranges_last_check'], array_keys($writes));
	}

	private function create_task(array &$config_values, array &$writes, array $responses): update_ip_ranges_fixture
	{
		$config = $this->createMock(config::class);
		$config->method('offsetGet')->willReturnCallback(
			static fn(string $key) => $config_values[$key] ?? null
		);
		$config->method('set')->willReturnCallback(
			static function (string $key, $value) use (&$config_values, &$writes): void {
				$config_values[$key] = $value;
				$writes[$key] = $value;
			}
		);

		$helper = $this->createMock(helper::class);
		$helper->method('is_public_network')->willReturnCallback(
			static fn(string $range, int $minimum_ipv4_prefix, int $minimum_ipv6_prefix): bool => in_array($range, [
				'173.245.48.0/20',
				'103.21.244.0/22',
				'2400:cb00::/32',
				'2606:4700::/32'
			], true)
		);

		$task = new update_ip_ranges_fixture($config, $helper);
		$stack = HandlerStack::create(new MockHandler($responses));
		$stack->push(Middleware::history($task->requests));
		$task->http_client = new Client(['handler' => $stack]);

		return $task;
	}
}
