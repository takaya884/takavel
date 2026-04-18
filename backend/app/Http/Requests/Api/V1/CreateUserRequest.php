<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy で別途 authorize
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'min:1', 'max:100'],
            'email'    => ['required', 'string', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
            'role'     => ['required', Rule::in(['admin', 'editor', 'viewer'])],
        ];
    }
}
