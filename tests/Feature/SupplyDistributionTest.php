<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplyDistributionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sidebar_has_stok_supplies_and_riwayat_distribusi_links(): void
    {
        $user = User::first();

        $response = $this->actingAs($user)->get(route('supplies.index'));
        $response->assertStatus(200);
        $response->assertSee('Stok Supplies');
        $response->assertSee('Riwayat Distribusi');
        $response->assertSee(route('supplies.index'));
        $response->assertSee(route('supplies.history'));
    }

    public function test_stok_supplies_page_has_distribute_button_and_modal(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $supplyId = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-TEST-MODAL-01',
            'name' => 'Kertas A4 Testing',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stocks')->insert([
            'supply_item_id' => $supplyId,
            'location_id' => $locId,
            'quantity' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('supplies.index'));
        $response->assertStatus(200);

        // Check button
        $response->assertSee('data-hs-overlay="#distribute-supply-' . $supplyId . '"', false);
        $response->assertSee('Distribusi</button>', false);

        // Check modal contents
        $response->assertSee('id="distribute-supply-' . $supplyId . '"', false);
        $response->assertSee('SUP-TEST-MODAL-01');
        $response->assertSee('Kertas A4 Testing');
        $response->assertSee('Jumlah Stok Didistribusikan');
        $response->assertSee('Satuan');
        $response->assertSee('Box');
        $response->assertSee('Rol');
    }

    public function test_distribute_supply_decreases_stock_and_creates_movement(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $deptId = DB::table('departments')->insertGetId([
            'code' => 'dept-dist-supplies',
            'name' => 'Departemen Operasional',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $empId = DB::table('employees')->insertGetId([
            'employee_number' => 'EMP-SUP-01',
            'name' => 'Agus Karyawan Supplies',
            'department_id' => $deptId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supplyId = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-DIST-ACT-01',
            'name' => 'Pulpen Gel Hitam Testing',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stocks')->insert([
            'supply_item_id' => $supplyId,
            'location_id' => $locId,
            'quantity' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('supplies.distribute', $supplyId), [
            'quantity' => 5,
            'unit' => 'Box',
            'department_id' => $deptId,
            'employee_id' => $empId,
            'distribution_date' => '2026-09-21',
            'notes' => 'Distribusi awal bulan untuk departemen operasional',
        ]);

        $response->assertRedirect(route('supplies.history'));
        $response->assertSessionHas('success');

        // Verify remaining stock is 15
        $remainingStock = DB::table('supply_stocks')->where('supply_item_id', $supplyId)->sum('quantity');
        $this->assertEquals(15, $remainingStock);

        // Verify movement recorded
        $movement = DB::table('supply_stock_movements')
            ->where('supply_item_id', $supplyId)
            ->where('movement_type', 'distribution')
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(5, $movement->quantity);
        $this->assertEquals('Box', $movement->unit);
        $this->assertEquals($empId, $movement->employee_id);
        $this->assertEquals($deptId, $movement->department_id);
        $this->assertEquals('Agus Karyawan Supplies', $movement->recipient);
    }

    public function test_cannot_distribute_more_than_available_stock(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $supplyId = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-OVER-01',
            'name' => 'Toner Printer HP',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stocks')->insert([
            'supply_item_id' => $supplyId,
            'location_id' => $locId,
            'quantity' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('supplies.distribute', $supplyId), [
            'quantity' => 10, // Exceeds available stock (5)
            'unit' => 'Satuan',
            'distribution_date' => '2026-09-21',
        ]);

        $response->assertSessionHasErrors(['quantity']);

        // Stock should still be 5
        $stock = DB::table('supply_stocks')->where('supply_item_id', $supplyId)->sum('quantity');
        $this->assertEquals(5, $stock);
    }

    public function test_riwayat_distribusi_page_displays_distributed_items(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $supplyId = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-HIST-01',
            'name' => 'Lakban Bening Testing',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stock_movements')->insert([
            'supply_item_id' => $supplyId,
            'location_id' => $locId,
            'movement_type' => 'distribution',
            'quantity' => 3,
            'unit' => 'Rol',
            'recipient' => 'Pak Joko Logistik',
            'movement_date' => now(),
            'notes' => 'Keperluan packing warehouse',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('supplies.history'));
        $response->assertStatus(200);
        $response->assertSee('SUP-HIST-01');
        $response->assertSee('Lakban Bening Testing');
        $response->assertSee('3');
        $response->assertSee('Rol');
        $response->assertSee('Pak Joko Logistik');
        $response->assertSee('Keperluan packing warehouse');
    }

    public function test_riwayat_distribusi_search_and_filter(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $item1 = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-SRCH-A',
            'name' => 'Buku Catatan Eksekutif',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item2 = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-SRCH-B',
            'name' => 'Spidol Whiteboard Hitam',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stock_movements')->insert([
            'supply_item_id' => $item1,
            'location_id' => $locId,
            'movement_type' => 'distribution',
            'quantity' => 2,
            'unit' => 'Satuan',
            'recipient' => 'Rina HRD',
            'movement_date' => now(),
            'notes' => 'Catatan Rina Unik',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('supply_stock_movements')->insert([
            'supply_item_id' => $item2,
            'location_id' => $locId,
            'movement_type' => 'distribution',
            'quantity' => 12,
            'unit' => 'Box',
            'recipient' => 'Tono Training',
            'movement_date' => now(),
            'notes' => 'Catatan Tono Unik',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Search Rina
        $response1 = $this->actingAs($user)->get(route('supplies.history', ['search' => 'Rina HRD']));
        $response1->assertStatus(200);
        $response1->assertSee('Catatan Rina Unik');
        $response1->assertDontSee('Catatan Tono Unik');

        // Filter by item2
        $response2 = $this->actingAs($user)->get(route('supplies.history', ['supply_item_id' => $item2]));
        $response2->assertStatus(200);
        $response2->assertSee('Catatan Tono Unik');
        $response2->assertDontSee('Catatan Rina Unik');
    }

    public function test_riwayat_distribusi_pagination(): void
    {
        $user = User::first();
        $catId = DB::table('supply_categories')->value('id') ?? 1;
        $unitId = DB::table('units')->value('id') ?? 1;
        $locId = DB::table('locations')->value('id') ?? 1;

        $item = DB::table('supply_items')->insertGetId([
            'item_code' => 'SUP-PAG-TEST',
            'name' => 'Kabel UTP Cat6',
            'supply_category_id' => $catId,
            'unit_id' => $unitId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 1; $i <= 14; $i++) {
            DB::table('supply_stock_movements')->insert([
                'supply_item_id' => $item,
                'location_id' => $locId,
                'movement_type' => 'distribution',
                'quantity' => $i,
                'unit' => 'Rol',
                'movement_date' => now()->subDays($i),
                'notes' => 'Riwayat supplies ke-' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('supplies.history'));
        $response->assertStatus(200);
        $response->assertSee('Menampilkan');
        $response->assertSee('10 per halaman');
        $response->assertSee('page=2', false);
    }
}

