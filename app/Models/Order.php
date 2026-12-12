<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    // status و payment_status و transaction_reference و paid_at و shipped_at غير قابلة للتعبئة الجماعية:
    // تُغيَّر فقط بكود مقصود (تغيير الحالة، تأكيد الدفع)، حتى لا يفرضها طلب HTTP
    protected $fillable = [
        'user_id', 'payment_method', 'delivery_location', 'latitude', 'longitude', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // المجموع مشتق ولا نخزنه. يتطلب تحميل items مسبقاً (with('items')) لتجنب N+1
    // الحساب بالـ cents (أعداد صحيحة) لتجنب أخطاء الفاصلة العائمة عند مقارنة مبلغ الدفع
    public function totalAmount(): float
    {
        $cents = $this->items->sum(fn (OrderItem $item) => $item->subtotalInCents());

        return $cents / 100;
    }
}
