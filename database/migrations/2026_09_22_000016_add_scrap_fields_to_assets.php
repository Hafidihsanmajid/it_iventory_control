<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->boolean('is_scrap')->default(false)->after('status');
            $table->string('scrap_status', 30)->nullable()->after('is_scrap');
            $table->date('scrap_date')->nullable()->after('scrap_status');
            $table->decimal('scrap_price', 15, 2)->nullable()->after('scrap_date');
            $table->string('scrap_buyer', 255)->nullable()->after('scrap_price');
            $table->text('scrap_notes')->nullable()->after('scrap_buyer');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'is_scrap',
                'scrap_status',
                'scrap_date',
                'scrap_price',
                'scrap_buyer',
                'scrap_notes',
            ]);
        });
    }
};

