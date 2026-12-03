<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('website_escalation_agencies')) {
            throw new RuntimeException('Apply the website agency directory migration first.');
        }
        if (! Schema::hasColumn('website_escalation_agencies', 'reason_title')) {
            Schema::table('website_escalation_agencies', fn (Blueprint $table) => $table->string('reason_title', 100)->nullable());
        }
        if (! Schema::hasColumn('website_escalation_agencies', 'reason_description')) {
            Schema::table('website_escalation_agencies', fn (Blueprint $table) => $table->text('reason_description')->nullable());
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Agency preset rollback requires explicit archival; no automatic data deletion.');
    }
};
