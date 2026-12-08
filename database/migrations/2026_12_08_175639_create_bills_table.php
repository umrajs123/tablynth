<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('table_number', 20);
            $table->json('items');
            $table->json('order_ids');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('tax');
            $table->unsignedInteger('service_charge');
            $table->unsignedInteger('total');
            $table->unsignedInteger('cash_received');
            $table->unsignedInteger('change_due');
            $table->foreignId('closed_by')->constrained('users');
            $table->timestamps();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('bill_id')->nullable()->constrained('bills');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bill_id');
        });
        Schema::dropIfExists('bills');
    }
};
