<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListSellersRequest;
use App\Http\Requests\StoreSellerRequest;
use App\Http\Requests\UpdateSellerRequest;
use App\Http\Resources\SellerResource;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SellerController extends Controller
{
    public function index(ListSellersRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $sellers = Seller::query()
            ->with('store')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['store_id'] ?? null, fn ($query, int $storeId) => $query->where('store_id', $storeId))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', (bool) $filters['is_active']))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($filters['per_page'] ?? 15);

        return SellerResource::collection($sellers);
    }

    public function store(StoreSellerRequest $request): JsonResponse
    {
        $seller = Seller::query()->create($request->validated());

        return (new SellerResource($seller->refresh()->load('store')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Seller $seller): SellerResource
    {
        return new SellerResource($seller->load('store'));
    }

    public function update(UpdateSellerRequest $request, Seller $seller): SellerResource
    {
        $seller->update($request->validated());

        return new SellerResource($seller->refresh()->load('store'));
    }

    public function activate(Seller $seller): SellerResource
    {
        $seller->update(['is_active' => true]);

        return new SellerResource($seller->refresh()->load('store'));
    }

    public function deactivate(Seller $seller): SellerResource
    {
        $seller->update(['is_active' => false]);

        return new SellerResource($seller->refresh()->load('store'));
    }
}
