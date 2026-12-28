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
	'EXCEPTION_CLOUDFLARE_NO_API_DATA' => 'La chiave API Cloudflare API key e l\' la Zone ID sono necessari.',
	'EXCEPTION_CLOUDFLARE_AJAX_ONLY' => 'Questo percorso può essere utilizzato solo con chiamate AJAX.',

	'CLOUDFLARE_ERR_PURGE_CACHE_TYPE' => 'Tipo di svuotamento cache non valido.',
	'CLOUDFLARE_ERR_RULESET_TYPE' => 'Tipo di set regole non valido.',
	'CLOUDFLARE_ERR_RULESET_UPDATE' => 'Impossibile aggiornare il set di regole.',
	'CLOUDFLARE_ERR_RULESET_RULES_LIST' => 'Regole del set di regole non valide.',
	'CLOUDFLARE_ERR_RULESET_RULES_UPDATE' => 'Impossibile aggiornare le regole del set di regole.'
]);
