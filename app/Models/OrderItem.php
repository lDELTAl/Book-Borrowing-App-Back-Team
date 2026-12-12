<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    // returned_at يُعبَّأ بكود الإرجاع فقط
    protected $fillable = ['book_id', 'quantity', 'return_date', 'price_at_order'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'return_date' => 'date',
            'returned_at' => 'datetime',
            'price_at_order' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // withTrashed: الكتاب قد يكون محذوفاً (مخفياً) وسجل الاستعارة يجب أن يعرض اسمه
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function subtotalInCents(): int
    {
        return (int) round(((float) $this->price_at_order) * 100) * $this->quantity;
    }

    public function subtotal(): float
    {
        return $this->subtotalInCents() / 100;
    }
}
