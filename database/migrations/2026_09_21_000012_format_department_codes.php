<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $departments = DB::table('departments')->orderBy('id')->get(['id']);

        foreach ($departments as $department) {
            DB::table('departments')->where('id', $department->id)->update([
                'code' => 'tmp-dept-' . $department->id,
                'updated_at' => now(),
            ]);
        }

        foreach ($departments as $index => $department) {
            DB::table('departments')->where('id', $department->id)->update([
                'code' => 'dept-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Department codes are kept in the new dept-xxx format.
    }
};

