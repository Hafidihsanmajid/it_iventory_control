<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['laptop'])->update(['code' => '01', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['monitor'])->update(['code' => '02', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['printer'])->update(['code' => '03', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['perangkat jaringan'])->update(['code' => '04', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['laptop'])->update(['code' => 'LAPTOP', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['monitor'])->update(['code' => 'MONITOR', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['printer'])->update(['code' => 'Printer', 'updated_at' => now()]);
        DB::table('asset_categories')->whereRaw('LOWER(name) = ?', ['perangkat jaringan'])->update(['code' => 'NETWORK', 'updated_at' => now()]);
    }
};
