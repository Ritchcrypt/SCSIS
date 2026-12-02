<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('announcements', 'photo_path')) {
            Schema::table('announcements', function (Blueprint $table): void {
                $table->string('photo_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Archive announcement photos before removing their references.');
    }
};
