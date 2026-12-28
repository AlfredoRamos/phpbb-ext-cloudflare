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
	'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => '<p>Qui puoi configurare i dati API per Cloudflare. Consulata la <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>FAQ</strong></a> per ulteriori informazioni. Se richiedi assistenza, prego visita la sezione <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Supporto</strong></a></p><p>Se consideri utile questa estensione e vuoi mostrarmi apprezzamento, considera di supportare lo sviluppo a <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>dando una donaione</strong></a>.</p>',

	'CLOUDFLARE_API_TOKEN' => 'API Token',
	'CLOUDFLARE_API_TOKEN_EXPLAIN' => 'API token Cloudflare con i permessi <code>Zone:Zone WAF:Edit</code>, <code>Zone:Cache Rules:Edit</code> and <code>Zone:Cache Purge:Purge</code>.',
	'CLOUDFLARE_ZONE_ID' => 'Zone ID',
	'CLOUDFLARE_ZONE_ID_EXPLAIN' => 'L\'identificativo del tuo dominio su Cloudflare.',

	'ACP_CLOUDFLARE_FIREWALL_SETTINGS' => 'Impostazioni Firewall',
	'ACP_CLOUDFLARE_CACHE_SETTINGS' => 'Impostazioni Cache',
	'ACP_CLOUDFLARE_RULESET_ID' => 'Set di regole',
	'ACP_CLOUDFLARE_RULESET_RULES_ID' => 'Regole',
	'ACP_CLOUDFLARE_SYNC' => 'Sincronizza regole',
	'ACP_CLOUDFLARE_SYNC_EXPLAIN' => 'Clicca il bottone <samp>%s</samp> per creare o aggiornare le regole secondo necessità',
	'ACP_CLOUDFLARE_TOGGLE_SECRET' => 'Mostra/nasconde %s',
	'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS' => 'Valori non validi per i campi: <samp>%s</samp>',
	'ACP_CLOUDFLARE_INVALID_API_TOKEN' => 'API Token Cloudflare non valida: %s',
	'ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN' => 'Il tuo dominio %s sembra non essere protetto da Cloudflare.',
	'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN' => 'Il dominio configurato in Cloudflare (<samp>%1$s</samp>) con conincide con quello configurato nella tua board phpBB (<samp>%2$s</samp>).',

	'CLOUDFLARE_PURGE_CACHE' => 'Vuota la cache Cloudflare',
	'CLOUDFLARE_PURGE_CACHE_EXPLAIN' => 'Vuota la cache di Cloudflare per tipologia. Tieni presente che Cloudflare impone un limite al numero di richieste/secondo.',
	'CLOUDFLARE_PURGE_CACHE_TYPE_PURGE_EVERYTHING' => 'Vuota tutto',
	'CLOUDFLARE_PURGE_CACHE_TYPE_HOSTS' => 'Hosts',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_TITLE' => 'Cache vuotata',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_BODY' => 'La cache di Cloudflare è stata vuotata con successo.',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_TITLE' => 'Insieme di regole aggiornato',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_BODY' => 'L\'insime di regole di Cloudflare è stato aggiornanto con successo.'
]);
