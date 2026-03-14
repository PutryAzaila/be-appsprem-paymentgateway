<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmailLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'order_id'      => $this->order_id,
            'to_email'      => $this->to_email,
            'subject'       => $this->subject,
            'type'          => $this->type,
            'status'        => $this->status,
            'sent_at'       => $this->sent_at?->toISOString(),
            'error_message' => $this->error_message,
            'order'         => new OrderResource($this->whenLoaded('order')),
            'created_at'    => $this->created_at?->toISOString(),
        ];
    }
}
