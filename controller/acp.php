<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\controller;

use phpbb\config\config;
use phpbb\template\template;
use phpbb\request\request;
use phpbb\controller\helper as controller_helper;
use phpbb\language\language;
use phpbb\user;
use phpbb\log\log;
use alfredoramos\cloudflare\includes\helper;
use alfredoramos\cloudflare\includes\cloudflare as cloudflare_client;

class acp
{
	/** @var config */
	protected config $config;

	/** @var template */
	protected template $template;

	/** @var request */
	protected request $request;

	/** @var controller_helper */
	protected controller_helper $controller_helper;

	/** @var language */
	protected language $language;

	/** @var user */
	protected user $user;

	/** @var log */
	protected log $log;

	/** @var helper */
	protected helper $helper;

	/** @var cloudflare_client */
	protected cloudflare_client $cloudflare_client;

	/**
	 * Controller constructor.
	 *
	 * @param config			$config
	 * @param template			$template
	 * @param request			$request
	 * @param controller_helper	$controller_helper
	 * @param language			$language
	 * @param user				$user
	 * @param log				$log
	 * @param helper			$helper
	 * @param cloudflare_client	$cloudflare_client
	 *
	 * @return void
	 */
	public function __construct(config $config, template $template, request $request, controller_helper $controller_helper, language $language, user $user, log $log, helper $helper, cloudflare_client $cloudflare_client)
	{
		$this->config = $config;
		$this->template = $template;
		$this->request = $request;
		$this->controller_helper = $controller_helper;
		$this->language = $language;
		$this->user = $user;
		$this->log = $log;
		$this->helper = $helper;
		$this->cloudflare_client = $cloudflare_client;
	}

