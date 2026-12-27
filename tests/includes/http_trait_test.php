<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\includes;

use alfredoramos\cloudflare\includes\http_trait;

/**
 * @group includes
 */
class http_trait_test extends \phpbb_test_case
{
	public function test_http_client_reuses_matching_options()
	{
		$client_provider = new class
		{
			use http_trait;

			public function client(array $options)
			{
				return $this->get_client($options);
			}
		};

		$options = ['connect_timeout' => 5, 'timeout' => 10];
		$client = $client_provider->client($options);

		$this->assertSame($client, $client_provider->client($options));
		$this->assertSame(5, $client->getConfig('connect_timeout'));
		$this->assertSame(10, $client->getConfig('timeout'));
		$this->assertFalse($client->getConfig('allow_redirects'));
		$this->assertFalse(property_exists($client_provider, 'client_opts'));
	}
}
