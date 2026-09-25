<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('login');
    }

    public function test_dashboard_displays_active_and_total_assets_split_card(): void
    {
        $user = \App\Models\User::first();
        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Aset Aktif');
        $response->assertSee('Total Aset');
        $response->assertSee('Fix Aset');
        $response->assertSee('Storage IT');
    }
}
