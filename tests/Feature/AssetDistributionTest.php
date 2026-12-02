<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AssetDistributionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_input_aset_modal_has_distribution_date_and_button(): void
    {
        $user = User::first();
        DB::table('assets')->insertOrIgnore([
            'id' => 99999,
            'asset_code' => 'AST-TEST-DIST-MODAL',
            'asset_category_id' => 1,
            'location_id' => 1,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.index'));

        $response->assertStatus(200);
        $response->assertSee('Tanggal distribusi');
        $response->assertSee('name="distribution_date"', false);
        $response->assertSee('name="department_id"', false);
        $response->assertSee('name="employee_id"', false);
        $response->assertSee('Pilih departemen');
        $response->assertSee('Pilih penerima');
        $response->assertSee('filterEmployeesByDepartment');
        $response->assertSee('syncDepartmentFromEmployee');
        $response->assertSee('data-department-id=');
        $response->assertSee('Distribusi</button>', false);
        $response->assertDontSee('Simpan distribusi');
    }

    public function test_distribute_asset_with_department_and_employee(): void
    {
        $user = User::first();

        // Create or find an unassigned asset
        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-DEPT-AST-' . uniqid(),
            'asset_category_id' => 1,
            'location_id' => 1,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $department = DB::table('departments')->where('is_active', true)->first();
        $employee = DB::table('employees')->where('is_active', true)->first();

        $response = $this->actingAs($user)->post(route('assets.distribute', $assetId), [
            'department_id' => $department->id,
            'employee_id' => $employee->id,
            'distribution_date' => '2026-09-21',
            'notes' => 'Distribusi via departemen',
        ]);

        $response->assertRedirect(route('assets.index'));

        $updatedAsset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals($employee->id, $updatedAsset->employee_id);
        $this->assertEquals('assigned', $updatedAsset->status);
        $this->assertEquals('2026-09-21', $updatedAsset->distribution_date);

        // Verify the location name matches the department name
        $location = DB::table('locations')->where('id', $updatedAsset->location_id)->first();
        $this->assertNotNull($location);
        $this->assertEquals($department->name, $location->name);

        $movement = DB::table('asset_movements')->where('asset_id', $assetId)->orderByDesc('id')->first();
        $this->assertNotNull($movement);
        $this->assertEquals('assign', $movement->movement_type);
        $this->assertEquals($updatedAsset->location_id, $movement->to_location_id);
        $this->assertEquals($employee->id, $movement->to_employee_id);
        $this->assertEquals('Distribusi via departemen', $movement->notes);
    }

    public function test_distribute_asset_with_date(): void
    {
        $user = User::first();

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-AST-' . uniqid(),
            'asset_category_id' => 1,
            'location_id' => 1,
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $location = DB::table('locations')->where('is_active', true)->first();
        $employee = DB::table('employees')->where('is_active', true)->first();

        $response = $this->actingAs($user)->post(route('assets.distribute', $assetId), [
            'location_id' => $location->id,
            'employee_id' => $employee->id,
            'distribution_date' => '2026-09-21',
            'notes' => 'Testing distribution date',
        ]);

        $response->assertRedirect(route('assets.index'));

        $updatedAsset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals($location->id, $updatedAsset->location_id);
        $this->assertEquals($employee->id, $updatedAsset->employee_id);
        $this->assertEquals('assigned', $updatedAsset->status);
        $this->assertEquals('2026-09-21', $updatedAsset->distribution_date);

        $movement = DB::table('asset_movements')->where('asset_id', $assetId)->orderByDesc('id')->first();
        $this->assertNotNull($movement);
        $this->assertEquals('assign', $movement->movement_type);
        $this->assertEquals('Testing distribution date', $movement->notes);
        $this->assertStringStartsWith('2026-09-21', $movement->movement_date);
    }

    public function test_fix_aset_page_does_not_render_edit_and_delete_buttons(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-FIX-ACT-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'ThinkCentre Fixed Testing',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'distribution_date' => '2026-09-21',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.index', ['mode' => 'distribution']));
        $response->assertStatus(200);

        // Ensure Edit and Delete buttons are NOT present on Fix Aset
        $response->assertDontSee('data-hs-overlay="#edit-asset-' . $assetId . '"', false);
        $response->assertDontSee('id="edit-asset-' . $assetId . '"', false);
        $response->assertDontSee('Edit</button>', false);
        $response->assertDontSee('Delete</button>', false);

        // Ensure Pindah Aset button is present
        $response->assertSee('Pindah Aset');
        $response->assertSee('data-hs-overlay="#relocate-asset-' . $assetId . '"', false);
    }

    public function test_can_update_asset_from_fix_aset(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-FIX-UPD-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'Original Device Name',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'distribution_date' => '2026-09-20',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('assets.distribution'))
            ->put(route('assets.update', $assetId), [
                'asset_code' => 'TEST-FIX-UPD-NEW',
                'asset_category_id' => $catId,
                'device_name' => 'Updated Device Name',
                'employee_id' => $empId,
                'distribution_date' => '2026-09-21',
            ]);

        $response->assertRedirect(route('assets.distribution'));

        $asset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals('Updated Device Name', $asset->device_name);
        $this->assertEquals('TEST-FIX-UPD-NEW', $asset->asset_code);
        $this->assertEquals($empId, $asset->employee_id);
    }

    public function test_can_delete_asset_from_fix_aset(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-FIX-DEL-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'To Be Deleted Asset',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('assets.distribution'))
            ->delete(route('assets.destroy', $assetId));

        $response->assertRedirect(route('assets.distribution'));

        $asset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertNotNull($asset->deleted_at);
    }

    public function test_fix_aset_has_pindah_aset_button_and_modal(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'TEST-RELOC-VIEW-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'Laptop Pindah Test',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.index', ['mode' => 'distribution']));

        $response->assertStatus(200);
        $response->assertSee('Pindah Aset');
        $response->assertSee('data-hs-overlay="#relocate-asset-' . $assetId . '"', false);
        $response->assertSee('id="relocate-asset-' . $assetId . '"', false);
        $response->assertSee('name="department_id"', false);
        $response->assertSee('name="employee_id"', false);
        $response->assertSee('name="distribution_date"', false);
        $response->assertSee('name="notes"', false);
    }

    public function test_relocate_asset_updates_location_and_employee_and_records_movement(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;

        $dept1 = DB::table('departments')->insertGetId([
            'code' => 'D1-' . uniqid(),
            'name' => 'Dept Asal ' . uniqid(),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $emp1 = DB::table('employees')->insertGetId([
            'employee_number' => 'EMP1-' . uniqid(),
            'name' => 'Karyawan Lama ' . uniqid(),
            'department_id' => $dept1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $loc1 = DB::table('locations')->insertGetId([
            'code' => 'L1-' . uniqid(),
            'name' => 'Dept Asal',
            'type' => 'office',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dept2 = DB::table('departments')->insertGetId([
            'code' => 'D2-' . uniqid(),
            'name' => 'Dept Tujuan ' . uniqid(),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $emp2 = DB::table('employees')->insertGetId([
            'employee_number' => 'EMP2-' . uniqid(),
            'name' => 'Karyawan Baru ' . uniqid(),
            'department_id' => $dept2,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-MOVE-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'MacBook Pro Move',
            'location_id' => $loc1,
            'employee_id' => $emp1,
            'distribution_date' => '2026-09-01',
            'status' => 'assigned',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->from(route('assets.index', ['mode' => 'distribution']))
            ->post(route('assets.relocate', $assetId), [
                'department_id' => $dept2,
                'employee_id' => $emp2,
                'distribution_date' => '2026-09-21',
                'notes' => 'Mutasi kerja antar departemen',
            ]);

        $response->assertRedirect(route('assets.index', ['mode' => 'distribution']));

        // Verify assets table updated
        $updatedAsset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals($emp2, $updatedAsset->employee_id);
        $this->assertEquals('2026-09-21', $updatedAsset->distribution_date);

        $newLocation = DB::table('locations')->where('id', $updatedAsset->location_id)->first();
        $this->assertNotNull($newLocation);
        $targetDept = DB::table('departments')->where('id', $dept2)->first();
        $this->assertEquals(strtolower($targetDept->name), strtolower($newLocation->name));

        // Verify movement record created
        $movement = DB::table('asset_movements')->where('asset_id', $assetId)->where('movement_type', 'relocate')->first();
        $this->assertNotNull($movement);
        $this->assertEquals($loc1, $movement->from_location_id);
        $this->assertEquals($newLocation->id, $movement->to_location_id);
        $this->assertEquals($emp1, $movement->from_employee_id);
        $this->assertEquals($emp2, $movement->to_employee_id);
        $this->assertEquals('Mutasi kerja antar departemen', $movement->notes);

        // Verify Fix Aset view displays new user
        $viewResponse = $this->actingAs($user)->get(route('assets.index', ['mode' => 'distribution', 'search' => $updatedAsset->asset_code]));
        $viewResponse->assertStatus(200);
        $targetEmp = DB::table('employees')->where('id', $emp2)->first();
        $viewResponse->assertSee($targetEmp->name);

        // Verify Find Device displays relocation entry
        $findDeviceResponse = $this->actingAs($user)->get(route('assets.find-device', ['asset_id' => $assetId]));
        $findDeviceResponse->assertStatus(200);
        $findDeviceResponse->assertSee('Relokasi');
        $findDeviceResponse->assertSee($targetEmp->name);
    }

    public function test_fix_aset_search_form_preserves_distribution_mode(): void
    {
        $user = User::first();
        $response = $this->actingAs($user)->get(route('assets.distribution'));

        // Route should redirect with mode=distribution
        $response->assertRedirect(route('assets.index', ['mode' => 'distribution']));

        $pageResponse = $this->actingAs($user)->get(route('assets.index', ['mode' => 'distribution']));
        $pageResponse->assertStatus(200);

        // Ensure search form contains hidden input name="mode" value="distribution"
        $pageResponse->assertSee('<input type="hidden" name="mode" value="distribution">', false);

        // Ensure page title is Fix Aset
        $pageResponse->assertSee('Fix Aset');

        // Check search functionality remains on Fix Aset
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-FIX-SEARCH-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'Searchable Fix Asset Device',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'distribution_date' => '2026-09-22',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $searchResponse = $this->actingAs($user)->get(route('assets.index', [
            'mode' => 'distribution',
            'search' => 'Searchable Fix Asset Device',
        ]));

        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('Searchable Fix Asset Device');
        $searchResponse->assertSee('Fix Aset');
        $searchResponse->assertSee('Pindah Aset');
        $searchResponse->assertDontSee('Distribusi</button>', false);

        // Reset button should point to Fix Aset
        $searchResponse->assertSee(route('assets.distribution'));

        // Forward query params if accessing /data-barang/aset/distribusi with search
        $directDistSearchResponse = $this->actingAs($user)->get(route('assets.distribution', ['search' => 'Searchable Fix Asset Device']));
        $directDistSearchResponse->assertRedirect(route('assets.index', ['mode' => 'distribution', 'search' => 'Searchable Fix Asset Device']));
    }

    public function test_relocate_modal_has_storage_it_option_and_js_toggle(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $empId = DB::table('employees')->value('id') ?? 1;

        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => 'AST-MODAL-RELOC-' . uniqid(),
            'asset_category_id' => $catId,
            'device_name' => 'Modal Relocate Test Device',
            'location_id' => $locId,
            'employee_id' => $empId,
            'status' => 'assigned',
            'distribution_date' => '2026-09-22',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('assets.index', ['mode' => 'distribution']));

        $response->assertStatus(200);
        $response->assertSee('value="storage_it"', false);
        $response->assertSee('Storage IT (Kembali ke Gudang IT)');
        $response->assertSee('handleRelocateDepartmentChange');
        $response->assertSee('relocate-emp-container-' . $assetId);
    }

    public function test_relocate_asset_to_storage_it_and_separate_tables_in_input_aset(): void
    {
        $user = User::first();
        $catId = DB::table('asset_categories')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;
        $employee = DB::table('employees')->where('is_active', true)->first();

        // 1. Create an asset assigned to an employee (in Fix Aset)
        $assetCode = 'AST-RETURN-TEST-' . uniqid();
        $assetId = DB::table('assets')->insertGetId([
            'asset_code' => $assetCode,
            'asset_category_id' => $catId,
            'device_name' => 'MacBook Air Returnable',
            'model' => 'Apple M2 13-inch',
            'location_id' => $locId,
            'employee_id' => $employee->id,
            'status' => 'assigned',
            'is_returned' => false,
            'distribution_date' => '2026-01-10',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Also create a brand new asset (never distributed, is_returned = false)
        $newAssetCode = 'AST-NEW-TEST-' . uniqid();
        $newAssetId = DB::table('assets')->insertGetId([
            'asset_code' => $newAssetCode,
            'asset_category_id' => $catId,
            'device_name' => 'Brand New ThinkPad',
            'model' => 'ThinkPad T14 Gen 4',
            'location_id' => 1,
            'employee_id' => null,
            'status' => 'available',
            'is_returned' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Relocate the assigned asset to Storage IT (employee_id is not provided / nullable)
        $relocateResponse = $this->actingAs($user)->post(route('assets.relocate', $assetId), [
            'department_id' => 'storage_it',
            'distribution_date' => '2026-09-23',
            'notes' => 'Dikembalikan karena karyawan resign',
        ]);

        $relocateResponse->assertSessionHas('success', 'Aset berhasil dipindahkan ke Storage IT.');

        // Verify asset in DB
        $updatedAsset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertNull($updatedAsset->employee_id);
        $this->assertEquals('available', $updatedAsset->status);
        $this->assertTrue((bool) $updatedAsset->is_returned);
        $this->assertNull($updatedAsset->distribution_date);

        // Verify movement
        $movement = DB::table('asset_movements')->where('asset_id', $assetId)->orderByDesc('id')->first();
        $this->assertNotNull($movement);
        $this->assertEquals('return', $movement->movement_type);
        $this->assertEquals($employee->id, $movement->from_employee_id);
        $this->assertNull($movement->to_employee_id);
        $this->assertEquals('Dikembalikan karena karyawan resign', $movement->notes);

        // 3. Visit Input Aset page: Verify both tables are rendered and items correctly separated
        $inputAsetResponse = $this->actingAs($user)->get(route('assets.index', ['per_page' => 100]));
        $inputAsetResponse->assertStatus(200);

        // Table 1 header
        $inputAsetResponse->assertSee('Daftar Aset Baru');
        $inputAsetResponse->assertDontSee('@else');
        $inputAsetResponse->assertDontSee('Daftar Aset Baru@');
        // Table 2 header
        $inputAsetResponse->assertSee('Daftar Aset Masuk Kembali (Storage IT)');

        // Check content in respective sections
        $inputAsetResponse->assertSee($newAssetCode);
        $inputAsetResponse->assertSee($assetCode);
        $inputAsetResponse->assertSee('MacBook Air Returnable');
        $inputAsetResponse->assertSee('Brand New ThinkPad');

        // Strictly verify that returned asset is ONLY in returnedItems and NOT in items
        $viewItems = $inputAsetResponse->viewData('items');
        $viewReturnedItems = $inputAsetResponse->viewData('returnedItems');
        $this->assertNotNull($viewReturnedItems);
        $this->assertTrue(collect($viewItems->items())->contains('asset_code', $newAssetCode));
        $this->assertFalse(collect($viewItems->items())->contains('asset_code', $assetCode));
        $this->assertTrue(collect($viewReturnedItems->items())->contains('asset_code', $assetCode));
        $this->assertFalse(collect($viewReturnedItems->items())->contains('asset_code', $newAssetCode));

        // 4. Re-distribute the returned asset to another employee
        $targetDepartment = DB::table('departments')->where('is_active', true)->first();
        $targetEmployee = DB::table('employees')->where('is_active', true)->where('id', '!=', $employee->id)->first() ?? $employee;

        $distributeResponse = $this->actingAs($user)->post(route('assets.distribute', $assetId), [
            'department_id' => $targetDepartment->id,
            'employee_id' => $targetEmployee->id,
            'distribution_date' => '2026-09-24',
            'notes' => 'Redistribusi aset bekas dari Storage IT',
        ]);

        $distributeResponse->assertRedirect(route('assets.index'));

        $redistributedAsset = DB::table('assets')->where('id', $assetId)->first();
        $this->assertEquals($targetEmployee->id, $redistributedAsset->employee_id);
        $this->assertEquals('assigned', $redistributedAsset->status);
        $this->assertFalse((bool) $redistributedAsset->is_returned);
        $this->assertEquals('2026-09-24', $redistributedAsset->distribution_date);
    }
}

