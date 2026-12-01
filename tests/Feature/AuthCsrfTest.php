<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class AuthCsrfTest extends TestCase
{
    public function test_login_page_has_no_store_cache_headers_and_csrf_refresh_script(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $response->assertSee(route('csrf.token'), false);
    }

    public function test_csrf_token_endpoint_returns_current_token_without_caching(): void
    {
        $response = $this->getJson('/csrf-token');

        $response->assertStatus(200);
        $response->assertJsonStructure(['token']);
        $this->assertNotEmpty($response->json('token'));

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_logout_invalidates_session_and_regenerates_csrf_token(): void
    {
        $this->get('/');
        $initialToken = csrf_token();
        session()->put('test_key', 'test_value');

        $response = $this->get('/logout');

        $response->assertRedirect('/');
        $this->assertFalse(session()->has('test_key'));
        $this->assertNotSame($initialToken, csrf_token());
    }

    public function test_token_mismatch_on_login_redirects_to_login_with_alert_and_username(): void
    {
        $request = Request::create('/login', 'POST', [
            'username' => 'admin_user',
            'password' => 'secret',
        ]);
        $request->setLaravelSession(app('session.store'));

        /** @var Handler $handler */
        $handler = app(Handler::class);
        $response = $handler->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('admin.login'), $response->headers->get('Location'));
        $this->assertSame('Your session expired. Please sign in again.', session('alert'));
        $this->assertSame('admin_user', session()->getOldInput('username'));
    }

    public function test_token_mismatch_on_json_request_returns_419_json(): void
    {
        $request = Request::create('/login', 'POST', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        /** @var Handler $handler */
        $handler = app(Handler::class);
        $response = $handler->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(419, $response->getStatusCode());
    }
}
