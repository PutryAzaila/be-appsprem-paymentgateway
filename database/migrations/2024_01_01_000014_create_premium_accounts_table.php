<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('username');
            $table->string('password');
            $table->text('notes')->nullable(); // extra info: server, pin, etc.
            $table->string('status')->default('available');
            // available | reserved | sold
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_accounts');
    }
};
