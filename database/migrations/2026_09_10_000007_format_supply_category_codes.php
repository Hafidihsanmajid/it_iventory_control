<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = DB::table('supply_categories')->orderBy('id')->get(['id']);

        foreach ($categories as $index => $category) {
            DB::table('supply_categories')->where('id', $category->id)->update([
                'code' => 'TMP-' . $category->id,
                'updated_at' => now(),
            ]);
        }

        foreach ($categories as $index => $category) {
            DB::table('supply_categories')->where('id', $category->id)->update([
                'code' => str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Supply category codes are intentionally kept in their new numeric format.
    }
};
