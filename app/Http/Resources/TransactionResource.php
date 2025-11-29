<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->code,
            'code' => $this->code,
            'referenceId' => $this->id,
            'subtotal' => $this->subtotal,
            'total' => $this->total,
            'paid' => $this->paid,
            'change' => $this->change,
            'itemCount' => $this->items_count ?? $this->items?->count(),
            'createdAt' => $this->created_at?->toISOString(),
            'items' => TransactionItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
