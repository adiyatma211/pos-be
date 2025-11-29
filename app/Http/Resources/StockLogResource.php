<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'productId' => $this->product_id,
            'productName' => $this->product?->name,
            'transactionCode' => $this->transaction?->code,
            'type' => $this->type,
            'amount' => $this->amount,
            'note' => $this->note,
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
