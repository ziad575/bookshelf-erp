<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_fils');
            $table->unsignedBigInteger('line_total_fils');
            $table->timestamps();

            $table->index(['sale_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};