<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\HandlesIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    use HandlesIdentifier;

    public function authorize(): bool
    {
        return true; // التسجيل مفتوح للجميع
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeIdentifier();

        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        // الوحدية تُفحص في العمود الذي يحدده type
        $column = $this->input('type') === 'email' ? 'email' : 'phone';

        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['phone', 'email'])],
            'phone_or_email' => [...$this->identifierRules(), Rule::unique('users', $column)],
            // max:72 لأن bcrypt يتجاهل ما بعد 72 بايت بصمت
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'university' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return $this->identifierMessages() + [
            'type.in' => 'The type must be phone or email',
            'password.confirmed' => 'The password confirmation does not match',
            'password.min' => 'The password must be at least 8 characters',
        ];
    }
}
