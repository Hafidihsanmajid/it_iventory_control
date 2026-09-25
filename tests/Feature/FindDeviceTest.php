<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FindDeviceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_find_device_requires_authentication(): void
    {
        $response = $this->get(route('assets.find-device'));
        $response->assertRedirect(route('login'));
    }

    public function test_find_device_page_can_be_rendered_and_sidebar_has_link(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('assets.find-device'));
        $response->assertStatus(200);
        $response->assertSee('Find Device');
        $response->assertSee(route('assets.find-device'));
    }

    public function test_find_device_displays_usage_history_with_employee_and_location(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;

        $deptId = DB::table('departments')->insertGetId([
            'code' => 'dept-999',
            'name' => 'Departemen Testing IT',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $empId = DB::table('employees')->insertGetId([
            'employee_number' => 'EMP-TEST-01',
            'name' => 'Budi Testing Santoso',
            'department_id' => $deptId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locId = DB::table('locations')->insertGetId([
            'code' => 'LOC-TEST-01',
            'name' => 'Ruang Server Testing',
            'type' => 'office',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-FIND-001',
            'asset_category_id' => $catId,
            'device_name' => 'MacBook Pro M3 Max Testing',
            'serial_number' => 'SN-MBP-9999',
            'model' => 'Apple Silicon',
            'status' => 'assigned',
            'location_id' => $locId,
            'employee_id' => $empId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asset_movements')->insert([
            'asset_id' => $assetId,
            'movement_type' => 'assign',
            'to_location_id' => $locId,
            'to_employee_id' => $empId,
            'movement_date' => now(),
            'notes' => 'Catatan penyerahan laptop testing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.find-device'));
        $response->assertStatus(200);
        $response->assertSee('AST-FIND-001');
        $response->assertSee('MacBook Pro M3 Max Testing');
        $response->assertSee('Budi Testing Santoso');
        $response->assertSee('Ruang Server Testing');
        $response->assertSee('Catatan penyerahan laptop testing');
    }

    public function test_find_device_can_be_filtered_by_asset(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $asset1 = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-FIND-101',
            'asset_category_id' => $catId,
            'device_name' => 'Dell Latitude Filter 1',
            'location_id' => $locId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $asset2 = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-FIND-102',
            'asset_category_id' => $catId,
            'device_name' => 'Lenovo ThinkPad Filter 2',
            'location_id' => $locId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asset_movements')->insert([
            'asset_id' => $asset1,
            'movement_type' => 'assign',
            'movement_date' => now(),
            'notes' => 'Movement note asset 1 unique',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asset_movements')->insert([
            'asset_id' => $asset2,
            'movement_type' => 'assign',
            'movement_date' => now(),
            'notes' => 'Movement note asset 2 unique',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.find-device', ['asset_id' => $asset1]));
        $response->assertStatus(200);
        $response->assertSee('Movement note asset 1 unique');
        $response->assertDontSee('Movement note asset 2 unique');
    }

    public function test_find_device_search_works(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $emp = DB::table('employees')->insertGetId([
            'employee_number' => 'EMP-SRCH-88',
            'name' => 'Siti Khodijah Searchable',
            'department_id' => DB::table('departments')->value('id'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $asset = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-FIND-999',
            'asset_category_id' => $catId,
            'device_name' => 'iPad Air M2 Searchable',
            'location_id' => $locId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('asset_movements')->insert([
            'asset_id' => $asset,
            'to_employee_id' => $emp,
            'movement_type' => 'assign',
            'movement_date' => now(),
            'notes' => 'Distribusi unit khusus testing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Search by employee name
        $response1 = $this->actingAs($user)->get(route('assets.find-device', ['search' => 'Siti Khodijah']));
        $response1->assertStatus(200);
        $response1->assertSee('Siti Khodijah Searchable');
        $response1->assertSee('iPad Air M2 Searchable');

        // Search by device name
        $response2 = $this->actingAs($user)->get(route('assets.find-device', ['search' => 'iPad Air M2']));
        $response2->assertStatus(200);
        $response2->assertSee('Siti Khodijah Searchable');
        $response2->assertSee('AST-FIND-999');

        // Search non-existent
        $response3 = $this->actingAs($user)->get(route('assets.find-device', ['search' => 'NONEXISTENT_KEYWORD_XYZ']));
        $response3->assertStatus(200);
        $response3->assertSee('Tidak ada riwayat pergerakan / pemakaian device ditemukan');
    }

    public function test_find_device_pagination(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $asset = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-PAGE-TEST',
            'asset_category_id' => $catId,
            'device_name' => 'Pagination Device',
            'location_id' => $locId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 1; $i <= 15; $i++) {
            DB::table('asset_movements')->insert([
                'asset_id' => $asset,
                'movement_type' => 'assign',
                'movement_date' => now()->subDays($i),
                'notes' => 'Catatan riwayat nomor ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('assets.find-device'));
        $response->assertStatus(200);
        $response->assertSee('Menampilkan');
        $response->assertSee('10 per halaman');
        $response->assertSee('page=2', false);
    }
}
