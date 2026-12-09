<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_returns', function (Blueprint $table) {
            $table->id();
            $table->string('return_number', 40)->unique();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('returned_at');
            $table->unsignedBigInteger('refund_total_fils');
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_returns');
    }
};