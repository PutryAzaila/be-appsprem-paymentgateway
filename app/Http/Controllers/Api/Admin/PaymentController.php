<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Http\Traits\ApiResponse;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(['order.customer', 'order.product']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($method = $request->input('method')) {
            $query->where('method', $method);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('midtrans_order_id', 'like', "%{$search}%")
                  ->orWhereHas('order', fn ($o) => $o->where('order_code', 'like', "%{$search}%"))
                  ->orWhereHas('order.customer', fn ($c) => $c->where('email', 'like', "%{$search}%"));
            });
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $sortField = in_array($request->input('sort_by'), ['amount', 'status', 'paid_at', 'created_at'])
            ? $request->input('sort_by')
            : 'created_at';
        $sortDir = $request->input('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $payments = $query->orderBy($sortField, $sortDir)->paginate($request->input('per_page', 15));

        return $this->paginatedSuccess(
            $payments,
            PaymentResource::collection($payments),
            'Payments retrieved'
        );
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['order.customer', 'order.product']);

        return $this->success(new PaymentResource($payment), 'Payment retrieved');
    }
}
