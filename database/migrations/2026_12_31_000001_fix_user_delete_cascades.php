<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Change hard-delete cascades to nullOnDelete so that deleting a user
 * does not destroy restaurant reviews, chat messages, and refund records
 * that belong to other parties.
 *
 * restaurant_reviews.user_id  : cascadeOnDelete → nullOnDelete
 *   Keeps the review and its rating contribution to the restaurant.
 *
 * order_messages.sender_id    : cascadeOnDelete → nullOnDelete
 *   Keeps chat history for the other chat participant.
 *
 * refund_requests.user_id     : cascadeOnDelete → nullOnDelete
 *   Preserves financial records for admin processing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('order_messages', function (Blueprint $table) {
            $table->dropForeign(['sender_id']);
            $table->foreignId('sender_id')->nullable()->change();
            $table->foreign('sender_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('order_messages', function (Blueprint $table) {
            $table->dropForeign(['sender_id']);
            $table->foreignId('sender_id')->nullable(false)->change();
            $table->foreign('sender_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
