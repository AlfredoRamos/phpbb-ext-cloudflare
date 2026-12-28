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
	'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => '<p>Hier können Sie die API-Daten für Cloudflare konfigurieren. Weitere Informationen finden Sie in der <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>FAQ</strong></a> . Wenn Sie Hilfe benötigen, besuchen Sie bitte den Abschnitt <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Support</strong></a> .</p><p>Wenn Sie diese Erweiterung mögen oder gefunden haben und möchten einige Dankbarkeit zeigen, Sie können in Erwägung ziehen, seine Entwicklung durch <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>zu unterstützen, indem Sie eine Spende</strong></a>geben.</p>',

	'CLOUDFLARE_API_TOKEN' => 'API Token',
	'CLOUDFLARE_API_TOKEN_EXPLAIN' => 'Cloudflare API Token mit den Berechtigungen <code>Zone:Zone:Lesen</code>, <code>Zone:Zone WAF:Bearbeiten</code>, <code>Zone:Cache-Regeln:Bearbeite</code> und <code>Zone:Cache-Purge:Purge</code>.',
	'CLOUDFLARE_ZONE_ID' => 'Zonen-ID',
	'CLOUDFLARE_ZONE_ID_EXPLAIN' => 'Der Bezeichner Ihrer Domain auf Cloudflare.',

	'ACP_CLOUDFLARE_FIREWALL_SETTINGS' => 'Firewall-Einstellungen',
	'ACP_CLOUDFLARE_CACHE_SETTINGS' => 'Cache-Einstellungen',
	'ACP_CLOUDFLARE_RULESET_ID' => 'Regelsatz',
	'ACP_CLOUDFLARE_RULESET_RULES_ID' => 'Regeln',
	'ACP_CLOUDFLARE_SYNC' => 'Sync-Regeln',
	'ACP_CLOUDFLARE_SYNC_EXPLAIN' => 'Klicken Sie auf die <samp>%s</samp> Schaltfläche, um Regeln zu erstellen oder zu aktualisieren, wenn dies erforderlich ist.',
	'ACP_CLOUDFLARE_TOGGLE_SECRET' => '%s umschalten',
	'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS' => 'Ungültige Werte für Felder: <samp>%s</samp>',
	'ACP_CLOUDFLARE_INVALID_API_TOKEN' => 'Ungültiges Cloudflare API Token: %s',
	'ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN' => 'Ihre Domain %s scheint nicht durch Cloudflare geschützt zu sein.',
	'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN' => 'Die in Cloudflare konfigurierte Domain (<samp>%1$s</samp>) stimmt nicht mit der in Ihrem phpBB-Board konfigurierten überein (<samp>%2$s</samp>).',

	'CLOUDFLARE_PURGE_CACHE' => 'Cloudflare-Cache löschen',
	'CLOUDFLARE_PURGE_CACHE_EXPLAIN' => 'Cloudflare-Cache nach Typ löschen. Beachte, dass Cloudflare ein Limit für die Anfrage pro Sekunden festlegt.',
	'CLOUDFLARE_PURGE_CACHE_TYPE_PURGE_EVERYTHING' => 'Alles löschen',
	'CLOUDFLARE_PURGE_CACHE_TYPE_HOSTS' => 'Hosts',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_TITLE' => 'Cache gelöscht',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_BODY' => 'Der Cloudflare-Cache wurde erfolgreich gelöscht.',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_TITLE' => 'Regelsatz Regeln aktualisiert',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_BODY' => 'Die Cloudflare Regeln wurden erfolgreich aktualisiert.'
]);
