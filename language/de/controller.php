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
	'EXCEPTION_CLOUDFLARE_NO_API_DATA' => 'Cloudflare API-Schlüssel und Zonen-ID sind obligatorisch.',
	'EXCEPTION_CLOUDFLARE_AJAX_ONLY' => 'Diese Route kann nur bei AJAX-Anrufen verwendet werden.',

	'CLOUDFLARE_ERR_PURGE_CACHE_TYPE' => 'Ungültiger Lösch-Cache-Typ.',
	'CLOUDFLARE_ERR_RULESET_TYPE' => 'Ungültiger Regelsatz Typ.',
	'CLOUDFLARE_ERR_RULESET_UPDATE' => 'Konnte Regelsatz nicht aktualisieren.',
	'CLOUDFLARE_ERR_RULESET_RULES_LIST' => 'Ungültige Regeln für Regeln.',
	'CLOUDFLARE_ERR_RULESET_RULES_UPDATE' => 'Regeln konnten nicht aktualisiert werden.'
]);
