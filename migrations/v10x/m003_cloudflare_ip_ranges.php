<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\migrations\v10x;

use phpbb\db\migration\migration;

class m003_cloudflare_ip_ranges extends migration
{
	/**
	 * Add configurable Cloudflare proxy ranges and cron schedule.
	 *
	 * @return array
	 */
	public function update_data()
	{
		$ipv4_ranges = implode(',', [
			'173.245.48.0/20',
			'103.21.244.0/22',
			'103.22.200.0/22',
			'103.31.4.0/22',
			'141.101.64.0/18',
			'108.162.192.0/18',
			'190.93.240.0/20',
			'188.114.96.0/20',
			'197.234.240.0/22',
			'198.41.128.0/17',
			'162.158.0.0/15',
			'104.16.0.0/13',
			'104.24.0.0/14',
			'172.64.0.0/13',
			'131.0.72.0/22'
		]);
		$ipv6_ranges = implode(',', [
			'2400:cb00::/32',
			'2606:4700::/32',
			'2803:f800::/32',
			'2405:b500::/32',
			'2405:8100::/32',
			'2a06:98c0::/29',
			'2c0f:f248::/32'
		]);

		return [
			[
				'config.add',
				['cloudflare_ipv4_ranges', $ipv4_ranges]
			],
			[
				'config.add',
				['cloudflare_ipv6_ranges', $ipv6_ranges]
			],
			[
				'config.add',
				['cloudflare_ip_ranges_last_check', 0]
			]
		];
	}
}
