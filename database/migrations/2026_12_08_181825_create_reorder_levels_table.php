<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reorder_levels', function (Blueprint $table) {
            $table->id();

            $table->foreignId('branch_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('book_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedInteger('minimum_quantity');
            $table->timestamps();

            $table->unique(['branch_id', 'book_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reorder_levels');
    }
};