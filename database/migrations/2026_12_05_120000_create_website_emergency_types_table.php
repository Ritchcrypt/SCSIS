<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('website_emergency_types')) {
            Schema::create('website_emergency_types', function (Blueprint $table) {
                $table->id();
                $table->string('type_key', 64)->unique();
                $table->string('label', 100);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Archive emergency types before removing this table.');
    }
};
