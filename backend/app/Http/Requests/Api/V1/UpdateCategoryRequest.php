<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('id');
        return [
            'name'        => ['sometimes', 'string', 'min:1', 'max:100'],
            'slug'        => ['sometimes', 'string', 'regex:/^[a-z0-9-]+$/', 'max:120', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
