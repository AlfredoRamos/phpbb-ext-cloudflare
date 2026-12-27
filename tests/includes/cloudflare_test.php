<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\includes;

use alfredoramos\cloudflare\includes\cloudflare;

/**
 * @group includes
 */
class cloudflare_test extends \phpbb_test_case
{
	public function test_find_ruleset_requires_all_filters()
	{
		$client = $this->create_client([
			[
				'id' => 'custom-ruleset',
				'kind' => 'custom',
				'phase' => 'http_request_firewall_custom'
			],
			[
				'id' => 'zone-ruleset',
				'kind' => 'zone',
				'phase' => 'http_request_firewall_custom'
			]
		]);

		$this->assertSame(
			'zone-ruleset',
			$client->find_ruleset([
				'kind' => 'zone',
				'phase' => 'http_request_firewall_custom'
			], true)['result'][0]['id']
		);
	}

	public function test_find_ruleset_returns_empty_when_no_zone_entrypoint_exists()
	{
		$client = $this->create_client([
			[
				'id' => 'custom-ruleset',
				'kind' => 'custom',
				'phase' => 'http_request_firewall_custom'
			]
		]);

		$this->assertSame(
			['result' => []],
			$client->find_ruleset([
				'kind' => 'zone',
				'phase' => 'http_request_firewall_custom'
			], true)
		);
	}

	public function test_find_ruleset_rules_returns_empty_when_only_custom_rules_exist()
	{
		$client = $this->create_client([], [
			'result' => [
				'rules' => [
					[
						'id' => 'existing-rule',
						'description' => 'custom WAF rule'
					]
				]
			]
		]);

		$this->assertSame(
			['result' => ['rules' => []]],
			$client->find_ruleset_rules('ruleset-id', ['description' => 'phpbb:firewall'])
		);
	}

	private function create_client(array $rulesets, array $ruleset = []): cloudflare
	{
		return new class($rulesets, $ruleset) extends cloudflare
		{
			private array $rulesets;
			private array $ruleset;

			public function __construct(array $rulesets, array $ruleset)
			{
				parent::__construct('api-token', 'zone-id');
				$this->rulesets = $rulesets;
				$this->ruleset = $ruleset;
			}

			public function get_rulesets(): array
			{
				return ['success' => true, 'result' => $this->rulesets];
			}

			public function get_ruleset(string $ruleset_id = ''): array
			{
				return ['success' => true] + $this->ruleset;
			}
		};
	}
}
