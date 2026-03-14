<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Exception;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    private string $serverKey;
    private string $clientKey;
    private bool $isProduction;
    private string $snapUrl;
    private string $apiUrl;

    public function __construct()
    {
        $this->serverKey    = config('midtrans.server_key');
        $this->clientKey    = config('midtrans.client_key');
        $this->isProduction = config('midtrans.is_production', false);
        $this->snapUrl      = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        $this->apiUrl       = $this->isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public function createSnapToken(Order $order): array
    {
        $midtransOrderId = $order->order_code . '-' . time();

        $payload = [
            'transaction_details' => [
                'order_id'     => $midtransOrderId,
                'gross_amount' => (int) $order->total_price,
            ],
            'customer_details' => [
                'first_name' => $order->customer->name,
                'email'      => $order->customer->email,
                'phone'      => $order->customer->phone ?? '',
            ],
            'item_details' => [
                [
                    'id'       => (string) $order->product->id,
                    'price'    => (int) $order->unit_price,
                    'quantity' => $order->quantity,
                    'name'     => $order->product->name,
                ],
            ],
        ];

        $response = $this->sendRequest('POST', $this->snapUrl, $payload);

        // Update order status to pending
        $order->update(['status' => 'pending']);

        // Create payment record
        $payment = Payment::create([
            'order_id'          => $order->id,
            'midtrans_order_id' => $midtransOrderId,
            'snap_token'        => $response['token'],
            'payment_url'       => $response['redirect_url'],
            'status'            => 'pending',
            'amount'            => $order->total_price,
        ]);

        return [
            'snap_token'  => $payment->snap_token,
            'payment_url' => $payment->payment_url,
            'payment_id'  => $payment->id,
        ];
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        $orderId       = $payload['order_id'];
        $statusCode    = $payload['status_code'];
        $grossAmount   = $payload['gross_amount'];
        $signatureKey  = $payload['signature_key'];

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    public function getTransactionStatus(string $midtransOrderId): array
    {
        $url = $this->apiUrl . '/v2/' . $midtransOrderId . '/status';

        return $this->sendRequest('GET', $url);
    }

    private function sendRequest(string $method, string $url, array $payload = []): array
    {
        $ch = curl_init();

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $responseBody = curl_exec($ch);
        $httpCode     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError    = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            Log::error('Midtrans cURL error', ['error' => $curlError]);
            throw new Exception('Payment gateway connection error.');
        }

        $data = json_decode($responseBody, true);

        if ($httpCode >= 400) {
            Log::error('Midtrans API error', ['status' => $httpCode, 'body' => $data]);
            throw new Exception($data['error_messages'][0] ?? 'Payment gateway error.');
        }

        return $data;
    }
}
