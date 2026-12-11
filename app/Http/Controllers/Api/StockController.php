<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListStocksRequest;
use App\Http\Resources\StockResource;
use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    public function index(ListStocksRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $stocks = $this->filteredQuery($filters)
            ->orderBy('store_id')
            ->orderBy('article_id')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    public function lowStock(ListStocksRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $stocks = $this->filteredQuery($filters)
            ->whereColumn('quantity', '<', 'low_stock_threshold')
            ->orderBy('quantity')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    public function byStore(ListStocksRequest $request, Store $store): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $filters['store_id'] = $store->id;

        $stocks = $this->filteredQuery($filters)
            ->orderBy('article_id')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    public function byArticle(ListStocksRequest $request, Article $article): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $filters['article_id'] = $article->id;

        $stocks = $this->filteredQuery($filters)
            ->orderBy('store_id')
            ->paginate($filters['per_page'] ?? 15);

        return StockResource::collection($stocks);
    }

    public function showForStoreAndArticle(Store $store, Article $article): StockResource
    {
        $stock = Stock::query()
            ->with(['store', 'article'])
            ->where('store_id', $store->id)
            ->where('article_id', $article->id)
            ->firstOrFail();

        return new StockResource($stock);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return Stock::query()
            ->with(['store', 'article'])
            ->when($filters['store_id'] ?? null, fn (Builder $query, int $storeId) => $query->where('store_id', $storeId))
            ->when($filters['article_id'] ?? null, fn (Builder $query, int $articleId) => $query->where('article_id', $articleId))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->whereHas('article', function (Builder $articleQuery) use ($search) {
                    $articleQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            });
    }
}
