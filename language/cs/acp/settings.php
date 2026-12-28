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
	'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => '<p>Zde můžete nakonfigurovat API data pro Cloudflare. Pro více informací konzultujte <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>FAQ</strong></a> . Pokud potřebujete pomoc, navštivte prosím sekci <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Podpora</strong></a> .</p><p>Pokud se vám toto rozšíření líbí nebo považujete za užitečné a chcete projevit nějaké uznání, můžete uvažovat o podpoře jeho vývoje prostřednictvím <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>daru</strong></a>.</p>',

	'CLOUDFLARE_API_TOKEN' => 'API Token',
	'CLOUDFLARE_API_TOKEN_EXPLAIN' => 'Token rozhraní API služby Cloudflare (pro uživatele nebo účet) s oprávněními <code>Zone:Zone:Read</code>, <code>Zone:Zone WAF:Edit</code>, <code>Zone:Cache Rules:Edit</code> a <code>Zone:Cache Purge:Purge</code>.',
	'CLOUDFLARE_ZONE_ID' => 'ID zóny',
	'CLOUDFLARE_ZONE_ID_EXPLAIN' => 'Identifikátor vaší domény na Cloudflare.',

	'ACP_CLOUDFLARE_FIREWALL_SETTINGS' => 'Nastavení firewallu',
	'ACP_CLOUDFLARE_CACHE_SETTINGS' => 'Nastavení cache',
	'ACP_CLOUDFLARE_RULESET_ID' => 'Sada pravidel',
	'ACP_CLOUDFLARE_RULESET_RULES_ID' => 'Pravidla',
	'ACP_CLOUDFLARE_SYNC' => 'Synchronizovat pravidla',
	'ACP_CLOUDFLARE_SYNC_EXPLAIN' => 'Klikněte na tlačítko <samp>%s</samp> pro vytvoření nebo aktualizaci pravidel podle potřeby.',
	'ACP_CLOUDFLARE_TOGGLE_SECRET' => 'Přepínač %s',
	'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS' => 'Neplatné hodnoty pro pole: <samp>%s</samp>',
	'ACP_CLOUDFLARE_INVALID_API_TOKEN' => 'Neplatný Cloudflare API Token: %s',
	'ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN' => 'Zdá se, že vaše doména %s není chráněna Cloudflare.',
	'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN' => 'Doména nakonfigurovaná v Cloudflare (<samp>%1$s</samp>) neodpovídá doméně nakonfigurované ve vaší phpBB desce (<samp>%2$s</samp>).',

	'CLOUDFLARE_PURGE_CACHE' => 'Vymazat Cloudflare cache',
	'CLOUDFLARE_PURGE_CACHE_EXPLAIN' => 'Vymazat cloudflare mezipaměť podle typu. Všimněte si, že Cloudflare ukládá limit požadavku za sekundu.',
	'CLOUDFLARE_PURGE_CACHE_TYPE_PURGE_EVERYTHING' => 'Vymazat vše',
	'CLOUDFLARE_PURGE_CACHE_TYPE_HOSTS' => 'Hostitelé',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_TITLE' => 'Mezipaměť vyprázdněna',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_BODY' => 'Mezipaměť Cloudflare byla úspěšně smazána.',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_TITLE' => 'Pravidla sady pravidel byla aktualizována',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_BODY' => 'Pravidla sady pravidel Cloudflare byla úspěšně aktualizována.'
]);
