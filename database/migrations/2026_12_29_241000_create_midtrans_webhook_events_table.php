<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('midtrans_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 64)->unique();
            $table->string('order_id', 64);
            $table->string('transaction_status', 32);
            $table->timestamp('processed_at');
            $table->timestamps();

            $table->index(['order_id', 'transaction_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('midtrans_webhook_events');
    }
};
