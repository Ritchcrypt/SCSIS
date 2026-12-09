<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('website_announcement_presets')) throw new RuntimeException('Announcement preset table must exist first.');
        if (!Schema::hasColumn('website_announcement_presets', 'quick_enabled')) {
            Schema::table('website_announcement_presets', fn (Blueprint $table) => $table->boolean('quick_enabled')->default(false));
        }
        if (!Schema::hasColumn('website_announcement_presets', 'quick_icon')) {
            Schema::table('website_announcement_presets', fn (Blueprint $table) => $table->string('quick_icon', 24)->default('warning'));
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Preserve quick announcement configuration; archive before removing metadata.');
    }
};
