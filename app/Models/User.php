<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    // role غير موجود هنا عمداً: لو كان قابلاً للتعبئة الجماعية لاستطاع أي مستعير
    // إرسال role=1 مع طلب التسجيل وصار صاحب مكتبة. الدور يُحدَّد بالكود فقط
    protected $fillable = ['name', 'phone', 'email', 'university', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'password' => 'hashed', // يُشفَّر تلقائياً عند التعيين
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // جدول favorites جدول وسيط فقط (بلا id)، فلا نحتاج له Model خاصاً
    public function favoriteBooks(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'favorites', 'user_id', 'book_id')
            ->withPivot('created_at');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
