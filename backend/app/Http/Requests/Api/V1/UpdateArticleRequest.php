<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateArticleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('id');
        return [
            'title'       => ['sometimes', 'string', 'min:1', 'max:200'],
            'body'        => ['sometimes', 'string', 'max:100000'],
            'slug'        => ['sometimes', 'string', 'regex:/^[a-z0-9-]+$/', 'max:220', Rule::unique('articles', 'slug')->ignore($id)],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'status'      => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
        ];
    }
}
