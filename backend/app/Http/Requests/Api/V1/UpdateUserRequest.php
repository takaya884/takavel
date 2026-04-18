<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name'     => ['sometimes', 'string', 'min:1', 'max:100'],
            'email'    => ['sometimes', 'string', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['sometimes', 'string', 'min:4', 'max:255'],
            'role'     => ['sometimes', Rule::in(['admin', 'editor', 'viewer'])],
        ];
    }
}
