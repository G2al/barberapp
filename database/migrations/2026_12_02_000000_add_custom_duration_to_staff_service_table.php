<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_service', function (Blueprint $table) {
            // Durata in minuti specifica per questo barbiere; null = durata standard del servizio
            $table->unsignedSmallInteger('custom_duration')->nullable()->after('service_id');
        });
    }

    public function down(): void
    {
        Schema::table('staff_service', function (Blueprint $table) {
            $table->dropColumn('custom_duration');
        });
    }
};
