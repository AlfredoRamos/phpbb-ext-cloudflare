<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\cron\task;

use alfredoramos\cloudflare\includes\http_trait;
use alfredoramos\cloudflare\includes\helper;
use GuzzleHttp\Exception\GuzzleException;
use phpbb\config\config;
use phpbb\cron\task\base;

class update_ip_ranges extends base
{
	use http_trait;

	private const CHECK_INTERVAL = 86400;
	private const MAX_RESPONSE_SIZE = 16384;
	private const MIN_IPV4_PREFIX = 13;
	private const MIN_IPV6_PREFIX = 29;

	/** @var config */
	protected config $config;

	/** @var helper */
	protected helper $helper;

	/**
	 * @param config $config
	 * @param helper $helper
	 */
	public function __construct(config $config, helper $helper)
	{
		$this->config = $config;
		$this->helper = $helper;
	}

	/**
	 * {@inheritdoc}
	 */
	public function should_run()
	{
		$last_check = (int) ($this->config->offsetGet('cloudflare_ip_ranges_last_check') ?? 0);

		return $last_check === 0 || time() >= $last_check + self::CHECK_INTERVAL;
	}

	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		$this->config->set('cloudflare_ip_ranges_last_check', time());

		$ipv4_ranges = $this->fetch_ranges('https://www.cloudflare.com/ips-v4', FILTER_FLAG_IPV4);
		$ipv6_ranges = $this->fetch_ranges('https://www.cloudflare.com/ips-v6', FILTER_FLAG_IPV6);

		if ($ipv4_ranges === null || $ipv6_ranges === null)
		{
			return;
		}

		$ipv4_value = implode(',', $ipv4_ranges);
		$ipv6_value = implode(',', $ipv6_ranges);

		if (strlen($ipv4_value) > 255 || strlen($ipv6_value) > 255)
		{
			error_log('Cloudflare IP range refresh failed: received ranges exceed configuration storage limits.');
			return;
		}

		if ($this->config->offsetGet('cloudflare_ipv4_ranges') !== $ipv4_value)
		{
			$this->config->set('cloudflare_ipv4_ranges', $ipv4_value);
		}

		if ($this->config->offsetGet('cloudflare_ipv6_ranges') !== $ipv6_value)
		{
			$this->config->set('cloudflare_ipv6_ranges', $ipv6_value);
		}
	}

	/**
	 * Fetch and validate a Cloudflare IP range list.
	 *
	 * @param string $url
	 * @param int $ip_filter
	 *
	 * @return null|array
	 */
	private function fetch_ranges(string $url, int $ip_filter): ?array
	{
		try
		{
			$response = $this->get_client()->request('GET', $url, [
				'connect_timeout' => 5,
				'timeout' => 10,
				'stream' => true
			]);
		}
		catch (GuzzleException $ex)
		{
			error_log(sprintf('Cloudflare IP range refresh failed for %s (%s).', $url, get_class($ex)));
			return null;
		}

		if ($response->getStatusCode() !== 200)
		{
			error_log('Cloudflare IP range refresh failed: Cloudflare returned HTTP ' . $response->getStatusCode() . '.');
			return null;
		}

		$body = $response->getBody();
		$content = '';

		while (!$body->eof())
		{
			$remaining = self::MAX_RESPONSE_SIZE + 1 - strlen($content);

			if ($remaining <= 0)
			{
				error_log('Cloudflare IP range refresh failed: response exceeded the size limit.');
				return null;
			}

			$content .= $body->read(min(4096, $remaining));
		}

		if (strlen($content) > self::MAX_RESPONSE_SIZE)
		{
			error_log('Cloudflare IP range refresh failed: response exceeded the size limit.');
			return null;
		}

		$lines = preg_split('/\r\n|\r|\n/', trim($content));
		$ranges = [];

		foreach ($lines as $line)
		{
			$line = trim($line);

			if (!$this->is_valid_range($line, $ip_filter))
			{
				error_log('Cloudflare IP range refresh failed: response contained an invalid IP range.');
				return null;
			}

			$ranges[] = $line;
		}

		return empty($ranges) ? null : array_values(array_unique($ranges));
	}

	/**
	 * Validate a CIDR string and its address family.
	 *
	 * @param string $range
	 * @param int $ip_filter
	 *
	 * @return bool
	 */
	private function is_valid_range(string $range, int $ip_filter): bool
	{
		$is_public = $this->helper->is_public_network(
			$range,
			self::MIN_IPV4_PREFIX,
			self::MIN_IPV6_PREFIX
		);

		$is_valid = filter_var(explode('/', $range, 2)[0], FILTER_VALIDATE_IP, $ip_filter) !== false;

		return $is_public && $is_valid;
	}
}
