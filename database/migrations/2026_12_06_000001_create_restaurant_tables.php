<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('menu_items', function (Blueprint $table) { $table->id(); $table->string('name'); $table->string('category'); $table->text('description')->nullable(); $table->integer('price'); $table->boolean('available')->default(true); $table->timestamps(); });
        Schema::create('orders', function (Blueprint $table) { $table->id(); $table->string('table_number'); $table->json('items'); $table->integer('total'); $table->string('status')->default('new'); $table->boolean('paid')->default(false); $table->timestamps(); });
    }
    public function down(): void { Schema::dropIfExists('orders'); Schema::dropIfExists('menu_items'); }
};

