<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'midtrans_order_id'  => $this->midtrans_order_id,
            'snap_token'         => $this->snap_token,
            'payment_url'        => $this->payment_url,
            'method'             => $this->method,
            'status'             => $this->status,
            'amount'             => (float) $this->amount,
            'paid_at'            => $this->paid_at?->toISOString(),
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
