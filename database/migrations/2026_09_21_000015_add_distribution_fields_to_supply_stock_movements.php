<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supply_stock_movements', function (Blueprint $table) {
            $table->string('unit', 30)->nullable()->after('quantity');
            $table->string('recipient')->nullable()->after('unit');
            $table->foreignId('department_id')->nullable()->after('recipient')->constrained('departments')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->after('department_id')->constrained('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('supply_stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn(['recipient', 'unit']);
        });
    }
};

