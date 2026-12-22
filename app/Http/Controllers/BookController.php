<?php

namespace App\Http\Controllers;

use App\Http\Requests\Book\IndexBooksRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    private const DEFAULT_LIMIT = 20;

    public function __construct(private readonly BookService $books) {}

    // GET /api/books?search=&category=&category_id=&page=&limit=
    public function index(IndexBooksRequest $request): JsonResponse
    {
        $categoryId = $request->validated('category_id');
        $paginator = $this->books->paginate(
            $request->validated('category'),
            (int) $request->validated('limit', self::DEFAULT_LIMIT),
            $request->validated('search'),
            $categoryId !== null ? (int) $categoryId : null,
        );

        $items = $paginator->getCollection()
            ->map(fn (Book $book) => (new BookResource($book))->resolve())
            ->all();

        return ApiResponse::paginated($paginator, $items);
    }

    // GET /api/books/{book} : Route Model Binding يجلب الكتاب (404 إن لم يوجد أو كان محذوفاً)
    public function show(Book $book): JsonResponse
    {
        return ApiResponse::success((new BookResource($book->load('category')))->resolve());
    }

    // POST /api/admin/books (صاحب المكتبة فقط)
    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->books->create($request->validated());

        return ApiResponse::created((new BookResource($book))->resolve(), 'Book created successfully');
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $book = $this->books->update($book, $request->validated());

        return ApiResponse::success((new BookResource($book))->resolve(), 'Book updated successfully');
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->books->delete($book);

        return ApiResponse::success(message: 'Book deleted successfully');
    }
}
