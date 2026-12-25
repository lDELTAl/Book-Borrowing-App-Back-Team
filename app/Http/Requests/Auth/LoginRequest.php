<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\HandlesIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// يُستخدم لمساري الدخول (المستعير والمدير). لا نفحص الوحدية هنا لأننا نبحث عن حساب موجود
class LoginRequest extends FormRequest
{
    use HandlesIdentifier;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeIdentifier();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['phone', 'email'])],
            'phone_or_email' => $this->identifierRules(),
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return $this->identifierMessages() + [
            'type.in' => 'The type must be phone or email',
        ];
    }
}
