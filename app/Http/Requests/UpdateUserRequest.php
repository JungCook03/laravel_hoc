<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user->id)],
            'role' => ['required', 'string', Rule::in(['admin', 'editor', 'user'])],
            'is_active' => ['required', 'boolean'],
            'full_name' => ['nullable', 'string', 'max:100'], // thêm
            'phone'     => ['nullable', 'string', 'max:20'],  // thêm
            'gender'    => ['nullable', 'string', 'max:10'],  // thêm
            'address'   => ['nullable', 'string'],            // thêm
            'birthday'  => ['nullable', 'date'],              // thêm
        ];
    }
}
