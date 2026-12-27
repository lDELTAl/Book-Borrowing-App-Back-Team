<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // POST /api/admin/categories : إنشاء تصنيف لصاحب المكتبة فقط (المسار محمي بصلاحية admin)
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
        ]);

        $category = Category::create($validated);

        return ApiResponse::created(
            (new CategoryResource($category))->resolve(),
            'Category created successfully',
        );
    }

    // GET /api/categories : قراءة فقط. التصنيفات من الـ Seeder
    public function index(): JsonResponse
    {
        $items = Category::orderBy('name')->get()
            ->map(fn (Category $category) => (new CategoryResource($category))->resolve())
            ->all();

        return ApiResponse::success($items);
    }
}
