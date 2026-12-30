<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->onDelete('cascade');
                $table->string('variant_name');
                $table->string('variant_value');
                $table->decimal('price_adjustment', 10, 2)->default(0);
                $table->integer('stock')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('product_variants', 'hex')) {
                $table->string('hex', 9)->nullable()->after('variant_value');          // swatch colour, e.g. #800000
            }
            if (! Schema::hasColumn('product_variants', 'image')) {
                $table->string('image')->nullable()->after('hex');                    // photo of this colour
            }
            if (! Schema::hasColumn('product_variants', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('stock');       // false = sold out
            }
            if (! Schema::hasColumn('product_variants', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('is_available');
            }
        });

        if (! Schema::hasColumn('order_items', 'variant_label')) {
            Schema::table('order_items', function (Blueprint $table) {
                // Snapshot of the chosen option ("Color: Maroon") so the order keeps
                // it even if the colour is later renamed or deleted.
                $table->string('variant_label')->nullable()->after('variant_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            foreach (['hex', 'image', 'is_available', 'sort_order'] as $col) {
                if (Schema::hasColumn('product_variants', $col)) $table->dropColumn($col);
            }
        });
        if (Schema::hasColumn('order_items', 'variant_label')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('variant_label'));
        }
    }
};
