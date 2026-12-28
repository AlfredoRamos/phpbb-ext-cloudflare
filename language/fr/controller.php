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
	'EXCEPTION_CLOUDFLARE_NO_API_DATA' => 'La clé API Cloudflare et l\'ID de zone sont obligatoires.',
	'EXCEPTION_CLOUDFLARE_AJAX_ONLY' => 'Cette méthode de connexion ne peut être utilisée que via des appels AJAX.',

	'CLOUDFLARE_ERR_PURGE_CACHE_TYPE' => 'Type de cache de purge invalide.',
	'CLOUDFLARE_ERR_RULESET_TYPE' => 'Type de règle invalide.',
	'CLOUDFLARE_ERR_RULESET_UPDATE' => 'Impossible de mettre à jour les règles.',
	'CLOUDFLARE_ERR_RULESET_RULES_LIST' => 'Règles de jeu de règles non valides.',
	'CLOUDFLARE_ERR_RULESET_RULES_UPDATE' => 'Impossible de mettre à jour les règles du jeu de règles.'
]);
