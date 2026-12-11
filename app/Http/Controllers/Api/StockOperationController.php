<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListMovementsRequest;
use App\Http\Requests\ListOperationsRequest;
use App\Http\Requests\SaleStockRequest;
use App\Http\Requests\SupplyStockRequest;
use App\Http\Requests\TransferStockRequest;
use App\Http\Resources\StockMovementResource;
use App\Http\Resources\StockOperationResource;
use App\Models\Article;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class StockOperationController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    public function index(ListOperationsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $operations = StockOperation::query()
            ->with(['seller', 'movements.store', 'movements.article'])
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['seller_id'] ?? null, fn (Builder $query, int $sellerId) => $query->where('seller_id', $sellerId))
            ->when($filters['store_id'] ?? null, function (Builder $query, int $storeId) {
                $query->whereHas('movements', fn (Builder $m) => $m->where('store_id', $storeId));
            })
            ->when($filters['article_id'] ?? null, function (Builder $query, int $articleId) {
                $query->whereHas('movements', fn (Builder $m) => $m->where('article_id', $articleId));
            })
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->paginate($filters['per_page'] ?? 15);

        return StockOperationResource::collection($operations);
    }

    public function show(StockOperation $stockOperation): StockOperationResource
    {
        return new StockOperationResource(
            $stockOperation->load(['seller', 'movements.store', 'movements.article'])
        );
    }

    public function supply(SupplyStockRequest $request): JsonResponse
    {
        $data = $request->validated();

        $operation = $this->stockService->supply(
            storeId: (int) $data['store_id'],
            articleId: (int) $data['article_id'],
            quantity: (int) $data['quantity'],
            sellerId: isset($data['seller_id']) ? (int) $data['seller_id'] : null,
            reason: $data['reason'] ?? null,
            lowStockThreshold: isset($data['low_stock_threshold']) ? (int) $data['low_stock_threshold'] : null,
        );

        return (new StockOperationResource($operation))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function sale(SaleStockRequest $request): JsonResponse
    {
        $data = $request->validated();

        $operation = $this->stockService->sale(
            storeId: (int) $data['store_id'],
            articleId: (int) $data['article_id'],
            sellerId: (int) $data['seller_id'],
            quantity: (int) $data['quantity'],
            reason: $data['reason'] ?? null,
        );

        return (new StockOperationResource($operation))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function transfer(TransferStockRequest $request): JsonResponse
    {
        $data = $request->validated();

        $operation = $this->stockService->transfer(
            sourceStoreId: (int) $data['source_store_id'],
            destinationStoreId: (int) $data['destination_store_id'],
            articleId: (int) $data['article_id'],
            quantity: (int) $data['quantity'],
            sellerId: isset($data['seller_id']) ? (int) $data['seller_id'] : null,
            reason: $data['reason'] ?? null,
        );

        return (new StockOperationResource($operation))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function movements(ListMovementsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        return $this->queryMovements($filters);
    }

    public function storeArticleHistory(ListMovementsRequest $request, Store $store, Article $article): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $filters['store_id'] = $store->id;
        $filters['article_id'] = $article->id;

        return $this->queryMovements($filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryMovements(array $filters): AnonymousResourceCollection
    {
        $movements = StockMovement::query()
            ->with(['operation.seller', 'store', 'article'])
            ->when($filters['store_id'] ?? null, fn (Builder $query, int $storeId) => $query->where('store_id', $storeId))
            ->when($filters['article_id'] ?? null, fn (Builder $query, int $articleId) => $query->where('article_id', $articleId))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15);

        return StockMovementResource::collection($movements);
    }
}
