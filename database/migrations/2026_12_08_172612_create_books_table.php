<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('title');
            $table->string('language', 10)->nullable();
            $table->string('cover_path')->nullable();

            $table->foreignId('genre_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('publisher_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->unsignedInteger('cost_price_fils')->default(0);
            $table->unsignedInteger('selling_price_fils')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};