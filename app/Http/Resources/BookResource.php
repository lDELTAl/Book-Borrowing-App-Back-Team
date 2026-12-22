<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

// شكل الكتاب في قائمة الكتب وتفاصيله وردود إدارة الكتب (حسب عقد الفرونت)
class BookResource extends ApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'category_id' => $this->category_id,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'quantity' => $this->quantity,
            'price' => (float) $this->price, // الـ cast يعطي نص "25.00"، والفرونت يريد رقماً
            'description' => $this->description,
            'image_url' => $this->image_url,
            'is_available' => $this->quantity > 0, // مشتق، غير مخزن بالقاعدة
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
