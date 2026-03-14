<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $summary = [
            'products'   => [
                'total'  => Product::count(),
                'active' => Product::where('is_active', true)->count(),
            ],
            'orders'     => [
                'total'     => Order::count(),
                'created'   => Order::where('status', 'created')->count(),
                'pending'   => Order::where('status', 'pending')->count(),
                'paid'      => Order::where('status', 'paid')->count(),
                'fulfilled' => Order::where('status', 'fulfilled')->count(),
                'failed'    => Order::where('status', 'failed')->count(),
                'expired'   => Order::where('status', 'expired')->count(),
                'cancelled' => Order::where('status', 'cancelled')->count(),
            ],
            'payments'   => [
                'total'    => Payment::count(),
                'paid'     => Payment::where('status', 'paid')->count(),
                'pending'  => Payment::where('status', 'pending')->count(),
                'revenue'  => (float) Payment::where('status', 'paid')->sum('amount'),
            ],
            'testimonials' => [
                'total'    => Testimonial::count(),
                'pending'  => Testimonial::where('status', 'pending')->count(),
                'approved' => Testimonial::where('status', 'approved')->count(),
            ],
            'recent_orders' => Order::with(['customer', 'product'])
                ->latest()
                ->take(5)
                ->get()
                ->map(fn ($o) => [
                    'order_code'  => $o->order_code,
                    'status'      => $o->status,
                    'customer'    => $o->customer->name,
                    'product'     => $o->product->name,
                    'total_price' => (float) $o->total_price,
                    'created_at'  => $o->created_at->toISOString(),
                ]),
        ];

        return $this->success($summary, 'Dashboard data retrieved');
    }
}
