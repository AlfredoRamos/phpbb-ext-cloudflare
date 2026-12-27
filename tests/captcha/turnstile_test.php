<?php

/**
 * Cloudflare extension for phpBB.
 * @author Alfredo Ramos <alfredo.ramos@proton.me>
 * @copyright 2026 Alfredo Ramos
 * @license GPL-2.0-only
 */

namespace alfredoramos\cloudflare\tests\captcha;

use alfredoramos\cloudflare\captcha\plugins\turnstile;
use alfredoramos\cloudflare\includes\helper;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request as PsrRequest;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\ConnectException;
use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log_interface;
use phpbb\request\request;
use phpbb\template\template;
use phpbb\user;

class turnstile_fixture extends turnstile
{
	public Client $http_client;
	public ?array $requested_options = null;

	protected function get_client(?array $opts = null): Client
	{
		$this->requested_options = $opts;
		return $this->http_client;
	}

	public function new_attempt()
	{
		$this->attempts++;
		$this->solved = 0;
	}
}

/**
 * @group captcha
 */
class turnstile_test extends \phpbb_test_case
{
	private array $input = [];
	private array $requests = [];
	private request $request;
	private user $user;
	private helper $helper;

	protected function setUp(): void
	{
		parent::setUp();

		global $request, $user;

		$this->request = $this->createMock(request::class);
		$this->request->method('variable')->willReturnCallback(
			function ($key, $default = '') {
				return $this->input[$key] ?? $default;
			}
		);
		$request = $this->request;

		$this->user = $this->createMock(user::class);
		$this->user->method('is_setup')->willReturn(true);
		$this->user->lang = ['CONFIRM_CODE_WRONG' => 'CONFIRM_CODE_WRONG'];
		$this->user->ip = '192.0.2.1';
		$user = $this->user;

		$this->helper = $this->createMock(helper::class);
		$this->helper->method('uuid_v4')->willReturn('turnstile-test-idempotency-key');
	}

	public function test_registration_can_retry_with_a_fresh_token_after_other_validation_errors()
	{
		$this->input = ['cf-turnstile-response' => 'first-token'];
		$plugin = $this->plugin([new Response(200, [], '{"success":true}')]);

		$this->assertFalse($plugin->validate());
		$this->assertSame('@alfredoramos_cloudflare/captcha_turnstile.html', $plugin->get_template());

		$plugin->confirm_code = 'stale-core-proof';
		$hidden_fields = $plugin->get_hidden_fields();
		$this->assertArrayNotHasKey('confirm_code', $hidden_fields);
		$this->assertArrayHasKey('confirm_id', $hidden_fields);

		$this->input = $hidden_fields + ['cf-turnstile-response' => 'fresh-token'];
		$retry = $this->plugin([new Response(200, [], '{"success":true}')]);

		$this->assertFalse($retry->validate());
		$this->assertCount(2, $this->requests);

		parse_str((string) $this->requests[1]['request']->getBody(), $payload);
		$this->assertSame('fresh-token', $payload['response']);
	}

	public function test_success_is_cached_until_the_plugin_is_recreated()
	{
		$this->input = ['cf-turnstile-response' => 'valid-token'];
		$plugin = $this->plugin([new Response(200, [], '{"success":true}')]);

		$this->assertFalse($plugin->validate());
		$this->assertFalse($plugin->validate());
		$this->assertCount(1, $this->requests);
		$this->assertSame(['connect_timeout' => 5, 'timeout' => 10], $plugin->requested_options);
	}

	public function test_malformed_siteverify_json_returns_a_generic_error()
	{
		$this->input = ['cf-turnstile-response' => 'valid-token'];
		$plugin = $this->plugin([new Response(200, [], '{invalid')]);

		$this->assertSame('TURNSTILE_REQUEST_ERROR', $plugin->validate());
		$this->assertCount(1, $this->requests);
	}

	public function test_transport_retries_are_bounded_and_do_not_back_off_after_the_final_attempt()
	{
		$this->input = ['cf-turnstile-response' => 'valid-token'];
		$backoff_attempts = [];
		$this->helper->expects($this->exactly(2))
			->method('backoff_delay')
			->willReturnCallback(static function (int $attempt) use (&$backoff_attempts): void {
				$backoff_attempts[] = $attempt;
			});

		$plugin = $this->plugin([
			new ConnectException('network failure', new PsrRequest('POST', 'https://example.com')),
			new ConnectException('network failure', new PsrRequest('POST', 'https://example.com')),
			new ConnectException('network failure', new PsrRequest('POST', 'https://example.com'))
		]);

		$this->assertSame('TURNSTILE_REQUEST_ERROR', $plugin->validate());
		$this->assertSame([0, 1], $backoff_attempts);
		$this->assertCount(3, $this->requests);
	}

	public function test_solved_non_registration_captcha_keeps_existing_template_behavior()
	{
		$plugin = $this->plugin([]);
		$plugin->type = CONFIRM_LOGIN;
		$plugin->solved = true;
		$plugin->confirm_code = 'existing-proof';

		$this->assertFalse($plugin->get_template());
		$this->assertSame('existing-proof', $plugin->get_hidden_fields()['confirm_code']);
	}

	private function plugin(array $responses): turnstile_fixture
	{
		$language = $this->createMock(language::class);
		$language->method('lang')->willReturnCallback(static fn(string $key) => $key);

		$plugin = new turnstile_fixture(
			new config([
				'turnstile_key' => 'test-site-key',
				'turnstile_secret' => 'test-secret',
				'turnstile_theme' => 'auto',
				'turnstile_size' => 'normal',
				'turnstile_appearance' => 'always',
				'board_contact' => 'admin@example.com'
			]),
			$this->user,
			$this->request,
			$this->createMock(template::class),
			$language,
			$this->createMock(log_interface::class),
			$this->helper,
			'./',
			'php'
		);

		$stack = HandlerStack::create(new MockHandler($responses));
		$stack->push(Middleware::history($this->requests));
		$plugin->http_client = new Client(['handler' => $stack]);
		$plugin->type = CONFIRM_REG;
		$plugin->confirm_id = 'turnstile-test-confirm-id';
		$plugin->confirm_code = '';
		$plugin->code = 'turnstile-test-code';

		return $plugin;
	}
}
