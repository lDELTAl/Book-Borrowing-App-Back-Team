<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// بند طلبية بالشكل المتفق عليه مع الفرونت. يفترض أن العلاقة book محمّلة (with('items.book'))
class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'book_title' => $this->book?->title,
            'quantity' => $this->quantity,
            'unit_price' => (float) $this->price_at_order, // السعر وقت الطلب، لا السعر الحالي للكتاب
            'subtotal' => $this->subtotal(),
            'return_date' => $this->return_date->toDateString(), // 2027-01-10
        ];
    }
}
