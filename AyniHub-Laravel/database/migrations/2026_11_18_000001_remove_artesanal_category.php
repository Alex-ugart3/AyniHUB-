<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->where('category', 'artesanal')->delete();

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE products MODIFY category ENUM('agricola') NOT NULL DEFAULT 'agricola'");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE products MODIFY category ENUM('agricola','artesanal') NOT NULL");
        }
    }
};
