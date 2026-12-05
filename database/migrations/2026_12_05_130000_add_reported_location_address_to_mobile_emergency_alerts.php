<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('mobile_emergency_alerts', 'reported_location_address')) {
            Schema::table('mobile_emergency_alerts', function (Blueprint $table) {
                $table->string('reported_location_address', 300)->nullable();
            });
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Archive reporter-provided emergency addresses before removing this column.');
    }
};
