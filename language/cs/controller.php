<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

/**
 * @ignore
 */
if (!defined('IN_PHPBB')) {
	exit;
}

/**
 * @ignore
 */
if (empty($lang) || !is_array($lang)) {
	$lang = [];
}

$lang = array_merge($lang, [
	'EXCEPTION_CLOUDFLARE_NO_API_DATA' => 'Cloudflare API klíč a ID zóny jsou povinné.',
	'EXCEPTION_CLOUDFLARE_AJAX_ONLY' => 'Tuto trasu lze použít pouze na volání AJAX.',

	'CLOUDFLARE_ERR_PURGE_CACHE_TYPE' => 'Neplatný typ mezipaměti.',
	'CLOUDFLARE_ERR_RULESET_TYPE' => 'Neplatný typ sady pravidel.',
	'CLOUDFLARE_ERR_RULESET_UPDATE' => 'Nelze aktualizovat pravidla.',
	'CLOUDFLARE_ERR_RULESET_RULES_LIST' => 'Neplatná pravidla sady pravidel.',
	'CLOUDFLARE_ERR_RULESET_RULES_UPDATE' => 'Nelze aktualizovat pravidla sady pravidel.'
]);
