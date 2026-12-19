<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    // GET /api/categories : قراءة فقط. التصنيفات من الـ Seeder
    public function index(): JsonResponse
    {
        $items = Category::orderBy('name')->get()
            ->map(fn (Category $category) => (new CategoryResource($category))->resolve())
            ->all();

        return ApiResponse::success($items);
    }
}
