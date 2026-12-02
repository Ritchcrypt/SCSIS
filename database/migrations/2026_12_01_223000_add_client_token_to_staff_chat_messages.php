<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('staff_chat_messages', function (Blueprint $table): void {
            $table->uuid('client_token')->nullable();
            $table->unique(['sender_id', 'client_token'], 'staff_chat_sender_token_unique');
        });
    }

    public function down(): void
    {
        // Manual rollback would discard retry identifiers; never invoked by installer.
        Schema::table('staff_chat_messages', function (Blueprint $table): void {
            $table->dropUnique('staff_chat_sender_token_unique');
            $table->dropColumn('client_token');
        });
    }
};
