<?php

namespace App\Http\Requests\Concerns;

// منطق مشترك بين طلبي التسجيل والدخول: تنظيف حقل phone_or_email والتحقق من صيغته حسب type
// استخدمنا Trait وليس وراثة لأن الطلبين يرثان أصلاً من FormRequest، والـ Trait يشارك السلوك دون علاقة "هو نوع من"
trait HandlesIdentifier
{
    // يُستدعى من prepareForValidation: يعمل قبل التحقق، فيرى الـ Validator القيمة النظيفة
    protected function normalizeIdentifier(): void
    {
        $value = $this->input('phone_or_email');

        if (! is_string($value)) {
            return; // قيمة غير نصية: نتركها ليرفضها التحقق
        }

        $value = trim($value);

        // الفرونت يرسل phone_or_email فقط بدون type: نستنتجه من القيمة (وجود @ يعني بريداً)
        // وإذا أرسل type صراحةً نحترمه كما هو
        if (! $this->filled('type')) {
            $this->merge(['type' => str_contains($value, '@') ? 'email' : 'phone']);
        }

        if ($this->input('type') === 'phone') {
            $value = $this->toWesternDigits($value);
        } elseif ($this->input('type') === 'email') {
            $value = mb_strtolower($value); // يمنع تكرار الحساب بأحرف كبيرة/صغيرة
        }

        $this->merge(['phone_or_email' => $value]);
    }

    // قواعد الصيغة فقط. الوحدية (unique) تضيفها RegisterRequest لأن الدخول لا يحتاجها
    protected function identifierRules(): array
    {
        $base = ['required', 'string'];

        return match ($this->input('type')) {
            // 09 ثم 8 أرقام = 10 أرقام. [0-9] وليس \d لنقبل الأرقام الإنكليزية فقط (حوّلناها قبل)
            'phone' => [...$base, 'regex:/^09[0-9]{8}$/'],
            'email' => [...$base, 'email', 'max:100', 'ends_with:@gmail.com'],
            default => $base, // type غير صالح: قاعدة type نفسها سترفضه
        };
    }

    protected function identifierMessages(): array
    {
        return [
            'phone_or_email.regex' => 'The phone number must be 10 digits and start with 09',
            'phone_or_email.email' => 'The email address is not valid',
            'phone_or_email.ends_with' => 'The email must end with @gmail.com',
            'phone_or_email.unique' => 'This phone number or email is already registered',
        ];
    }

    // الأرقام الهندية (٠١٢...) والفارسية (۰۱۲...) إلى 0-9. بدونها يُرفض الرقم أو يُخزَّن بصيغة مختلفة
    private function toWesternDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
