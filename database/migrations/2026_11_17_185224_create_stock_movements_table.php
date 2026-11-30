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

            $table->foreignId('product_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('type', 30);

            // Always store movement quantity as a positive value.
            $table->decimal('quantity', 12, 3);

            $table->text('notes')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Prevent duplicate sale or restoration for
            // the same product in the same order.
            $table->unique(
                ['order_id', 'product_id', 'type'],
                'stock_movement_order_product_type_unique'
            );

            $table->index(['product_id', 'created_at']);
            $table->timestamps();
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