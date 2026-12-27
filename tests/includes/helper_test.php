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
use phpbb\captcha\factory as captcha_factory;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\request\request;
use phpbb\routing\helper as routing_helper;
use phpbb\template\template;

/**
 * @group includes
 */
class helper_test extends \phpbb_test_case
{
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

	private function create_helper(array $server_values): helper
	{
		$request = $this->createMock(request::class);
		$request->method('server')->willReturnCallback(
			static fn(string $key) => $server_values[$key] ?? ''
		);

		return new helper(
			$this->createMock(config::class),
			$request,
			$this->createMock(language::class),
			$this->createMock(template::class),
			$this->createMock(routing_helper::class),
			$this->createMock(captcha_factory::class),
			$this->createMock(cloudflare::class)
		);
	}
}
