<?php

namespace App\Http\Requests;

use App\Enums\StockOperationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOperationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(StockOperationType::class)],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'seller_id' => ['nullable', 'integer', 'exists:sellers,id'],
            'article_id' => ['nullable', 'integer', 'exists:articles,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
