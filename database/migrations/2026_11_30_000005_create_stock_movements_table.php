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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['initial', 'sale', 'restore', 'adjustment']);
            $table->integer('quantity');          // موجب أو سالب
            $table->integer('quantity_before');
            $table->integer('quantity_after');
            $table->string('note')->nullable();
            $table->timestamps();

            // يمنع تسجيل بيع أو استرجاع مكرر لنفس المنتج في نفس الطلب
            $table->unique(['order_id', 'product_id', 'type'], 'stock_movement_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};