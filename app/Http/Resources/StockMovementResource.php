<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'operation_id' => $this->operation_id,
            'store_id' => $this->store_id,
            'article_id' => $this->article_id,
            'type' => $this->type->value,
            'quantity' => $this->quantity,
            'stock_after' => $this->stock_after,
            'store' => new StoreResource($this->whenLoaded('store')),
            'article' => new ArticleResource($this->whenLoaded('article')),
            'operation' => new StockOperationResource($this->whenLoaded('operation')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
