<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SessionIdleTimeoutTest extends TestCase
{
    public function test_session_idle_timeout_defaults_to_five_minutes(): void
    {
        $this->assertSame(300, config('session.idle_timeout'));
    }

    public function test_authenticated_layout_exposes_five_minute_idle_timeout_config(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('data-session-timeout-ms="300000"', false);
        $response->assertSee('data-session-ping-url="' . route('session.ping') . '"', false);
        $response->assertSee('data-session-logout-url="' . route('logout') . '"', false);
        $response->assertSee('data-session-login-timeout-url="' . route('login', ['timeout' => 1]) . '"', false);
    }

    public function test_user_stays_authenticated_when_active_within_five_minutes(): void
    {
        $user = User::first();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->travel(4)->minutes();

        $this->postJson(route('session.ping'))->assertNoContent();

        $this->travel(4)->minutes();

        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_is_automatically_logged_out_after_five_minutes_of_inactivity(): void
    {
        $user = User::first();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->travel(5)->minutes();

        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login', ['timeout' => 1]));
        $response->assertSessionHas('status');
        $this->assertGuest();
    }

    public function test_json_request_returns_unauthorized_and_logs_out_after_five_minutes_of_inactivity(): void
    {
        $user = User::first();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->travel(5)->minutes();

        $response = $this->postJson(route('session.ping'));

        $response->assertStatus(401);
        $response->assertJson([
            'redirect' => route('login', ['timeout' => 1]),
        ]);
        $this->assertGuest();
    }

    public function test_login_page_displays_timeout_notice_when_redirected_from_idle_logout(): void
    {
        $response = $this->get(route('login', ['timeout' => 1]));

        $response->assertOk();
        $response->assertSee('Sesi login Anda telah berakhir karena tidak ada aktivitas selama 5 menit.');
    }

    public function test_logout_supports_json_response_for_auto_logout(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->postJson(route('logout'));

        $response->assertOk();
        $response->assertJson(['logged_out' => true]);
        $this->assertGuest();
    }
}
