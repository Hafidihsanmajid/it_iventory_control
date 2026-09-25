<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Format asset_categories to kset-001, kset-002, etc.
        $assetCategories = DB::table('asset_categories')->orderBy('id')->get(['id']);
        foreach ($assetCategories as $cat) {
            DB::table('asset_categories')->where('id', $cat->id)->update([
                'code' => 'tmp-kset-' . $cat->id,
                'updated_at' => now(),
            ]);
        }
        foreach ($assetCategories as $index => $cat) {
            DB::table('asset_categories')->where('id', $cat->id)->update([
                'code' => 'kset-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'updated_at' => now(),
            ]);
        }

        // Format supply_categories to kasu-001, kasu-002, etc.
        $supplyCategories = DB::table('supply_categories')->orderBy('id')->get(['id']);
        foreach ($supplyCategories as $cat) {
            DB::table('supply_categories')->where('id', $cat->id)->update([
                'code' => 'tmp-kasu-' . $cat->id,
                'updated_at' => now(),
            ]);
        }
        foreach ($supplyCategories as $index => $cat) {
            DB::table('supply_categories')->where('id', $cat->id)->update([
                'code' => 'kasu-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Codes remain in new format.
    }
};

