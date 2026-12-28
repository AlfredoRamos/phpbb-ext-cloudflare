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
if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * @ignore
 */
if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'CAPTCHA_TURNSTILE' => 'Cloudflare Turnstile',
	'CAPTCHA_TURNSTILE_EXPLAIN' => '<p>Consulta le FAQ <a href="%1$s" rel="external nofollow noreferrer noopener" target="_blank"><strong></strong></a> per maggiori informazioni. Se hai bisogno di assistenza, visita la sezione <a href="%2$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>Supporto</strong></a> .</p><p>Se ti piace o hai trovato questa estensione utile e vuoi mostrare un po\' di apprezzamento, puoi considerare di sostenere il suo sviluppo da parte di <a href="%3$s" rel="external nofollow noreferrer noopener" target="_blank"><strong>donando</strong></a>.</p>',
	'TURNSTILE_KEY' => 'Chiave sito',
	'TURNSTILE_KEY_EXPLAIN' => 'La chiave del sito generata su Turnstile per il tuo dominio.',
	'TURNSTILE_SECRET' => 'Chiave segreta',
	'TURNSTILE_SECRET_EXPLAIN' => 'La chiave segreta generata sul tuo account Turnsto.',
	'TURNSTILE_THEME' => 'Tema',
	'TURNSTILE_THEME_EXPLAIN' => 'Il tema colore del widget Turnstile.',
	'TURNSTILE_THEME_AUTO' => 'Automatico',
	'TURNSTILE_THEME_LIGHT' => 'Chiaro',
	'TURNSTILE_THEME_DARK' => 'Scuro',
	'TURNSTILE_SIZE' => 'Dimensione',
	'TURNSTILE_SIZE_EXPLAIN' => 'La dimensione del widget Turnstile.',
	'TURNSTILE_SIZE_NORMAL' => 'Normale',
	'TURNSTILE_SIZE_FLEXIBLE' => 'Flessibile',
	'TURNSTILE_SIZE_COMPACT' => 'Compatto',
	'TURNSTILE_APPEARANCE' => 'Aspetto',
	'TURNSTILE_APPEARANCE_EXPLAIN' => 'La visibilità del widget Turnstile.',
	'TURNSTILE_APPEARANCE_ALWAYS' => 'Sempre',
	'TURNSTILE_APPEARANCE_INTERACTION_ONLY' => 'Invisibile',
	'TURNSTILE_FORCE_LOGIN' => 'Forza le contromisure spambot negli accessi',
	'TURNSTILE_FORCE_LOGIN_EXPLAIN' => 'Richiede agli utenti di passare sempre il compito anti-spambot per aiutare a prevenire gli accessi automatici.',
	'TURNSTILE_NOT_AVAILABLE' => 'Per poter utilizzare Turnstile, è necessario creare un account su <a href="https://dash.cloudflare.com/?to=/:account/turnstile" rel="external nofollow noreferrer noopener" target="_blank">www.cloudflare.com</a>.',
	'TURNSTILE_INCORRECT' => 'La soluzione che hai fornito non era corretta.',
	'TURNSTILE_REQUEST_ERROR' => 'La verifica di Turnstile è temporaneamente non disponibile. Riprova più tardi.',
	'TURNSTILE_NOSCRIPT' => 'Abilita JavaScript nel tuo browser per caricare la sfida.',
	'TURNSTILE_LOGIN_ERROR_ATTEMPTS' => 'Hai superato il numero massimo di tentativi di accesso consentiti.<br>Oltre al nome utente e alla password, Turnstile verrà utilizzato per autenticare la sessione.',

	'CLOUDFLARE_REQUEST_EXCEPTION' => 'Errore richiesta Cloudflare: %s'
]);
