<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'order_code'  => $this->order_code,
            'status'      => $this->status,
            'quantity'    => $this->quantity,
            'unit_price'  => (float) $this->unit_price,
            'total_price' => (float) $this->total_price,
            'notes'       => $this->notes,
            'customer'    => new CustomerResource($this->whenLoaded('customer')),
            'product'     => new ProductResource($this->whenLoaded('product')),
            'payment'     => new PaymentResource($this->whenLoaded('payment')),
            'created_at'  => $this->created_at?->toISOString(),
            'updated_at'  => $this->updated_at?->toISOString(),
        ];
    }
}
