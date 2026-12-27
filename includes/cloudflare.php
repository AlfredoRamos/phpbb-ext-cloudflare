<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\includes;

use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

class cloudflare
{
	use http_trait;

	/** @var null|string */
	private ?string $api_token = null;

	/** @var null|string */
	private ?string $zone_id = null;

	/** @var string */
	private const API_BASE_URL = 'https://api.cloudflare.com/client/v4/';

	/** @var array */
	public const PURGE_CACHE_TYPES = ['purge_everything', 'hosts']; // Not implemented: files, tags, prefixes

	/** @var array */
	public const RULESET_KINDS = ['zone'];

	/** @var array */
	public const RULESET_PHASES = ['http_request_cache_settings', 'http_request_firewall_custom'];

	/** @var array */
	public const RULESET_RULE_ACTIONS = [
		// Firewall challenge actions
		'managed_challenge', 'challenge', 'js_challenge',

		// Cache actions
		'set_cache_settings'
	];

	/**
	 * Cloudflare client constructor.
	 *
	 * @param null|string	$api_token
	 * @param null|string	$zone_id
	 *
	 * @return void
	 */
	public function __construct(?string $api_token = null, ?string $zone_id = null)
	{
		if (!empty($api_token))
		{
			$this->api_token = $api_token;
		}

		if (!empty($zone_id))
		{
			$this->zone_id = $zone_id;
		}

		$this->get_client(['base_uri' => self::API_BASE_URL]);
	}

	/**
	 * Set client options.
	 *
	 * @param array $opts
	 *
	 * @return void
	 */
	public function set_options(array $opts = []): void
	{
		if (empty($opts))
		{
			return;
		}

		if (count($opts) > 2)
		{
			$opts = array_slice($opts, 0, 2, true);
		}

		$allowed = ['api_token', 'zone_id'];

		foreach($opts as $key => $value)
		{
			if (empty($key) || !is_string($key) || !in_array($key, $allowed, true) || empty($value) || !is_string($value))
			{
				continue;
			}

			switch($key)
			{
				case 'api_token':
					$this->api_token = $value;
					break;

				case 'zone_id':
					$this->zone_id = $value;
					break;
			}
		}
	}

	/**
	 * Make HTTP request.
	 *
	 * @param string		$method
	 * @param string		$endpoint
	 * @param null|array	$payload
	 *
	 * @return array
	 */
	protected function make_request(string $method = 'GET', string $endpoint = '', ?array $payload = null): array
	{
		$allowed = ['method' => ['GET', 'POST', 'PUT', 'PATCH']];

		if (empty($this->api_token) || empty($method) || !in_array($method, $allowed['method'], true) || empty($endpoint))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$params = [
			'headers' => [
				'Authorization' => 'Bearer ' . $this->api_token,
				'User-Agent' => 'phpBB/' . PHPBB_VERSION
			]
		];

		if ($method !== 'GET' && !empty($payload))
		{
			$params['json'] = $payload ?? [];
		}
		else
		{
			unset($params['json']);
		}

		try
		{
			$response = $this->client->request($method, $endpoint, $params);
			return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
		}
		catch (ClientException $ex)
		{
			try
			{
				return json_decode($ex->getResponse()->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
			}
			catch (\JsonException $json_ex)
			{
				return [
					'errors' => [['message' => $json_ex->getMessage()]]
				];
			}
		}
		catch (GuzzleException | \JsonException $ex)
		{
			return [
				'errors' => [['message' => $ex->getMessage()]]
			];
		}
	}

	/**
	 * Verify API token.
	 *
	 * @return array
	 */
	public function verify_token(): array
	{
		if (empty($this->api_token))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		return $this->make_request('GET', 'user/tokens/verify');
	}

	/**
	 * Get zone details.
	 *
	 * @return array
	 */
	public function zone_details(): array
	{
		if (empty($this->api_token) || empty($this->zone_id))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		return $this->make_request('GET', sprintf('zones/%s', $this->zone_id));
	}

	/**
	 * Purge cache action.
	 *
	 * @param array $opts
	 *
	 * @return array
	 */
	public function purge_cache(array $opts = []): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($opts['type']) || !in_array($opts['type'], self::PURGE_CACHE_TYPES, true))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$payload = [];

		// Not implemented: files, tags, prefixes
		switch($opts['type'])
		{
			case 'purge_everything':
				$payload = [$opts['type'] => true]; // Override value
				break;

			case 'hosts':
				$payload = [$opts['type'] => $opts['value']];
				break;
		}

		if (empty($payload))
		{
			return [
				'errors' => [['message' => 'Empty fields in payload.']]
			];
		}

