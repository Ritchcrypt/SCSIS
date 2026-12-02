<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('staff_chat_history_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('peer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('hidden_through_id')->default(0);
            $table->primary(['user_id','peer_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('staff_chat_history_preferences'); }
};
