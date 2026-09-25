<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SystemManagementPaginationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_system_management_tables_render_transparent_pagination(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('system-management.index'));
        $response->assertStatus(200);

        // All 4 tables should render transparent pagination footer
        $response->assertSee('10 per halaman');
        $response->assertSee('Menampilkan');
        $response->assertSee('Prev');
        $response->assertSee('Next');
    }

    public function test_multi_page_pagination_when_items_exceed_10(): void
    {
        $user = User::first();

        // Create extra asset categories so total exceeds 10
        for ($i = 7; $i <= 12; $i++) {
            DB::table('asset_categories')->insert([
                'code' => 'kset-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'name' => 'Kategori Tambahan ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('system-management.index'));
        $response->assertStatus(200);
        $response->assertSee('asset_page=2', false);

        // Check page 2
        $responsePage2 = $this->actingAs($user)->get(route('system-management.index', [
            'asset_page' => 2,
        ]));
        $responsePage2->assertStatus(200);
        $responsePage2->assertSee('kset-011');
        $responsePage2->assertSee('kset-012');
        $responsePage2->assertSee('Prev');
    }

    public function test_independent_page_parameters_with_query_string(): void
    {
        $user = User::first();

        for ($i = 7; $i <= 12; $i++) {
            DB::table('asset_categories')->insert([
                'code' => 'kset-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'name' => 'Kategori Extra ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('system-management.index', [
            'dept_page' => 2,
            'emp_page' => 2,
        ]));

        $response->assertStatus(200);
        $response->assertSee('asset_page=2', false);
        $response->assertSee('dept_page=2', false);
        $response->assertSee('emp_page=2', false);
    }
}
