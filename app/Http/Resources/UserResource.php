<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// الشكل الوحيد لمستخدم يخرج للفرونت. password غير موجود هنا فلا يخرج أبداً
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'role' => $this->role->key(), // reader أو admin
            'university' => $this->university,
            'created_at' => $this->created_at?->toIso8601ZuluString(), // بصيغة 2026-12-11T18:40:00Z
        ];
    }
}
