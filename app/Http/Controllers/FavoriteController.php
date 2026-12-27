<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FavoriteController extends Controller
{
    // GET /api/favorites : كتب المستخدم الحالي المضافة إلى المفضلة
    public function index(Request $request): JsonResponse
    {
        $books = $request->user()->favoriteBooks()
            ->with('category')
            ->orderByPivot('created_at', 'desc')
            ->get()
            ->map(fn (Book $book) => (new BookResource($book))->resolve())
            ->all();

        return ApiResponse::success($books);
    }

    // POST /api/favorites : إضافة كتاب باستخدام book_id. الإضافة المتكررة لا تنشئ سجلاً مكرراً
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => [
                'required',
                'integer',
                Rule::exists('books', 'id')->whereNull('deleted_at'),
            ],
        ]);

        $bookId = (int) $validated['book_id'];
        $inserted = DB::table('favorites')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'book_id' => $bookId,
            'created_at' => now(),
        ]);

        $book = Book::with('category')->findOrFail($bookId);

        return ApiResponse::success(
            (new BookResource($book))->resolve(),
            $inserted ? 'Book added to favorites' : 'Book is already in favorites',
            $inserted ? 201 : 200,
        );
    }

    // DELETE /api/favorites/{bookId} : إزالة الكتاب من مفضلة المستخدم الحالي
    public function destroy(Request $request, int $bookId): JsonResponse
    {
        $request->user()->favoriteBooks()->detach($bookId);

        return ApiResponse::success(
            ['book_id' => $bookId, 'is_favorite' => false],
            'Book removed from favorites',
        );
    }
}
