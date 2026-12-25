<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// الشكل الوحيد لطلبية يخرج للفرونت. يفترض أن items.book محمّلة مسبقاً
// user يظهر فقط عند تحميله (قائمة صاحب المكتبة)، فلا يُسرَّب لمن لا يحتاجه
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
                'email' => $this->user->email,
            ]),
            'status' => $this->status->key(),
            'payment_status' => $this->payment_status->key(),
            'payment_method' => $this->payment_method->key(),
            'transaction_reference' => $this->transaction_reference,
            'total_amount' => $this->totalAmount(), // محسوب من البنود، لا من عمود
            'delivery_location' => $this->delivery_location,
            'notes' => $this->notes,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'paid_at' => $this->paid_at?->toIso8601ZuluString(),
            'shipped_at' => $this->shipped_at?->toIso8601ZuluString(),
            'items' => $this->items
                ->map(fn ($item) => (new OrderItemResource($item))->resolve())
                ->all(),
        ];
    }
}
