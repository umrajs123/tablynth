<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->unsignedSmallInteger('seats')->default(4);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::table('dining_tables')->insert(['number' => '07', 'seats' => 4, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
