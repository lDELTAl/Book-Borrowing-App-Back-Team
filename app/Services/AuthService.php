<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

// منطق المصادقة. لا يعرف شيئاً عن الـ Request ولا شكل الاستجابة: يأخذ بيانات نظيفة ويرجع نتيجة أو يرمي استثناء
class AuthService
{
    private const TOKEN_NAME = 'mobile';

    /**
     * @param  array{name:string, type:string, phone_or_email:string, password:string, university?:?string}  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        try {
            // Transaction: إنشاء المستخدم وإصدار التوكن معاً أو لا شيء،
            // وإلا يبقى حساب بلا توكن فيُرفض تسجيله من جديد بحجة "مكرر"
            return DB::transaction(function () use ($data) {
                $user = new User([
                    'name' => $data['name'],
                    $this->columnFor($data['type']) => $data['phone_or_email'],
                    'university' => $data['university'] ?? null,
                    'password' => $data['password'], // يُشفَّر تلقائياً بالـ cast
                ]);
                $user->role = UserRole::Borrower; // الدور بالكود فقط، وليس من الطلب
                $user->save();

                return ['user' => $user, 'token' => $this->issueToken($user)];
            });
        } catch (UniqueConstraintViolationException) {
            // طلبان متزامنان بنفس الرقم: مرّا من الـ Validation وفشل الثاني بقيد قاعدة البيانات
            // نرجع نفس الـ 422 وليس 500
            throw ValidationException::withMessages([
                'phone_or_email' => 'This phone number or email is already registered',
            ]);
        }
    }

    /**
     * دالة واحدة لمساري الدخول، يختلفان فقط بالدور المسموح
     *
     * @return array{user: User, token: string}
     */
    public function attempt(string $type, string $value, string $password, UserRole $role): array
    {
        $user = User::where($this->columnFor($type), $value)->first();

        if ($user === null) {
            // نبذل نفس جهد التشفير حتى لا يكشف زمن الرد أن الحساب غير موجود
            Hash::make($password);
            throw $this->invalidCredentials($type);
        }

        // Hash::check وليس مقارنة نصين: كل hash له salt عشوائي، فنفس الكلمة تعطي hash مختلفاً
        if (! Hash::check($password, $user->password)) {
            throw $this->invalidCredentials($type);
        }

        // الدور بعد التحقق من الهوية وليس قبله، حتى لا نكشف نوع الحساب لمن لا يملك كلمة المرور
        if ($user->role !== $role) {
            throw new HttpException(403, 'This account cannot log in from this endpoint');
        }

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    // يلغي توكن الجهاز الحالي فقط، فيبقى المستخدم مسجلاً على أجهزته الأخرى
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    // رسالة واحدة لكل أسباب فشل الدخول (حساب غير موجود أو كلمة مرور خاطئة): لا نكشف إن كان الحساب موجوداً.
    // نذكر نوع المعرّف الذي أرسله المستخدم نفسه (type)، وهذا لا يكشف عنه أي معلومة جديدة
    private function invalidCredentials(string $type): HttpException
    {
        $subject = $type === 'email' ? 'Email' : 'Phone number';

        return new HttpException(401, "{$subject} or password is incorrect");
    }

    private function issueToken(User $user): string
    {
        return $user->createToken(self::TOKEN_NAME)->plainTextToken;
    }

    // قائمة بيضاء صريحة: اسم العمود لا يأتي مباشرة من المستخدم
    private function columnFor(string $type): string
    {
        return match ($type) {
            'phone' => 'phone',
            'email' => 'email',
        };
    }
}
