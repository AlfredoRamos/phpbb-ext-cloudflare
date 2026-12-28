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
	'ACP_CLOUDFLARE_SETTINGS_EXPLAIN' => '<p>Здесь вы можете настроить данные API для Cloudflare. Обратитесь к <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>FAQ</strong></a> для получения дополнительной информации. Если вам нужна помощь, посетите раздел <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Поддержка</strong></a> .</p><p>Если вы хотите или нашли это расширение полезным и хотите показать некоторые признательности, вы можете поддержать его развитие от <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>пожертвования</strong></a>.</p>',

	'CLOUDFLARE_API_TOKEN' => 'API Token',
	'CLOUDFLARE_API_TOKEN_EXPLAIN' => 'Пользователь или аккаунт Cloudflare API токен с разрешениями <code>Zone:Zone:Read</code>, <code>Zone:Zone WAF:Edit</code>, <code>Зона:Правила кеширования:Изменить</code> и <code>Зона:Кешировать Purge:Purge</code>.',
	'CLOUDFLARE_ZONE_ID' => 'ID зоны',
	'CLOUDFLARE_ZONE_ID_EXPLAIN' => 'Идентификатор вашего домена на Cloudflare.',

	'ACP_CLOUDFLARE_FIREWALL_SETTINGS' => 'Настройки брандмауэра',
	'ACP_CLOUDFLARE_CACHE_SETTINGS' => 'Настройки кэша',
	'ACP_CLOUDFLARE_RULESET_ID' => 'Правила',
	'ACP_CLOUDFLARE_RULESET_RULES_ID' => 'Правила',
	'ACP_CLOUDFLARE_SYNC' => 'Синхронизация правил',
	'ACP_CLOUDFLARE_SYNC_EXPLAIN' => 'Нажмите кнопку <samp>%s</samp> для создания или обновления правил при необходимости.',
	'ACP_CLOUDFLARE_TOGGLE_SECRET' => 'Переключить %s',
	'ACP_CLOUDFLARE_VALIDATE_INVALID_FIELDS' => 'Недопустимые значения для полей: <samp>%s</samp>',
	'ACP_CLOUDFLARE_INVALID_API_TOKEN' => 'Недопустимый Cloudflare API токен: %s',
	'ACP_CLOUDFLARE_NOT_PROTECTED_EXPLAIN' => 'Ваш домен %s не защищен Cloudflare.',
	'ACP_CLOUDFLARE_DOMAIN_MISMATCH_EXPLAIN' => 'Домен, настроенный в Cloudflare (<samp>%1$s</samp>) не соответствует домену, настроенному на вашем форуме phpBB (<samp>%2$s</samp>).',

	'CLOUDFLARE_PURGE_CACHE' => 'Очистить кэш Cloudflare',
	'CLOUDFLARE_PURGE_CACHE_EXPLAIN' => 'Очистить кэш Cloudflare по типу. Обратите внимание, что Cloudflare налагает ограничение на запрос в секунду.',
	'CLOUDFLARE_PURGE_CACHE_TYPE_PURGE_EVERYTHING' => 'Очистить все',
	'CLOUDFLARE_PURGE_CACHE_TYPE_HOSTS' => 'Узлы',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_TITLE' => 'Кэш очищен',
	'CLOUDFLARE_PURGE_CACHE_SUCCESS_BODY' => 'Кэш Cloudflare успешно очищен.',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_TITLE' => 'Правила обновлены',
	'CLOUDFLARE_RULESET_RULES_SUCCESS_BODY' => 'Правила набора правил Cloudflare успешно обновлены.'
]);
