<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OrderService $orderService) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->validated());

        return $this->created(
            new OrderResource($order),
            'Order created successfully'
        );
    }

    public function status(string $orderCode): JsonResponse
    {
        $order = Order::where('order_code', $orderCode)
            ->with(['customer', 'product', 'payment'])
            ->firstOrFail();

        return $this->success(
            [
                'order_code'  => $order->order_code,
                'status'      => $order->status,
                'product'     => [
                    'name'  => $order->product->name,
                    'price' => (float) $order->product->price,
                ],
                'customer'    => [
                    'name'  => $order->customer->name,
                    'email' => $order->customer->email,
                ],
                'total_price' => (float) $order->total_price,
                'payment'     => $order->payment ? [
                    'status'      => $order->payment->status,
                    'method'      => $order->payment->method,
                    'paid_at'     => $order->payment->paid_at?->toISOString(),
                ] : null,
                'created_at'  => $order->created_at->toISOString(),
            ],
            'Order status retrieved'
        );
    }
}
