<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// الشكل الوحيد لكتاب يخرج للفرونت. يفترض أن العلاقة category محمّلة مسبقاً (with / load)
class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'category_id' => $this->category_id,
            'category' => $this->category ? (new CategoryResource($this->category))->resolve() : null,
            'quantity' => $this->quantity,
            'price' => (float) $this->price, // الـ Model يعطي نصاً "25.00" والفرونت يريد رقماً
            'description' => $this->description,
            'image_url' => $this->image_url,
            'is_available' => $this->quantity > 0, // مشتقة، بلا عمود
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