		return $this->make_request('POST', sprintf('zones/%s/purge_cache', $this->zone_id), $payload);
	}

	/**
	 * Helper to find ruleset.
	 *
	 * @param array	$opts
	 * @param bool	$match_all
	 *
	 * @return array
	 */
	public function find_ruleset(array $opts = [], bool $match_all = false): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($opts))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$rulesets = $this->get_rulesets();

		if (($rulesets['success'] ?? false) !== true || !isset($rulesets['result']) || !is_array($rulesets['result']))
		{
			$errors = $rulesets['errors'] ?? [];

			if (!is_array($errors) || empty($errors))
			{
				$errors = [['message' => 'Empty rulesets data.']];
			}

			return [
				'errors' => $errors
			];
		}

		$allowed_fields = ['kind', 'phase'];
		$filteded_fields = array_flip($allowed_fields);
		$filtered = array_intersect_key($opts, $filteded_fields);

		if (empty($filtered))
		{
			return [
				'errors' => [['message' => 'Empty ruleset filters.']]
			];
		}

		foreach($rulesets['result'] as $ruleset)
		{
			if (!is_array($ruleset) || !array_intersect_key($ruleset, $filteded_fields))
			{
				continue;
			}

			$matches = 0;

			foreach($filtered as $key => $value)
			{
				if (!empty($ruleset[$key]) && $ruleset[$key] === $value)
				{
					$matches++;
				}

				if (($match_all && $matches === count($filtered)) || (!$match_all && $matches > 0))
				{
					return ['result' => [$ruleset]];
				}
			}
		}

		return ['result' => []];
	}

	/**
	 * Helper to find rules of ruleset.
	 *
	 * @param string	$ruleset_id
	 * @param array		$opts
	 * @param bool		$match_all
	 *
	 * @return array
	 */
	public function find_ruleset_rules(string $ruleset_id = null, array $opts = [], bool $match_all = false): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($ruleset_id) || empty($opts))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$ruleset_info = $this->get_ruleset($ruleset_id);

		if (($ruleset_info['success'] ?? false) !== true || empty($ruleset_info['result']) || !is_array($ruleset_info['result']))
		{
			$errors = $ruleset_info['errors'] ?? [];

			if (!is_array($errors) || empty($errors))
			{
				$errors = [['message' => 'Empty ruleset data.']];
			}

			return [
				'errors' => $errors
			];
		}

		if (empty($ruleset_info['result']['rules']))
		{
			return ['result' => ['rules' => []]];
		}

		$allowed_fields = ['action', 'description'];
		$filteded_fields = array_flip($allowed_fields);
		$filtered = array_intersect_key($opts, $filteded_fields);

		if (empty($filtered))
		{
			return [
				'errors' => [['message' => 'Empty ruleset filters.']]
			];
		}

		foreach($ruleset_info['result']['rules'] as $rule)
		{
			if (!is_array($rule) || !array_intersect_key($rule, $filteded_fields))
			{
				continue;
			}

			$matches = 0;

			foreach($filtered as $key => $value)
			{
				if (!empty($rule[$key]) && $rule[$key] === $value)
				{
					$matches++;
				}

				if (($match_all && $matches === count($filtered)) || (!$match_all && $matches > 0))
				{
					return ['result' => ['rules' => [$rule]]];
				}
			}
		}

		return ['result' => ['rules' => []]];
	}

	/**
	 * Get ruleset list.
	 *
	 * @return array
	 */
	public function get_rulesets(): array
	{
		if (empty($this->api_token) || empty($this->zone_id))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		return $this->make_request('GET', sprintf('zones/%s/rulesets', $this->zone_id));
	}

	/**
	 * Get ruleset by ID.
	 *
	 * @param string $ruleset_id
	 *
	 * @return array
	 */
	public function get_ruleset(string $ruleset_id = ''): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($ruleset_id))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		return $this->make_request('GET', sprintf('zones/%s/rulesets/%s', $this->zone_id, $ruleset_id));
	}

	/**
	 * Create ruleset.
	 *
	 * @param array $data
	 *
	 * @return array
	 */
	public function create_ruleset(array $data = []): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($data))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$required = ['name', 'description', 'kind', 'phase'];
		$allowed = [
			'kind' => self::RULESET_KINDS,
			'phase' => self::RULESET_PHASES
		];
		$payload = [];
		$missing = [];

		foreach ($data as $key => $value)
		{
			switch($key)
			{
				case 'kind':
				case 'phase':
					if (empty($value) || !in_array($value, $allowed[$key], true))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;

				default:
					if (empty($value))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;
			}
		}

		foreach ($required as $key)
		{
			if (!array_key_exists($key, $payload))
			{
				$missing[] = $key;
			}
		}

		if (!empty($missing) || empty($payload))
		{
			return [
				'errors' => [['message' => sprintf('Empty fields in payload: %s', implode(',', $missing))]]
			];
		}

		return $this->make_request('POST', sprintf('zones/%s/rulesets', $this->zone_id), $payload);
	}

	/**
	 * Create rules for ruleset.
	 *
	 * @param string	$ruleset_id
	 * @param array		$data
	 *
	 * @return array
	 */
	public function create_ruleset_rules(string $ruleset_id = '', array $data = []): array
	{

		if (empty($this->api_token) || empty($this->zone_id) || empty($ruleset_id) || empty($data))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$required = ['description', 'expression', 'action'];
		$payload = [];
		$missing = [];

		foreach ($data as $key => $value)
		{
			switch($key)
			{
				case 'action':
					if (empty($value) || !in_array($value, self::RULESET_RULE_ACTIONS, true))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;

				case 'position':
					if (empty($value) || !is_array($value))
					{
						continue 2;
					}

					if (isset($value['index']) && (int) $value['index'] <= 0)
					{
						continue 2;
					}

					$payload[$key] = $value;

					if (!empty($payload[$key]['index']))
					{
						$payload[$key]['index'] = (int) $payload[$key]['index'];
					}
					break;

				case 'action_parameters':
					if (empty($value) || !is_array($value))
					{
						continue 2;
					}

					$payload[$key] = $value;
					break;

				default:
					if (empty($value))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;
			}
		}

		foreach ($required as $key)
		{
			if (!array_key_exists($key, $payload))
			{
				$missing[] = $key;
			}
		}

		if (!empty($missing) || empty($payload))
		{
			return [
				'errors' => [['message' => sprintf('Empty fields in payload: %s', implode(',', $missing))]]
			];
		}

		return $this->make_request('POST', sprintf('zones/%s/rulesets/%s/rules', $this->zone_id, $ruleset_id), $payload);
	}

	/**
	 * Update ruleset.
	 *
	 * @param string	$ruleset_id
	 * @param array		$data
	 *
	 * @return array
	 */
	public function update_ruleset(string $ruleset_id = '', array $data = []): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($ruleset_id) || empty($data))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$required = ['kind', 'phase'];
		$payload = [];
		$missing = [];

		// TODO: Validate required values
		foreach ($data as $key => $value)
		{
			$value = trim($value);

			switch($key)
			{
				case 'kind':
					if (empty($value) || !in_array($value, self::RULESET_KINDS, true))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;

				case 'phase':
					if (empty($value) || !in_array($value, self::RULESET_PHASES, true))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;

				default:
					if (empty($value))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;
			}
		}

		foreach ($required as $key)
		{
			if (!array_key_exists($key, $payload))
			{
				$missing[] = $key;
			}
		}

		if (!empty($missing) || empty($payload))
		{
			return [
				'errors' => [['message' => sprintf('Empty fields in payload: %s', implode(',', $missing))]]
			];
		}

		return $this->make_request('PUT', sprintf('zones/%s/rulesets/%s', $this->zone_id, $ruleset_id), $payload);
	}

	/**
	 * Update rules of ruleset.
	 *
	 * @param string	$ruleset_id
	 * @param string	$rule_id
	 * @param array		$data
	 *
	 * @return array
	 */
	public function update_ruleset_rules(string $ruleset_id = '', string $rule_id = '', array $data = []): array
	{
		if (empty($this->api_token) || empty($this->zone_id) || empty($ruleset_id) || empty($rule_id) || empty($data))
		{
			return [
				'errors' => [['message' => 'Empty required data.']]
			];
		}

		$required = ['description', 'expression', 'action'];
		$payload = [];
		$missing = [];

		foreach ($data as $key => $value)
		{
			switch($key)
			{
				case 'action':
					$value = is_string($value) ? trim($value) : '';
					if (empty($value) || !in_array($value, self::RULESET_RULE_ACTIONS, true))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;

				case 'action_parameters':
					if (!is_array($value) || empty($value))
					{
						continue 2;
					}

					$payload[$key] = $value;
					break;

				case 'position':
					if (!is_array($value) || empty($value))
					{
						continue 2;
					}

					if (isset($value['index']))
					{
						$value['index'] = (int) $value['index'];
					}

					$payload[$key] = $value;
					break;

				default:
					if (!is_string($value))
					{
						continue 2;
					}

					$value = trim($value);

					if (empty($value))
					{
						$missing[] = $key;
						continue 2;
					}

					$payload[$key] = $value;
					break;
			}
		}

		foreach ($required as $key)
		{
			if (!array_key_exists($key, $payload))
			{
				$missing[] = $key;
			}
		}

		if (!empty($missing) || empty($payload))
		{
			return [
				'errors' => [['message' => sprintf('Empty fields in payload: %s', implode(',', $missing))]]
			];
		}

		return $this->make_request('PATCH', sprintf('zones/%s/rulesets/%s/rules/%s', $this->zone_id, $ruleset_id, $rule_id), $payload);
	}
}
