<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'min:1', 'max:100'],
            'slug'        => ['sometimes', 'nullable', 'string', 'regex:/^[a-z0-9-]+$/', 'max:120', 'unique:categories,slug'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
