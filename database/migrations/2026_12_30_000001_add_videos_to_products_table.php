<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'videos')) {
            Schema::table('products', function (Blueprint $table) {
                // Storage paths of product videos (JSON array), shown in the storefront gallery.
                $table->json('videos')->nullable()->after('gallery');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'videos')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('videos');
            });
        }
    }
};
