<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// إدارة الكتب لصاحب المكتبة. المسارات محمية بـ ['auth:sanctum', 'admin'] في routes/catalog.php
class BookController extends Controller
{
    // POST /api/admin/books
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['required', 'string'],
            'image_url' => ['nullable', 'url', 'max:2048'],
        ]);

        // قيد (title, author) الفريد يشمل الكتب المحذوفة أيضاً، لذلك نفحص withTrashed
        $existing = Book::withTrashed()
            ->where('title', $data['title'])
            ->where('author', $data['author'])
            ->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'title' => 'A book with the same title and author already exists',
            ]);
        }

        if ($existing) {
            // كتاب محذوف سابقاً بنفس الاسم والمؤلف: نستعيده بدل إنشاء صف جديد
            $existing->restore();
            $existing->update($data);
            $book = $existing;
        } else {
            $book = Book::create($data);
        }

        $book->load('category');

        return ApiResponse::created((new BookResource($book))->resolve(), 'Book created successfully');
    }

    // PATCH /api/admin/books/{book}  (يرسل الحقول المراد تعديلها فقط)
    public function update(Request $request, Book $book): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['sometimes', 'required', 'string'],
            'image_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ]);

        if (isset($data['title']) || isset($data['author'])) {
            $duplicate = Book::withTrashed()
                ->where('title', $data['title'] ?? $book->title)
                ->where('author', $data['author'] ?? $book->author)
                ->whereKeyNot($book->id)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'title' => 'A book with the same title and author already exists',
                ]);
            }
        }

        $book->update($data);
        $book->load('category');

        return ApiResponse::success((new BookResource($book))->resolve(), 'Book updated successfully');
    }

    // DELETE /api/admin/books/{book}  (Soft Delete: سجل الاستعارات القديمة يبقى سليماً)
    public function destroy(Book $book): JsonResponse
    {
        $book->delete();

        return ApiResponse::success(null, 'Book deleted successfully');
    }
}
