<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\includes;

use phpbb\config\config;
use phpbb\request\request;
use phpbb\language\language;
use phpbb\template\template;
use phpbb\routing\helper as routing_helper;
use phpbb\captcha\factory as captcha_factory;
use alfredoramos\cloudflare\includes\cloudflare as cloudflare_client;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

class helper
{
	use http_trait;

	private const NON_PUBLIC_IPV4_RANGES = [
		'0.0.0.0/8',
		'10.0.0.0/8',
		'100.64.0.0/10',
		'127.0.0.0/8',
		'169.254.0.0/16',
		'172.16.0.0/12',
		'192.0.0.0/24',
		'192.0.2.0/24',
		'192.88.99.0/24',
		'192.168.0.0/16',
		'198.18.0.0/15',
		'198.51.100.0/24',
		'203.0.113.0/24',
		'224.0.0.0/4',
		'240.0.0.0/4'
	];

	private const NON_PUBLIC_IPV6_RANGES = [
		'2001::/23',
		'2001:db8::/32',
		'2002::/16',
		'3fff::/20'
	];

	/** @var config */
	protected config $config;

	/** @var request */
	protected request $request;

	/** @var language */
	protected language $language;

	/** @var template */
	protected template $template;

	/** @var routing_helper */
	protected routing_helper $routing_helper;

	/** @var captcha_factory */
	protected captcha_factory $captcha_factory;

	/** @var cloudflare_client */
	protected cloudflare_client $cloudflare_client;

	/** @var string */
	public const SUPPORT_FAQ = 'https://www.phpbb.com/customise/db/extension/cloudflare/faq';

	/** @var string */
	public const SUPPORT_URL = 'https://www.phpbb.com/customise/db/extension/cloudflare/support';

	/** @var string */
	public const VENDOR_DONATE = 'https://alfredoramos.mx/donate/';

	/**
	 * Helper constructor.
	 *
	 * @param config				$config
	 * @param request				$request
	 * @param language				$language
	 * @param template				$template
	 * @param routing_helper		$routing_helper
	 * @param captcha_factory		$captcha_factory
	 * @param cloudflare_client		$cloudflare_client
	 *
	 * @return void
	 */
	public function __construct(config $config, request $request, language $language, template $template, routing_helper $routing_helper, captcha_factory $captcha_factory, cloudflare_client $cloudflare_client)
	{
		$this->config = $config;
		$this->request = $request;
		$this->language = $language;
		$this->template = $template;
		$this->routing_helper = $routing_helper;
		$this->captcha_factory = $captcha_factory;
		$this->cloudflare_client = $cloudflare_client;
	}

	/**
	 * Validate form fields with given filters.
	 *
	 * @param array $fields		Pair of field name and value
	 * @param array $filters	Filters that will be passed to filter_var_array()
	 * @param array $errors		Array of message errors
	 *
	 * @return bool
	 */
	public function validate(array &$fields = null, array &$filters = null, array &$errors = null): bool
	{
		$fields = $fields ?? [];
		$filters = $filters ?? [];
		$errors = $errors ?? [];

		if (empty($fields) || empty($filters))
		{
			return false;
		}

		// Filter fields
		$data = filter_var_array($fields, $filters, false);

		// Invalid fields helper
		$invalid = [];

		// Validate fields
		foreach ($data as $key => $value)
		{
			// Remove and generate error if field did not pass validation
			// Not using empty() because an empty string can be a valid value
			if (!isset($value) || $value === false)
			{
				$invalid[] = $this->language->lang(strtoupper($key));
				unset($fields[$key]);
			}
		}

		if (!empty($invalid))
		{
			$errors[]['message'] = $this->language->lang(
				'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS',
				implode($this->language->lang('COMMA_SEPARATOR'), $invalid)
			);
		}

		// Validation check
		return empty($errors);
	}

