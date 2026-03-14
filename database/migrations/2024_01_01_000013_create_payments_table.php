<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('midtrans_order_id')->unique(); // order_code + timestamp
            $table->string('snap_token')->nullable();
            $table->text('payment_url')->nullable();
            $table->string('method')->nullable(); // gopay, bank_transfer, qris, etc.
            $table->string('status')->default('pending');
            // pending | paid | failed | expired | cancelled | refunded
            $table->decimal('amount', 12, 2);
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
