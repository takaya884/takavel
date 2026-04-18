<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateArticleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'min:1', 'max:200'],
            'body'        => ['required', 'string', 'max:100000'],
            'slug'        => ['sometimes', 'nullable', 'string', 'regex:/^[a-z0-9-]+$/', 'max:220', 'unique:articles,slug'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'status'      => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
        ];
    }
}
