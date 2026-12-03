<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number', 40)->unique();
            $table->string('authorization_code', 60);
            $table->string('billing_name', 140);
            $table->string('billing_email', 190);
            $table->string('billing_nit', 40)->nullable();
            $table->string('billing_company', 140)->nullable();
            $table->string('payment_method', 80);
            $table->string('status', 30)->default('Pagado');
            $table->string('coupon_code', 40)->nullable();
            $table->unsignedInteger('discount_percent')->default(0);
            $table->decimal('subtotal_bob', 10, 2);
            $table->decimal('discount_bob', 10, 2)->default(0);
            $table->decimal('total_bob', 10, 2);
            $table->timestamp('purchased_at');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('product_slug', 160);
            $table->string('product_title', 255);
            $table->string('category_label', 100);
            $table->decimal('unit_price_bob', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('subtotal_bob', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
