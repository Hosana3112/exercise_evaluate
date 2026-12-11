<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListStoresRequest;
use App\Http\Requests\StoreStoreRequest;
use App\Http\Requests\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class StoreController extends Controller
{
    public function index(ListStoresRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $stores = Store::query()
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when($filters['code'] ?? null, fn ($query, string $code) => $query->where('code', $code))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15);

        return StoreResource::collection($stores);
    }

    public function store(StoreStoreRequest $request): JsonResponse
    {
        $store = Store::query()->create($request->validated());

        return (new StoreResource($store))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Store $store): StoreResource
    {
        return new StoreResource($store);
    }

    public function update(UpdateStoreRequest $request, Store $store): StoreResource
    {
        $store->update($request->validated());

        return new StoreResource($store->refresh());
    }

    public function destroy(Store $store): Response
    {
        $hasDependencies = $store->sellers()->exists()
            || $store->stocks()->where('quantity', '>', 0)->exists()
            || $store->stockMovements()->exists();

        if ($hasDependencies) {
            throw new BusinessRuleException(
                'Impossible de supprimer ce magasin car il est lié à des vendeurs, du stock actif ou un historique de mouvements.'
            );
        }

        $store->delete();

        return response()->noContent();
    }
}
