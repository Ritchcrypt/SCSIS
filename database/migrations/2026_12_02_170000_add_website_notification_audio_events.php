<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->unsignedBigInteger('web_audio_actor_id')->nullable();
            $table->uuid('web_audio_event')->nullable();
            $table->timestamp('web_audio_event_at', 6)->nullable();
            $table->index(['user_id', 'web_audio_event_at'], 'notifications_web_audio_lookup');
        });
    }
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_web_audio_lookup');
            $table->dropColumn(['web_audio_actor_id', 'web_audio_event', 'web_audio_event_at']);
        });
    }
};
