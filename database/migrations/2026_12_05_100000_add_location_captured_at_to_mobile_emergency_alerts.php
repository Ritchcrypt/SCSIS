<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mobile_emergency_alerts', function (Blueprint $table): void {
            $table->timestamp('location_captured_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mobile_emergency_alerts', function (Blueprint $table): void {
            $table->dropColumn('location_captured_at');
        });
    }
};