	/**
	 * Get Cloudflare original visitor IP.
	 *
	 * @return null|string
	 */
	public function original_visitor_ip(): ?string
	{
		$ip = null;

		$cf_ip = trim((string) $this->request->server('HTTP_CF_CONNECTING_IP'));
		$cf_ray = trim((string) $this->request->server('HTTP_CF_RAY'));
		$remote_ip = trim((string) $this->request->server('REMOTE_ADDR'));

		if (!empty($cf_ip) && !empty($cf_ray) && $this->is_cloudflare_ip($remote_ip))
		{
			$cf_ip = htmlspecialchars_decode($cf_ip);

			if (filter_var($cf_ip, FILTER_VALIDATE_IP) !== false)
			{
				$ip = $cf_ip;
			}
		}

		return $ip;
	}

	/**
	 * Check whether an IP address belongs to a Cloudflare proxy network.
	 *
	 * @param string $ip
	 *
	 * @return bool
	 */
	private function is_cloudflare_ip(string $ip): bool
	{
		$address = inet_pton($ip);

		if ($address === false)
		{
			return false;
		}

		$ranges = [];

		foreach (['cloudflare_ipv4_ranges', 'cloudflare_ipv6_ranges'] as $config_key)
		{
			$configured_ranges = trim((string) ($this->config->offsetGet($config_key) ?? ''));

			if ($configured_ranges === '')
			{
				continue;
			}

			foreach (explode(',', $configured_ranges) as $range)
			{
				$range = trim($range);

				if ($range !== '')
				{
					$ranges[] = $range;
				}
			}
		}

		foreach ($ranges as $range)
		{
			if ($this->ip_in_range($ip, $range))
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether a CIDR range contains only public addresses.
	 *
	 * @param string $range
	 * @param int $minimum_ipv4_prefix
	 * @param int $minimum_ipv6_prefix
	 *
	 * @return bool
	 */
	public function is_public_network(string $range, int $minimum_ipv4_prefix, int $minimum_ipv6_prefix): bool
	{
		$parts = explode('/', $range);

		if (count($parts) !== 2 || !preg_match('/\A[0-9]+\z/', $parts[1]))
		{
			return false;
		}

		$network = $parts[0];
		$address = inet_pton($network);

		if ($address === false)
		{
			return false;
		}

		$prefix = (int) $parts[1];
		$max_prefix = strlen($address) * 8;
		$minimum_prefix = strlen($address) === 4 ? $minimum_ipv4_prefix : $minimum_ipv6_prefix;

		if ($prefix < $minimum_prefix || $prefix > $max_prefix || !$this->is_public_ip($network))
		{
			return false;
		}

		$non_public_ranges = strlen($address) === 4
			? self::NON_PUBLIC_IPV4_RANGES
			: self::NON_PUBLIC_IPV6_RANGES;

		foreach ($non_public_ranges as $non_public_range)
		{
			[$blocked_network] = explode('/', $non_public_range, 2);

			if (
				$this->ip_in_range($network, $non_public_range) ||
				$this->ip_in_range($blocked_network, $range)
			)
			{
				return false;
			}
		}

		return strlen($address) !== 16 || $this->ip_in_range($network, '2000::/3');
	}

	/**
	 * Check whether an IP address belongs to a CIDR range.
	 *
	 * @param string $ip
	 * @param string $range
	 *
	 * @return bool
	 */
	private function ip_in_range(string $ip, string $range): bool
	{
		$parts = explode('/', $range);

		if (count($parts) !== 2 || !preg_match('/\A[0-9]+\z/', $parts[1]))
		{
			return false;
		}

		$address = inet_pton($ip);
		$network_address = inet_pton($parts[0]);

		if ($address === false || $network_address === false || strlen($address) !== strlen($network_address))
		{
			return false;
		}

		$prefix = (int) $parts[1];
		$address_bits = strlen($address) * 8;

		if ($prefix < 0 || $prefix > $address_bits)
		{
			return false;
		}

		$full_bytes = intdiv($prefix, 8);
		$remaining_bits = $prefix % 8;

		if (substr($address, 0, $full_bytes) !== substr($network_address, 0, $full_bytes))
		{
			return false;
		}

		return $remaining_bits === 0 ||
			(ord($address[$full_bytes]) & (0xff << (8 - $remaining_bits))) ===
			(ord($network_address[$full_bytes]) & (0xff << (8 - $remaining_bits)));
	}

	/**
	 * Check whether an IP address is globally routable.
	 *
	 * @param string $ip
	 *
	 * @return bool
	 */
	private function is_public_ip(string $ip): bool
	{
		$address = inet_pton($ip);

		if ($address === false || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false)
		{
			return false;
		}

		if (strlen($address) === 4)
		{
			$non_public_ranges = self::NON_PUBLIC_IPV4_RANGES;
		}
		elseif (strlen($address) === 16)
		{
			$non_public_ranges = self::NON_PUBLIC_IPV6_RANGES;

			if (!$this->ip_in_range($ip, '2000::/3'))
			{
				return false;
			}
		}
		else
		{
			return false;
		}

		foreach ($non_public_ranges as $range)
		{
			if ($this->ip_in_range($ip, $range))
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Sanitize string list.
	 *
	 * @param array $list
	 *
	 * @return array
	 */
	public function sanitize_string_list(array $list = []): array
	{
		$ary = [];

		foreach ($list as $item)
		{
			if (!is_string($item))
			{
				continue;
			}

			$item = filter_var(trim($item), FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_FLAG_EMPTY_STRING_NULL|FILTER_FLAG_STRIP_BACKTICK);

			if (empty($item) || in_array($item, $ary))
			{
				continue;
			}

			$ary[] = $item;
		}

		return $ary;
	}

	/**
	 * Generate UUID v4.
	 *
	 * @return string
	 */
	public function uuid_v4(): string
	{
		$data = random_bytes(16);

		// Set version to 0100
		$data[6] = chr((ord($data[6]) & 0x0f) | 0x40);

		// Set variant to 10
		$data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

		return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
	}

	/**
	 * Generate exponential backoff delay.
	 *
	 * delay = base_delay × 2^(attempt − 1) + jitter
	 *
	 * @param int	$attempt
	 * @param int	$base_ms
	 * @param int	$max_ms
	 *
	 * @return void
	 */
	public function backoff_delay(int $attempt, int $base_ms = 250, int $max_ms = 2500): void {
		// Exponential backoff
		$delay_ms = min($base_ms * (2 ** max(0, $attempt)), $max_ms);

		// Add jitter (±25%)
		$jitter = random_int((int) ($delay_ms * -0.25), (int) ($delay_ms *  0.25));

		usleep(($delay_ms + $jitter) * 1000);
	}

	/**
	 * Generate global template variables for ACP.
	 *
	 * @return void
	 */
	public function acp_assign_template_variables(): void
	{
		$this->language->add_lang(['acp/settings'], 'alfredoramos/cloudflare');

		$this->template->assign_vars([
			'BOARD_URL' => generate_board_url(),
			'CLOUDFLARE_PURGE_CACHE_URL' => $this->routing_helper->route('alfredoramos_cloudflare_purge_cache', [
				'hash' => generate_link_hash('cloudflare_purge_cache')
			]),
			'S_CLOUDFLARE_API' => !empty($this->config->offsetGet('cloudflare_api_token')) &&
				!empty($this->config->offsetGet('cloudflare_zone_id'))
		]);

		foreach ($this->cloudflare_client::PURGE_CACHE_TYPES as $key => $value)
		{
			$this->template->assign_block_vars('CLOUDFLARE_PURGE_CACHE_TYPES', [
				'NAME' => $this->language->lang(sprintf('CLOUDFLARE_PURGE_CACHE_TYPE_%s', strtoupper($value))),
				'VALUE' => $value,
			]);
		}
	}

	/**
	 * Setup captcha for login page.
	 *
	 * @return void
	 */
	public function setup_login_captcha(): void
	{
		if ((int) $this->config->offsetGet('turnstile_force_login') !== 1)
		{
			return;
		}

		try
		{
			$captcha = $this->captcha_factory->get_instance('alfredoramos.cloudflare.captcha.turnstile');

			if (empty($captcha) || !$captcha->is_available())
			{
				return;
			}

			$captcha->init(CONFIRM_LOGIN);
			$this->template->assign_vars(['CAPTCHA_TEMPLATE' => $captcha->get_template()]);
		}
		catch(ServiceNotFoundException $ex) // Just in case, must not get here
		{
			return;
		}
	}

	/**
	 * Resolve a hostname and reject it if any result is not globally routable.
	 *
	 * @param string $host
	 *
	 * @return null|array
	 */
	protected function resolve_public_addresses(string $host): ?array
	{
		if (filter_var($host, FILTER_VALIDATE_IP) !== false)
		{
			return $this->is_public_ip($host) ? [$host] : null;
		}

		$host = strtolower(rtrim($host, '.'));

		if (
			strlen($host) > 253 ||
			preg_match('/\A[0-9.]+\z/', $host) ||
			!preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*\z/i', $host)
		)
		{
			return null;
		}

		$records = dns_get_record($host, DNS_A | DNS_AAAA);

		if (empty($records))
		{
			return null;
		}

		$addresses = [];

		foreach ($records as $record)
		{
			$address = $record['ip'] ?? $record['ipv6'] ?? null;

			if ($address === null)
			{
				continue;
			}

			if (!$this->is_public_ip($address))
			{
				return null;
			}

			$addresses[] = $address;
		}

		return empty($addresses) ? null : array_values(array_unique($addresses));
	}

	/**
	 * Check if the domain is protected by Cloudflare.
	 *
	 * @param string $url
	 *
	 * @return bool
	 */
	public function is_domain_protected(string $url = ''): bool
	{
		$url = trim($url);

		if (empty($url))
		{
			return false;
		}

		if (!preg_match('#^https?://#i', $url))
		{
			$url = ($this->config->offsetGet('server_protocol') ?? 'https://') . $url;
		}

		$parts = parse_url($url);

		if (
			$parts === false ||
			empty($parts['scheme']) ||
			empty($parts['host']) ||
			isset($parts['user']) ||
			isset($parts['pass']) ||
			!in_array(strtolower($parts['scheme']), ['http', 'https'], true)
		)
		{
			return false;
		}

		$scheme = strtolower($parts['scheme']);
		$host = trim($parts['host'], '[]');
		$port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

		if ($port < 1 || $port > 65535)
		{
			return false;
		}

		$addresses = $this->resolve_public_addresses($host);

		if (empty($addresses))
		{
			return false;
		}

		foreach ($addresses as $address)
		{
			if (!$this->is_public_ip($address))
			{
				return false;
			}
		}

		$is_ip = filter_var($host, FILTER_VALIDATE_IP) !== false;

		if (!$is_ip && !extension_loaded('curl'))
		{
			return false;
		}

		$url_host = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? '[' . $host . ']' : $host;
		$base_url = $scheme . '://' . $url_host . (isset($parts['port']) ? ':' . $port : '');
		$trace_url = $base_url . '/cdn-cgi/trace';
		$request_options = [
			'connect_timeout' => 5,
			'timeout' => 10
		];

		if (!$is_ip)
		{
			$resolved_address = $addresses[0];
			$resolved_address = filter_var($resolved_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
				? '[' . $resolved_address . ']'
				: $resolved_address;
			$request_options['curl'] = [
				CURLOPT_RESOLVE => [$host . ':' . $port . ':' . $resolved_address]
			];
		}

		$this->get_client();

		try
		{
			$response = $this->client->request('GET', $trace_url, $request_options);

			if ($response->getStatusCode() === 200)
			{
				return strtolower($response->getHeaderLine('Server')) === 'cloudflare';
			}
		}
		catch (GuzzleException $ex)
		{
			// Fall back to the board URL when the trace endpoint is unavailable.
		}

		try
		{
			$response = $this->client->request('GET', $base_url, $request_options);
		}
		catch (GuzzleException $ex)
		{
			return false;
		}

		return $response->getStatusCode() === 200 &&
			(!empty($response->getHeaderLine('Cf-Ray')) || !empty($response->getHeaderLine('Cf-Cache-Status')));
	}
}