	/**
	 * Settings mode page.
	 *
	 * @param string $u_action
	 *
	 * @return void
	 */
	public function settings_mode(string $u_action = ''): void
	{
		if (empty($u_action))
		{
			return;
		}

		// Validation errors
		$errors = [];

		// Field filters
		$filters = [
			'cloudflare_api_token' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A[a-zA-Z0-9_-]{30,100}\z#'
				]
			],
			'cloudflare_zone_id' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A[a-fA-F0-9]{32}\z#'
				]
			],
			'cloudflare_firewall_ruleset_id' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A(?:[a-fA-F0-9]{32})?\z#'
				]
			],
			'cloudflare_firewall_ruleset_rules_id' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A(?:[a-fA-F0-9]{32})?\z#'
				]
			],
			'cloudflare_cache_ruleset_id' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A(?:[a-fA-F0-9]{32})?\z#'
				]
			],
			'cloudflare_cache_ruleset_rules_id' => [
				'filter' => FILTER_VALIDATE_REGEXP,
				'options' => [
					'regexp' => '#\A(?:[a-fA-F0-9]{32})?\z#'
				]
			]
		];

		// Request form data
		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key('alfredoramos_cloudflare'))
			{
				trigger_error(
					$this->language->lang('FORM_INVALID') .
					adm_back_link($u_action),
					E_USER_WARNING
				);
			}

			// Form data
			$fields = [
				'cloudflare_api_token' => $this->request->variable('cloudflare_api_token', ''),
				'cloudflare_zone_id' => $this->request->variable('cloudflare_zone_id', ''),
				'cloudflare_firewall_ruleset_id' => $this->request->variable('cloudflare_firewall_ruleset_id', ''),
				'cloudflare_firewall_ruleset_rules_id' => $this->request->variable('cloudflare_firewall_ruleset_rules_id', ''),
				'cloudflare_cache_ruleset_id' => $this->request->variable('cloudflare_cache_ruleset_id', ''),
				'cloudflare_cache_ruleset_rules_id' => $this->request->variable('cloudflare_cache_ruleset_rules_id', '')
			];

			// Validation check
			if ($this->helper->validate($fields, $filters, $errors))
			{
				if (empty($fields['cloudflare_firewall_ruleset_id']))
				{
					$fields['cloudflare_firewall_ruleset_rules_id'] = '';
				}

				if (empty($fields['cloudflare_cache_ruleset_id']))
				{
					$fields['cloudflare_cache_ruleset_rules_id'] = '';
				}

				// Save configuration
				foreach ($fields as $key => $value)
				{
					$this->config->set($key, $value);
				}

				// Admin log
				$this->log->add(
					'admin',
					$this->user->data['user_id'],
					$this->user->ip,
					'LOG_CLOUDFLARE_DATA',
					false,
					[$this->language->lang('SETTINGS')]
				);

				// Confirm dialog
				trigger_error($this->language->lang('CONFIG_UPDATED') . adm_back_link($u_action));
			}
		}

		// Helper variables
		$cf_api_token = $this->config->offsetGet('cloudflare_api_token');
		$cf_zone_id = $this->config->offsetGet('cloudflare_zone_id');

		// Assign template variables
		$template_vars = [
			'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => $this->language->lang(
				'ACP_CLOUDFLARE_SETTINGS_EXPLAIN',
				$this->helper::SUPPORT_FAQ,
				$this->helper::SUPPORT_URL,
				$this->helper::VENDOR_DONATE,
			),
			'CLOUDFLARE_API_TOKEN' => $cf_api_token,
			'CLOUDFLARE_ZONE_ID' => $cf_zone_id,
			'CLOUDFLARE_FIREWALL_RULESET_ID' => $this->config->offsetGet('cloudflare_firewall_ruleset_id'),
			'CLOUDFLARE_FIREWALL_RULESET_RULES_ID' => $this->config->offsetGet('cloudflare_firewall_ruleset_rules_id'),
			'CLOUDFLARE_CACHE_RULESET_ID' => $this->config->offsetGet('cloudflare_cache_ruleset_id'),
			'CLOUDFLARE_CACHE_RULESET_RULES_ID' => $this->config->offsetGet('cloudflare_cache_ruleset_rules_id')
		];

		$is_token_valid = false;

		if (!empty($cf_api_token) && !empty($cf_zone_id))
		{
			$this->cloudflare_client->set_options(['api_token' => $cf_api_token, 'zone_id' => $cf_zone_id]);

			$token_data = $this->cloudflare_client->verify_token();
			$is_token_valid = ($token_data['success'] ?? false) === true;
			$zone_data = null;

			// Account API tokens cannot use the user-token verification endpoint.
			if (!$is_token_valid)
			{
				$zone_data = $this->cloudflare_client->zone_details();
				$is_token_valid = ($zone_data['success'] ?? false) === true;
			}

			// Fall back to an API operation required by ruleset synchronization.
			if (!$is_token_valid)
			{
				$rulesets_data = $this->cloudflare_client->get_rulesets();
				$is_token_valid = ($rulesets_data['success'] ?? false) === true;

				if (!$is_token_valid)
				{
					$api_error = $rulesets_data['errors'][0] ?? [];
					$error_code = (int) ($api_error['code'] ?? 0);
					$error_message = $api_error['message'] ?? $this->language->lang('AJAX_ERROR_TEXT_PARSERERROR');

					$errors[]['message'] = $this->language->lang(
						'ACP_CLOUDFLARE_INVALID_API_TOKEN',
						sprintf('[%d] %s', $error_code, $error_message)
					);
				}
			}

			if ($is_token_valid && empty($errors))
			{
				$template_vars = array_merge([
					'CLOUDFLARE_FIREWALL_SYNC_URL' => $this->controller_helper->route('alfredoramos_cloudflare_sync_ruleset_rules', [
						'type' => 'firewall',
						'hash' => generate_link_hash('cloudflare_firewall_sync_ruleset_rules')
					]),
					'CLOUDFLARE_CACHE_SYNC_URL' => $this->controller_helper->route('alfredoramos_cloudflare_sync_ruleset_rules', [
						'type' => 'cache',
						'hash' => generate_link_hash('cloudflare_cache_sync_ruleset_rules')
					])
				], $template_vars);
			}

			if ($is_token_valid)
			{
				$server_name = $this->config->offsetGet('server_name');
				$zone_data = $zone_data ?? $this->cloudflare_client->zone_details();

				// Zone validation
				$zone_name = $zone_data['result']['name'] ?? '';
				$domain_matches = !empty($zone_name) && (
					$server_name === $zone_name || str_ends_with($server_name, '.' . $zone_name)
				);

				if (($zone_data['success'] ?? false) === true && !$domain_matches)
				{
					$errors[]['message'] = $this->language->lang(
						'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN',
						$zone_name,
						$server_name
					);
				}
				elseif (($zone_data['success'] ?? false) !== true && ($token_data['success'] ?? false) === true)
				{
					$errors[]['message'] = $this->language->lang(
						'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN',
						$zone_name,
						$server_name
					);
				}

				// Cloudflare validation
				if (!$this->helper->is_domain_protected(generate_board_url(true)))
				{
					$errors[]['message'] = $this->language->lang('ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN', $server_name);
				}
			}
		}

		$this->template->assign_vars($template_vars);

		// Validation errors
		foreach ($errors as $key => $value)
		{
			$this->template->assign_block_vars('VALIDATION_ERRORS', [
				'MESSAGE' => $value['message']
			]);
		}
	}
}
