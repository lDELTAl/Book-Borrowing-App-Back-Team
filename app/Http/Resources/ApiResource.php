<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

// أساس مشترك: يحوّل مجموعة عناصر إلى مصفوفة عادية جاهزة لـ ApiResponse
// (ApiResponse هو من يبني الغلاف {success, data}، فلا نريد غلاف "data" الافتراضي لارافيل)
abstract class ApiResource extends JsonResource
{
    public static function list(iterable $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $result[] = (new static($item))->resolve();
        }

        return $result;
    }
}
