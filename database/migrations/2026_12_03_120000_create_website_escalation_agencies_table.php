<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_escalation_agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        foreach (['PNP', 'BFP', 'MDRRMO', 'DSWD', 'DOH', 'Red Cross', 'Municipal Government'] as $name) {
            DB::table('website_escalation_agencies')->insert(['name'=>$name,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        }
    }
    public function down(): void
    {
        throw new RuntimeException('Agency directory rollback requires explicit archival; no automatic data deletion.');
    }
};
