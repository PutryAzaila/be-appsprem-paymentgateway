<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PremiumAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'product_id' => $this->product_id,
            'order_id'   => $this->order_id,
            'username'   => $this->username,
            'password'   => $this->password,
            'notes'      => $this->notes,
            'status'     => $this->status,
            'product'    => new ProductResource($this->whenLoaded('product')),
            'order'      => new OrderResource($this->whenLoaded('order')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
