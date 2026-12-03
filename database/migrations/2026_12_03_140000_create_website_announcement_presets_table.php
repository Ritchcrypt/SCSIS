<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('website_announcement_presets')) {
            Schema::create('website_announcement_presets', function (Blueprint $table) {
                $table->id();
                $table->string('preset_key', 64)->unique();
                $table->string('title', 255);
                $table->text('content');
                $table->string('category', 32)->default('general');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Archive announcement presets before removing this table.');
    }
};
