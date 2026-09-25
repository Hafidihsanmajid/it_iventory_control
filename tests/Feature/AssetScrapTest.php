<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetScrapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sidebar_has_scrapt_device_menu_with_submenus(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Scrapt Device');
        $response->assertSee(route('scrapt.index'));
        $response->assertSee('Data Aset');
        $response->assertSee(route('scrapt.history'));
        $response->assertSee('Riwayat Scrapt');
    }

    public function test_scrapt_data_aset_page_renders_correctly(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('scrapt.index'));

        $response->assertStatus(200);
        $response->assertSee('Scrapt Device');
        $response->assertSee('Data Aset');
        $response->assertSee('Total Aset Aktual');
        $response->assertSee('Rekomendasi Jual');
        $response->assertSee('Siap Dijual');
        $response->assertSee('Sudah Terjual');
        $response->assertSee('Cetak Excel');
    }

    public function test_scrapt_riwayat_page_renders_with_history_metrics(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $assetCode = 'AST-HIST-RENDER-' . uniqid();
        DB::table('assets')->insert([
            'asset_code' => $assetCode,
            'device_name' => 'Device Terjual Riwayat',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'is_scrap' => true,
            'scrap_status' => 'sold',
            'scrap_date' => '2026-09-22',
            'scrap_price' => 1250000,
            'scrap_buyer' => 'PT Daur Ulang Sentosa',
            'scrap_notes' => 'Aset motherboard rusak',
            'status' => 'disposed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('scrapt.history'));

        $response->assertStatus(200);
        $response->assertSee('Riwayat Scrapt');
        $response->assertSee('Total Aset Ter-scrap');
        $response->assertSee('Total Nilai Penjualan');
        $response->assertSee($assetCode);
        $response->assertSee('PT Daur Ulang Sentosa');
        $response->assertSee('1.250.000');
    }

    public function test_scrapt_riwayat_search_and_filters(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $code1 = 'AST-SRCH-1-' . uniqid();
        $code2 = 'AST-SRCH-2-' . uniqid();

        DB::table('assets')->insert([
            'asset_code' => $code1,
            'device_name' => 'Printer HP Tua',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'is_scrap' => true,
            'scrap_status' => 'sold',
            'scrap_date' => '2026-09-10',
            'scrap_price' => 200000,
            'scrap_buyer' => 'Pengepul Logam Jaya',
            'status' => 'disposed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('assets')->insert([
            'asset_code' => $code2,
            'device_name' => 'Server Rack Rusak',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'is_scrap' => true,
            'scrap_status' => 'sold',
            'scrap_date' => '2026-09-20',
            'scrap_price' => 2500000,
            'scrap_buyer' => 'Vendor Elektronik Berkah',
            'status' => 'disposed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Search by buyer
        $responseSearch = $this->actingAs($user)->get(route('scrapt.history', ['search' => 'Logam Jaya']));
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee($code1);
        $responseSearch->assertDontSee($code2);

        // Filter by date
        $responseDate = $this->actingAs($user)->get(route('scrapt.history', ['start_date' => '2026-09-15', 'end_date' => '2026-09-22']));
        $responseDate->assertStatus(200);
        $responseDate->assertSee($code2);
        $responseDate->assertDontSee($code1);
    }

    public function test_can_export_scrapt_history(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('scrapt.history.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
    }

    public function test_scrap_page_filters_old_and_damaged_assets(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $newGoodCode = 'AST-NEW-GOOD-' . uniqid();
        $fourYearCode = 'AST-4YR-' . uniqid();
        $damagedCode = 'AST-DMG-' . uniqid();
        $sixYearOldCode = 'AST-6YR-' . uniqid();

        // New good asset (6 months) - assigned to employee
        DB::table('assets')->insert([
            'asset_code' => $newGoodCode,
            'device_name' => 'Device Baru Bagus',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'purchase_date' => Carbon::now()->subMonths(6)->format('Y-m-d'),
            'condition' => 'good',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4-year-old asset (not yet > 5 years, good condition) - assigned to employee
        DB::table('assets')->insert([
            'asset_code' => $fourYearCode,
            'device_name' => 'Device 4 Tahun',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'purchase_date' => Carbon::now()->subYears(4)->format('Y-m-d'),
            'condition' => 'good',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Damaged asset - assigned to employee
        DB::table('assets')->insert([
            'asset_code' => $damagedCode,
            'device_name' => 'Device Rusak Parah',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'purchase_date' => Carbon::now()->subYear()->format('Y-m-d'),
            'condition' => 'damaged',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Asset older than 5 years (6 years ago) - assigned to employee
        DB::table('assets')->insert([
            'asset_code' => $sixYearOldCode,
            'device_name' => 'Device Jadul 6 Tahun',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'purchase_date' => Carbon::now()->subYears(6)->format('Y-m-d'),
            'condition' => 'good',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Filter by recommendation
        $response = $this->actingAs($user)->get(route('scrapt.index', ['filter' => 'recommendation']));
        $response->assertStatus(200);
        $response->assertSee($damagedCode);
        $response->assertSee($sixYearOldCode);
        $response->assertDontSee($newGoodCode);
        $response->assertDontSee($fourYearCode);
    }

    public function test_can_sell_scrap_asset_and_creates_movement(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-SELL-' . uniqid(),
            'device_name' => 'Device Siap Jual',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'condition' => 'damaged',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('scrapt.index'))
            ->post(route('assets.sell', $assetId), [
                'scrap_status' => 'sold',
                'condition' => 'damaged',
                'scrap_date' => '2026-09-22',
                'scrap_price' => 750000,
                'scrap_buyer' => 'CV Berkah Rongsok IT',
                'scrap_notes' => 'Motherboard mati total, dijual rongsokan',
            ]);

        $response->assertRedirect(route('scrapt.index'));
        $response->assertSessionHas('success');

        $updated = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals(1, $updated->is_scrap);
        $this->assertEquals('sold', $updated->scrap_status);
        $this->assertEquals(750000, (int) $updated->scrap_price);
        $this->assertEquals('CV Berkah Rongsok IT', $updated->scrap_buyer);
        $this->assertEquals('disposed', $updated->status);

        // Check movement created
        $movement = DB::table('asset_movements')->where('asset_id', $assetId)->where('movement_type', 'scrap')->first();
        $this->assertNotNull($movement);
        $this->assertStringContainsString('CV Berkah Rongsok IT', $movement->notes);
        $this->assertStringContainsString('750.000', $movement->notes);
    }

    public function test_can_cancel_scrap_asset(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-CANCEL-' . uniqid(),
            'device_name' => 'Device Batal Scrap',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'is_scrap' => true,
            'scrap_status' => 'sold',
            'scrap_date' => '2026-09-20',
            'scrap_price' => 500000,
            'status' => 'disposed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('scrapt.index'))
            ->post(route('assets.cancel-scrap', $assetId));

        $response->assertRedirect(route('scrapt.index'));
        $response->assertSessionHas('success');

        $asset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals(0, $asset->is_scrap);
        $this->assertNull($asset->scrap_status);
        $this->assertNull($asset->scrap_price);
        $this->assertEquals('available', $asset->status);
    }

    public function test_sold_asset_appears_in_find_device_history(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-HIST-' . uniqid(),
            'device_name' => 'Device History Test',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'condition' => 'damaged',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('assets.sell', $assetId), [
            'scrap_status' => 'sold',
            'condition' => 'damaged',
            'scrap_date' => '2026-09-22',
            'scrap_price' => 300000,
            'scrap_buyer' => 'Pengepul Besi Tua',
            'scrap_notes' => 'Aset rusak dan dijual',
        ]);

        $response = $this->actingAs($user)->get(route('assets.find-device', ['asset_id' => $assetId]));
        $response->assertStatus(200);
        $response->assertSee('Scrap / Terjual');
        $response->assertSee('Pengepul Besi Tua');
    }

    public function test_can_export_scrap_assets(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('assets.scrap.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
    }

    public function test_scrap_data_aset_shows_only_assigned_assets_and_excludes_storage_and_sold_assets(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assignedCode = 'AST-ASSIGNED-' . uniqid();
        $unassignedCode = 'AST-UNASSIGNED-' . uniqid();
        $soldCode = 'AST-SOLD-ONLY-' . uniqid();

        // 1. Assigned actual asset (Fix Aset) -> MUST appear in scrapt.index
        DB::table('assets')->insert([
            'asset_code' => $assignedCode,
            'device_name' => 'Device Fix Aset Aktif',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'condition' => 'good',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Unassigned asset (Storage IT / New) -> MUST NOT appear in scrapt.index
        DB::table('assets')->insert([
            'asset_code' => $unassignedCode,
            'device_name' => 'Device Storage Belum Distribusi',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => null,
            'condition' => 'good',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Sold asset -> MUST NOT appear in scrapt.index, MUST appear in scrapt.history
        DB::table('assets')->insert([
            'asset_code' => $soldCode,
            'device_name' => 'Device Sudah Dijual',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'condition' => 'damaged',
            'is_scrap' => true,
            'scrap_status' => 'sold',
            'scrap_date' => '2026-09-22',
            'scrap_price' => 500000,
            'scrap_buyer' => 'Pengepul Terverifikasi',
            'status' => 'disposed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Check scrapt.index (Data Aset)
        $responseIndex = $this->actingAs($user)->get(route('scrapt.index'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee($assignedCode);
        $responseIndex->assertDontSee($unassignedCode);
        $responseIndex->assertDontSee($soldCode);

        // Check scrapt.history (Riwayat Scrapt)
        $responseHistory = $this->actingAs($user)->get(route('scrapt.history'));
        $responseHistory->assertStatus(200);
        $responseHistory->assertSee($soldCode);
        $responseHistory->assertDontSee($assignedCode);
        $responseHistory->assertDontSee($unassignedCode);
    }

    public function test_selling_asset_removes_it_from_data_aset_and_shows_in_riwayat_scrapt(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetCode = 'AST-TRANSIT-SELL-' . uniqid();
        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => $assetCode,
            'device_name' => 'Device Mau Dijual',
            'asset_category_id' => $catId,
            'location_id' => $locId,
            'employee_id' => $empId,
            'condition' => 'damaged',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Prior to selling: asset appears in scrapt.index
        $resBefore = $this->actingAs($user)->get(route('scrapt.index'));
        $resBefore->assertSee($assetCode);

        // Sell the asset
        $this->actingAs($user)->post(route('assets.sell', $assetId), [
            'scrap_status' => 'sold',
            'condition' => 'damaged',
            'scrap_date' => '2026-09-23',
            'scrap_price' => 850000,
            'scrap_buyer' => 'Pembeli Scrap Sukses',
            'scrap_notes' => 'Dijual langsung dari Fix Aset',
        ]);

        // After selling: MUST NOT appear in scrapt.index
        $resAfter = $this->actingAs($user)->get(route('scrapt.index'));
        $resAfter->assertDontSee($assetCode);

        // After selling: MUST appear in scrapt.history
        $resHistory = $this->actingAs($user)->get(route('scrapt.history'));
        $resHistory->assertSee($assetCode);
        $resHistory->assertSee('Pembeli Scrap Sukses');
    }
}
