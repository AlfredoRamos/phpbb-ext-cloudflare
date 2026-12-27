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

	// Keep these networks in sync with Cloudflare's published proxy ranges.
	/** @var array */
	private const CLOUDFLARE_IP_RANGES = [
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
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32'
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

		foreach (self::CLOUDFLARE_IP_RANGES as $range)
		{
			[$network, $prefix] = explode('/', $range, 2);
			$network_address = inet_pton($network);

			if ($network_address === false || strlen($address) !== strlen($network_address))
			{
				continue;
			}

			$prefix = (int) $prefix;
			$full_bytes = intdiv($prefix, 8);
			$remaining_bits = $prefix % 8;

			if (substr($address, 0, $full_bytes) !== substr($network_address, 0, $full_bytes))
			{
				continue;
			}

			if ($remaining_bits === 0 ||
				(ord($address[$full_bytes]) & (0xff << (8 - $remaining_bits))) ===
				(ord($network_address[$full_bytes]) & (0xff << (8 - $remaining_bits))))
			{
				return true;
			}
		}

		return false;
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

		if ($parts === false || empty($parts['scheme']) || empty($parts['host']))
		{
			return false;
		}

		$base_url = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');
		$trace_url = $base_url . '/cdn-cgi/trace';

		$this->get_client();

		try
		{
			$response = $this->client->request('GET', $trace_url);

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
			$response = $this->client->request('GET', $base_url);
		}
		catch (GuzzleException $ex)
		{
			return false;
		}

		return $response->getStatusCode() === 200 &&
			(!empty($response->getHeaderLine('Cf-Ray')) || !empty($response->getHeaderLine('Cf-Cache-Status')));
	}
}
