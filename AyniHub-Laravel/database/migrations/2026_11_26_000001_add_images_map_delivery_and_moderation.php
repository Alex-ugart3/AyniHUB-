<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('location');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'position']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_method', 10)->default('recojo')->after('quantity'); // recojo | envio
            $table->string('delivery_address')->nullable()->after('delivery_method');
            $table->date('delivery_date')->nullable()->after('delivery_address');
            $table->string('payment_method', 10)->default('efectivo')->after('delivery_date'); // yape | plin | efectivo
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('location');
            $table->timestamp('verified_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'verified_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['delivery_method', 'delivery_address', 'delivery_date', 'payment_method']));
        Schema::dropIfExists('product_images');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['latitude', 'longitude']));
    }
};
