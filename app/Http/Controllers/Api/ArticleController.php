<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListArticlesRequest;
use App\Http\Requests\StoreArticleRequest;
use App\Http\Requests\UpdateArticleRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    public function index(ListArticlesRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $articles = Article::query()
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['sku'] ?? null, fn ($query, string $sku) => $query->where('sku', $sku))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 15);

        return ArticleResource::collection($articles);
    }

    public function store(StoreArticleRequest $request): JsonResponse
    {
        $article = Article::query()->create($request->validated());

        return (new ArticleResource($article))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Article $article): ArticleResource
    {
        return new ArticleResource($article);
    }

    public function update(UpdateArticleRequest $request, Article $article): ArticleResource
    {
        $article->update($request->validated());

        return new ArticleResource($article->refresh());
    }

    public function destroy(Article $article): Response
    {
        $hasDependencies = $article->stocks()->where('quantity', '>', 0)->exists()
            || $article->stockMovements()->exists();

        if ($hasDependencies) {
            throw new BusinessRuleException(
                'Impossible de supprimer cet article car il dispose d\'un stock actif ou d\'un historique de mouvements.'
            );
        }

        $article->delete();

        return response()->noContent();
    }
}
