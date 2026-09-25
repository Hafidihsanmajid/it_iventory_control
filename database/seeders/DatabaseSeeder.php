<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::query()->updateOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => 'Administrator IT',
            'password' => 'admin123',
        ]);

        $department = DB::table('departments')->updateOrInsert(
            ['code' => 'IT'],
            ['name' => 'Information Technology', 'description' => 'Departemen pengelola perangkat dan kebutuhan IT.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        $departmentId = DB::table('departments')->where('code', 'IT')->value('id');

        DB::table('locations')->updateOrInsert(
            ['code' => 'IT-WH'],
            ['name' => 'Storage IT', 'type' => 'warehouse', 'description' => 'Lokasi utama penyimpanan aset dan supplies IT.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        $locationId = DB::table('locations')->where('code', 'IT-WH')->value('id');

        foreach ([
            ['code' => 'LAPTOP', 'name' => 'Laptop'],
            ['code' => 'MONITOR', 'name' => 'Monitor'],
            ['code' => 'NETWORK', 'name' => 'Perangkat Jaringan'],
        ] as $category) {
            DB::table('asset_categories')->updateOrInsert(
                ['code' => $category['code']],
                [...$category, 'description' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        foreach (['Lenovo', 'Dell', 'TP-Link'] as $brand) {
            DB::table('brands')->updateOrInsert(
                ['name' => $brand],
                ['description' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        DB::table('suppliers')->updateOrInsert(
            ['code' => 'SUP-001'],
            ['name' => 'PT Solusi Teknologi', 'contact_person' => 'Andi', 'phone' => '021-5551234', 'email' => 'sales@solusiteknologi.test', 'address' => 'Jakarta', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('employees')->updateOrInsert(
            ['employee_number' => 'IT-001'],
            ['name' => 'Administrator IT', 'email' => 'admin@example.com', 'department_id' => $departmentId, 'user_id' => $user->id, 'position' => 'IT Administrator', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        $employeeId = DB::table('employees')->where('employee_number', 'IT-001')->value('id');

        foreach ([
            ['code' => 'CABLE', 'name' => 'Kabel'],
            ['code' => 'TONER', 'name' => 'Toner'],
            ['code' => 'ACCESSORY', 'name' => 'Aksesori IT'],
        ] as $category) {
            DB::table('supply_categories')->updateOrInsert(
                ['code' => $category['code']],
                [...$category, 'description' => null, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        foreach ([['name' => 'Piece', 'symbol' => 'pcs'], ['name' => 'Box', 'symbol' => 'box'], ['name' => 'Roll', 'symbol' => 'roll']] as $unit) {
            DB::table('units')->updateOrInsert(
                ['symbol' => $unit['symbol']],
                [...$unit, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $laptopCategoryId = DB::table('asset_categories')->where('code', 'LAPTOP')->value('id');
        $networkCategoryId = DB::table('asset_categories')->where('code', 'NETWORK')->value('id');
        $lenovoId = DB::table('brands')->where('name', 'Lenovo')->value('id');
        $tpLinkId = DB::table('brands')->where('name', 'TP-Link')->value('id');
        $supplierId = DB::table('suppliers')->where('code', 'SUP-001')->value('id');

        DB::table('assets')->updateOrInsert(
            ['asset_code' => 'AST-2026-0001'],
            ['serial_number' => 'LEN-IT-001', 'asset_category_id' => $laptopCategoryId, 'brand_id' => $lenovoId, 'supplier_id' => $supplierId, 'model' => 'ThinkPad E14', 'specification' => 'Intel Core i5, RAM 16 GB, SSD 512 GB', 'purchase_date' => '2026-01-15', 'purchase_price' => 12500000, 'warranty_until' => '2027-01-15', 'condition' => 'good', 'status' => 'assigned', 'location_id' => $locationId, 'employee_id' => $employeeId, 'notes' => 'Laptop administrator IT.', 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('assets')->updateOrInsert(
            ['asset_code' => 'AST-2026-0002'],
            ['serial_number' => 'TPL-IT-001', 'asset_category_id' => $networkCategoryId, 'brand_id' => $tpLinkId, 'supplier_id' => $supplierId, 'model' => 'Omada Router', 'specification' => 'Gigabit router untuk jaringan kantor.', 'purchase_date' => '2026-02-10', 'purchase_price' => 1850000, 'warranty_until' => '2027-02-10', 'condition' => 'good', 'status' => 'available', 'location_id' => $locationId, 'employee_id' => null, 'notes' => null, 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]
        );

        $cableCategoryId = DB::table('supply_categories')->where('code', 'CABLE')->value('id');
        $tonerCategoryId = DB::table('supply_categories')->where('code', 'TONER')->value('id');
        $pieceId = DB::table('units')->where('symbol', 'pcs')->value('id');
        $boxId = DB::table('units')->where('symbol', 'box')->value('id');
        DB::table('supply_items')->updateOrInsert(
            ['item_code' => 'SUP-IT-0001'],
            ['name' => 'Kabel LAN Cat6', 'supply_category_id' => $cableCategoryId, 'unit_id' => $pieceId, 'brand' => 'Generic', 'minimum_stock' => 10, 'maximum_stock' => 100, 'description' => 'Kabel jaringan siap pakai.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('supply_items')->updateOrInsert(
            ['item_code' => 'SUP-IT-0002'],
            ['name' => 'Toner Printer LaserJet', 'supply_category_id' => $tonerCategoryId, 'unit_id' => $boxId, 'brand' => 'HP', 'minimum_stock' => 2, 'maximum_stock' => 10, 'description' => 'Toner printer kantor.', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );

        foreach ([['code' => 'SUP-IT-0001', 'quantity' => 45], ['code' => 'SUP-IT-0002', 'quantity' => 4]] as $stock) {
            $itemId = DB::table('supply_items')->where('item_code', $stock['code'])->value('id');
            DB::table('supply_stocks')->updateOrInsert(
                ['supply_item_id' => $itemId, 'location_id' => $locationId],
                ['quantity' => $stock['quantity'], 'created_at' => now(), 'updated_at' => now()]
            );
        }

        $laptopId = DB::table('assets')->where('asset_code', 'AST-2026-0001')->value('id');
        DB::table('asset_movements')->updateOrInsert(
            ['asset_id' => $laptopId, 'movement_type' => 'assign', 'reference_number' => 'ASN-2026-0001'],
            ['from_location_id' => $locationId, 'to_location_id' => $locationId, 'from_employee_id' => null, 'to_employee_id' => $employeeId, 'movement_date' => '2026-01-16 09:00:00', 'notes' => 'Penyerahan laptop kepada administrator IT.', 'performed_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]
        );

        $routerId = DB::table('assets')->where('asset_code', 'AST-2026-0002')->value('id');
        DB::table('repairs')->updateOrInsert(
            ['repair_number' => 'REP-2026-0001'],
            ['asset_id' => $routerId, 'problem_description' => 'Contoh data perbaikan untuk pengujian modul.', 'repair_type' => 'internal', 'technician' => 'Administrator IT', 'status' => 'completed', 'reported_at' => '2026-03-01', 'started_at' => '2026-03-01', 'completed_at' => '2026-03-02', 'cost' => 0, 'resolution' => 'Konfigurasi ulang perangkat.', 'notes' => null, 'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]
        );
    }
}
