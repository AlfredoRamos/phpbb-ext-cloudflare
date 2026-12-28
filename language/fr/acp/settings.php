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
	'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => '<p>Vous pouvez ici configurer les données API pour Cloudflare. Consultez la <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>FAQ</strong></a> pour plus d’informations. Si vous avez besoin d’aide, veuillez consulter la section <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Support</strong></a>.</p><p>Si cette extension vous plaît ou vous a été utile et que vous souhaitez témoigner votre reconnaissance, vous pouvez soutenir son développement en <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>effectuant un don</strong></a>.</p>',

	'CLOUDFLARE_API_TOKEN' => 'API Token',
	'CLOUDFLARE_API_TOKEN_EXPLAIN' => 'Token API utilisateur ou compte Cloudflare avec les permissions <code>Zone:Zone:Zone:Read</code>, <code>Zone:Zone WAF:Edit</code>, <code>Zone:Règles de cache :Modifier</code> et <code>Zone:Cache Purge:Purge</code>.',
	'CLOUDFLARE_ZONE_ID' => 'ID de zone',
	'CLOUDFLARE_ZONE_ID_EXPLAIN' => 'L\'identifiant de votre domaine sur Cloudflare.',

	'ACP_CLOUDFLARE_FIREWALL_SETTINGS' => 'Paramètres du pare-feu',
	'ACP_CLOUDFLARE_CACHE_SETTINGS' => 'Paramètres de cache',
	'ACP_CLOUDFLARE_RULESET_ID' => 'Règles',
	'ACP_CLOUDFLARE_RULESET_RULES_ID' => 'Règles',
	'ACP_CLOUDFLARE_SYNC' => 'Règles de synchronisation',
	'ACP_CLOUDFLARE_SYNC_EXPLAIN' => 'Cliquez sur le bouton <samp>%s</samp> pour créer ou mettre à jour les règles au besoin.',
	'ACP_CLOUDFLARE_TOGGLE_SECRET' => 'Activer/désactiver %s',
	'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS' => 'Valeurs invalides pour les champs : <samp>%s</samp>',
	'ACP_CLOUDFLARE_INVALID_API_TOKEN' => 'Jeton API Cloudflare invalide : %s',
	'ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN' => 'Votre domaine %s ne semble pas être protégé par Cloudflare.',
	'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN' => 'Le domaine configuré dans Cloudflare (<samp>%1$s</samp>) ne correspond pas à celui configuré dans votre tableau phpBB (<samp>%2$s</samp>).',

	'CLOUDFLARE_PURGE_CACHE' => 'Purger le cache Cloudflare',
	'CLOUDFLARE_PURGE_CACHE_EXPLAIN' => 'Purger le cache Cloudflare par type. Notez que Cloudflare impose une limite de requête par secondes.',
	'CLOUDFLARE_PURGE_CACHE_TYPE_PURGE_EVERYTHING' => 'Tout purger',
	'CLOUDFLARE_PURGE_CACHE_TYPE_HOSTS' => 'Hôtes',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_TITLE' => 'Cache effacé',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_BODY' => 'Les règles de Cloudflare ont été mises à jour avec succès.',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_TITLE' => 'Règles mises à jour',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_BODY' => 'Les règles de Cloudflare ont été mises à jour avec succès.'
]);
