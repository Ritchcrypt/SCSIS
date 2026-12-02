<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_audio_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->uuid('event')->unique();
            $table->string('tier', 12);
            $table->string('channel', 12);
            $table->unsignedBigInteger('issued_at_ms');
            $table->index(['user_id', 'issued_at_ms']);
            $table->index('issued_at_ms');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('website_audio_deliveries');
    }
};
