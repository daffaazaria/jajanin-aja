<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_messages', function (Blueprint $table) {
            $table->foreignId('reply_to_message_id')->nullable()->after('sender_id')->constrained('order_messages')->nullOnDelete();
            $table->string('attachment_path')->nullable()->after('body');
            $table->string('attachment_name')->nullable()->after('attachment_path');
            $table->string('attachment_mime')->nullable()->after('attachment_name');
            $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime');
            $table->timestamp('edited_at')->nullable()->after('attachment_size');
            $table->timestamp('deleted_at')->nullable()->after('edited_at');
        });
        Schema::table('order_messages', function (Blueprint $table) {
            $table->text('body')->nullable()->change();
        });
        Schema::create('order_chat_typings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('updated_at');

            $table->unique(['order_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_chat_typings');
        Schema::table('order_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_message_id');
            $table->dropColumn([
                'attachment_path',
                'attachment_name',
                'attachment_mime',
                'attachment_size',
                'edited_at',
                'deleted_at',
            ]);
        });
        Schema::table('order_messages', function (Blueprint $table) {
            $table->text('body')->nullable(false)->change();
        });
    }
};
