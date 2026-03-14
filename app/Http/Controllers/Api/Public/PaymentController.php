<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PremiumAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MidtransService $midtransService,
        private readonly PremiumAccountService $premiumAccountService
    ) {}

    /**
     * Create a Midtrans Snap payment for an order.
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'order_code' => ['required', 'string', 'exists:orders,order_code'],
        ]);

        $order = Order::where('order_code', $request->order_code)
            ->with(['customer', 'product'])
            ->firstOrFail();

        // Prevent creating duplicate payments for already paid orders
        if (in_array($order->status, ['paid', 'fulfilled'])) {
            return $this->error('This order has already been paid.', 422);
        }

        // If a pending payment already exists, return the existing snap token
        $existingPayment = $order->payment;
        if ($existingPayment && $existingPayment->status === 'pending' && $existingPayment->snap_token) {
            return $this->success([
                'snap_token'  => $existingPayment->snap_token,
                'payment_url' => $existingPayment->payment_url,
                'order_code'  => $order->order_code,
            ], 'Use existing payment token');
        }

        $result = $this->midtransService->createSnapToken($order);

        return $this->success([
            'snap_token'  => $result['snap_token'],
            'payment_url' => $result['payment_url'],
            'order_code'  => $order->order_code,
        ], 'Payment token created');
    }

    /**
     * Handle Midtrans payment notification webhook.
     * This endpoint must NOT be protected by auth middleware.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('Midtrans webhook received', ['payload' => $payload]);

        // Verify signature
        if (! $this->midtransService->verifyWebhookSignature($payload)) {
            Log::warning('Midtrans webhook invalid signature', ['payload' => $payload]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $midtransOrderId    = $payload['order_id'];
        $transactionStatus  = $payload['transaction_status'];
        $fraudStatus        = $payload['fraud_status'] ?? null;
        $paymentType        = $payload['payment_type'] ?? null;

        $payment = Payment::where('midtrans_order_id', $midtransOrderId)->first();

        if (! $payment) {
            Log::warning('Midtrans webhook: payment not found', ['midtrans_order_id' => $midtransOrderId]);

            return response()->json(['message' => 'Payment not found'], 404);
        }

        $order = $payment->order;

        // Determine new status based on Midtrans transaction_status
        $newPaymentStatus = $this->resolvePaymentStatus($transactionStatus, $fraudStatus);
        $newOrderStatus   = $this->resolveOrderStatus($transactionStatus, $fraudStatus);

        $payment->update([
            'status'       => $newPaymentStatus,
            'method'       => $paymentType,
            'paid_at'      => $newPaymentStatus === 'paid' ? now() : $payment->paid_at,
            'raw_response' => $payload,
        ]);

        $order->update(['status' => $newOrderStatus]);

        // Fulfill order if payment succeeded
        if ($newPaymentStatus === 'paid' && $order->status !== 'fulfilled') {
            $this->premiumAccountService->fulfillOrder($order->fresh());
        }

        return response()->json(['message' => 'OK'], 200);
    }

    private function resolvePaymentStatus(string $transactionStatus, ?string $fraudStatus): string
    {
        if ($transactionStatus === 'capture') {
            return ($fraudStatus === 'challenge') ? 'pending' : 'paid';
        }

        return match($transactionStatus) {
            'settlement'            => 'paid',
            'pending'               => 'pending',
            'deny', 'failure'       => 'failed',
            'expire'                => 'expired',
            'cancel'                => 'cancelled',
            'refund', 'partial_refund' => 'refunded',
            default                 => 'pending',
        };
    }

    private function resolveOrderStatus(string $transactionStatus, ?string $fraudStatus): string
    {
        if ($transactionStatus === 'capture') {
            return ($fraudStatus === 'challenge') ? 'pending' : 'paid';
        }

        return match($transactionStatus) {
            'settlement'      => 'paid',
            'pending'         => 'pending',
            'deny', 'failure' => 'failed',
            'expire'          => 'expired',
            'cancel'          => 'cancelled',
            default           => 'pending',
        };
    }
}
