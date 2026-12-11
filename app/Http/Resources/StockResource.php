<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'article_id' => $this->article_id,
            'quantity' => $this->quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_low_stock' => $this->quantity < $this->low_stock_threshold,
            'store' => new StoreResource($this->whenLoaded('store')),
            'article' => new ArticleResource($this->whenLoaded('article')),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
