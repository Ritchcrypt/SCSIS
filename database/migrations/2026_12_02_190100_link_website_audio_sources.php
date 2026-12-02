<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('website_audio_deliveries', function (Blueprint $table) {
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->index(['user_id','channel','subject_id'], 'website_audio_subject_idx');
        });
    }
    public function down(): void {
        Schema::table('website_audio_deliveries', function (Blueprint $table) {
            $table->dropIndex('website_audio_subject_idx');
            $table->dropColumn('subject_id');
        });
    }
};
