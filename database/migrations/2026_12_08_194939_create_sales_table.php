<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_number', 40)->unique();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('sold_at');
            $table->string('status', 20)->default('completed');
            $table->string('payment_method', 30)->default('cash');
            $table->unsignedBigInteger('subtotal_fils');
            $table->unsignedBigInteger('discount_fils')->default(0);
            $table->unsignedBigInteger('total_fils');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'sold_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};