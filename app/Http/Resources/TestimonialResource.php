<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TestimonialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'reviewer_name'        => $this->reviewer_name,
            'rating'               => $this->rating,
            'content'              => $this->content,
            'status'               => $this->status,
            'is_featured'          => $this->is_featured,
            'is_verified_purchase' => $this->is_verified_purchase,
            'product'              => new ProductResource($this->whenLoaded('product')),
            'customer'             => new CustomerResource($this->whenLoaded('customer')),
            'created_at'           => $this->created_at?->toISOString(),
            'updated_at'           => $this->updated_at?->toISOString(),
        ];
    }
}
