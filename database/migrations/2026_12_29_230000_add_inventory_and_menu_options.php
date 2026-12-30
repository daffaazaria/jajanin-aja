<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('menu_items', 'stock')) {
            Schema::table('menu_items', function (Blueprint $table) {
                $table->unsignedInteger('stock')->nullable()->after('is_available');
            });
        }

        if (! Schema::hasTable('menu_item_options')) {
            Schema::create('menu_item_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
                $table->string('type');
                $table->string('group_name')->nullable();
                $table->string('name');
                $table->decimal('price_adjustment', 10, 2)->default(0);
                $table->boolean('is_available')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['menu_item_id', 'type', 'is_available']);
            });
        }

        if (! Schema::hasColumn('cart_items', 'option_signature')) {
            $driver = DB::getDriverName();
            $foreignKeys = $driver === 'mysql'
                ? collect(DB::select(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cart_items' AND CONSTRAINT_NAME IN ('cart_items_menu_item_id_foreign', 'cart_items_cart_id_foreign')",
                ))->pluck('CONSTRAINT_NAME')->all()
                : [];

            Schema::table('cart_items', function (Blueprint $table) use ($driver, $foreignKeys): void {
                if ($driver === 'mysql') {
                    if (in_array('cart_items_menu_item_id_foreign', $foreignKeys, true)) {
                        $table->dropForeign(['menu_item_id']);
                    }
                    if (in_array('cart_items_cart_id_foreign', $foreignKeys, true)) {
                        $table->dropForeign(['cart_id']);
                    }
                }
                $table->dropUnique(['cart_id', 'menu_item_id']);
                $table->json('options')->nullable()->after('quantity');
                $table->string('option_signature', 64)->default('')->after('options');
                $table->unique(['cart_id', 'menu_item_id', 'option_signature'], 'cart_item_menu_option_unique');
                if ($driver === 'mysql') {
                    $table->foreign('menu_item_id')->references('id')->on('menu_items')->cascadeOnDelete();
                    $table->foreign('cart_id')->references('id')->on('carts')->cascadeOnDelete();
                }
            });
        }

        if (! Schema::hasColumn('order_items', 'options')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->json('options')->nullable()->after('quantity');
            });
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('options');
        });
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_item_menu_option_unique');
            $table->dropForeign(['menu_item_id']);
            $table->dropForeign(['cart_id']);
            $table->dropColumn(['options', 'option_signature']);
            $table->unique(['cart_id', 'menu_item_id']);
            $table->foreign('menu_item_id')->references('id')->on('menu_items')->cascadeOnDelete();
            $table->foreign('cart_id')->references('id')->on('carts')->cascadeOnDelete();
        });
        Schema::dropIfExists('menu_item_options');
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
