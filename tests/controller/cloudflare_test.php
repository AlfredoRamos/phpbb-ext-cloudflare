<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\controller;

use alfredoramos\cloudflare\controller\cloudflare as cloudflare_controller;
use alfredoramos\cloudflare\includes\cloudflare as cloudflare_client;
use alfredoramos\cloudflare\includes\helper;
use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log;
use phpbb\request\request;
use phpbb\user;

/**
 * @group controller
 */
class cloudflare_test extends \phpbb_test_case
{
	public function test_sync_updates_existing_firewall_rule_without_resetting_its_position()
	{
		$auth = $this->createMock(auth::class);
		$auth->method('acl_get')->with('a_')->willReturn(true);

		$config = $this->createMock(config::class);
		$config->method('offsetGet')->willReturnMap([
			['cloudflare_api_token', 'api-token'],
			['cloudflare_zone_id', 'zone-id']
		]);

		$request = $this->createMock(request::class);
		$request->method('is_ajax')->willReturn(true);

		$language = $this->createMock(language::class);
		$language->method('lang')->willReturnArgument(0);

		$user = $this->createMock(user::class);
		$user->data = [
			'user_type' => USER_FOUNDER,
			'user_id' => 1,
			'user_form_salt' => 'test-form-salt'
		];
		$user->ip = '127.0.0.1';

		$client = new class extends cloudflare_client
		{
			public function set_options(array $opts = []): void
			{
			}

			public function find_ruleset(array $opts = [], bool $match_all = false): array
			{
				return ['result' => [['id' => 'existing-ruleset']]];
			}

			public function find_ruleset_rules(string $ruleset_id = null, array $opts = [], bool $match_all = false): array
			{
				return ['result' => ['rules' => [['id' => 'existing-rule']]]];
			}

			public array $updated_data = [];

			public function update_ruleset_rules(string $ruleset_id = '', string $rule_id = '', array $data = []): array
			{
				$this->updated_data = $data;

				return [
					'success' => true,
					'result' => [
						'id' => $ruleset_id,
						'rules' => [['id' => $rule_id]]
					]
				];
			}
		};

		$controller = new cloudflare_controller(
			$auth,
			$config,
			$request,
			$language,
			$user,
			$this->createMock(log::class),
			$client,
			$this->createMock(helper::class)
		);

		$had_global_user = array_key_exists('user', $GLOBALS);
		$global_user = $GLOBALS['user'] ?? null;
		$GLOBALS['user'] = $user;

		try
		{
			$response = $controller->sync_ruleset_rules(
				'firewall',
				generate_link_hash('cloudflare_firewall_sync_ruleset_rules')
			);
		}
		finally
		{
			if ($had_global_user)
			{
				$GLOBALS['user'] = $global_user;
			}
			else
			{
				unset($GLOBALS['user']);
			}
		}

		$this->assertSame(200, $response->getStatusCode());
		$this->assertArrayNotHasKey('position', $client->updated_data);
		$this->assertSame([
			'success' => true,
			'type' => 'firewall',
			'ruleset_id' => 'existing-ruleset',
			'ruleset_rules_id' => 'existing-rule'
		], json_decode($response->getContent(), true));
	}
}
