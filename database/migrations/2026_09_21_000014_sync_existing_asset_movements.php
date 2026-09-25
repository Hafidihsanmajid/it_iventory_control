<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existingMovementAssetIds = DB::table('asset_movements')->pluck('asset_id')->toArray();

        $assetsWithoutMovements = DB::table('assets')
            ->whereNotNull('employee_id')
            ->whereNull('deleted_at')
            ->whereNotIn('id', $existingMovementAssetIds)
            ->get();

        foreach ($assetsWithoutMovements as $asset) {
            DB::table('asset_movements')->insert([
                'asset_id' => $asset->id,
                'movement_type' => 'assign',
                'from_location_id' => null,
                'to_location_id' => $asset->location_id,
                'from_employee_id' => null,
                'to_employee_id' => $asset->employee_id,
                'movement_date' => $asset->distribution_date ?? $asset->created_at ?? now(),
                'notes' => 'Distribusi awal perangkat',
                'performed_by' => $asset->created_by ?? 1,
                'created_at' => $asset->created_at ?? now(),
                'updated_at' => $asset->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        // No down action needed
    }
};

