<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('midtrans_order_id', 64)->nullable()->unique();
            $table->text('midtrans_redirect_url')->nullable();
            $table->string('midtrans_transaction_id', 64)->nullable();
            $table->string('payment_type', 32)->nullable();
            $table->string('fraud_status', 32)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'midtrans_order_id',
                'midtrans_redirect_url',
                'midtrans_transaction_id',
                'payment_type',
                'fraud_status',
            ]);
        });
    }
};
