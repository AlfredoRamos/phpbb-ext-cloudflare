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
	'EXCEPTION_CLOUDFLARE_NO_API_DATA' => 'Cloudflare API ключ и Zone ID обязательны для заполнения.',
	'EXCEPTION_CLOUDFLARE_AJAX_ONLY' => 'Этот маршрут можно использовать только при вызовах AJAX.',

	'CLOUDFLARE_ERR_PURGE_CACHE_TYPE' => 'Недопустимый тип очистки.',
	'CLOUDFLARE_ERR_RULESET_TYPE' => 'Неверный тип набора правил.',
	'CLOUDFLARE_ERR_RULESET_UPDATE' => 'Не удалось обновить набор.',
	'CLOUDFLARE_ERR_RULESET_RULES_LIST' => 'Неверные правила набора.',
	'CLOUDFLARE_ERR_RULESET_RULES_UPDATE' => 'Не удалось обновить правила набора.'
]);
