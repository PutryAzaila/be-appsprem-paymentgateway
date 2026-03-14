<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function createOrder(array $data): Order
    {
        $product = Product::findOrFail($data['product_id']);

        if (! $product->is_active) {
            throw ValidationException::withMessages(['product_id' => 'Product is not available.']);
        }

        $quantity = $data['quantity'] ?? 1;
        $availableStock = $product->premiumAccounts()->where('status', 'available')->count();

        if ($availableStock < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Not enough stock available.']);
        }

        // Find or create customer by email
        $customer = Customer::firstOrCreate(
            ['email' => $data['email']],
            [
                'name'  => $data['name'],
                'phone' => $data['phone'] ?? null,
            ]
        );

        // Update name/phone if customer already exists and info differs
        $customer->update([
            'name'  => $data['name'],
            'phone' => $data['phone'] ?? $customer->phone,
        ]);

        $unitPrice  = $product->price;
        $totalPrice = $unitPrice * $quantity;

        $order = Order::create([
            'order_code'  => $this->generateOrderCode(),
            'customer_id' => $customer->id,
            'product_id'  => $product->id,
            'quantity'    => $quantity,
            'unit_price'  => $unitPrice,
            'total_price' => $totalPrice,
            'status'      => 'created',
            'notes'       => $data['notes'] ?? null,
        ]);

        return $order->load(['customer', 'product']);
    }

    private function generateOrderCode(): string
    {
        do {
            $code = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
