<?php

namespace App\Http\Controllers;

use App\Http\Requests\Book\IndexBooksRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookController extends Controller
{
    private const DEFAULT_LIMIT = 20;

    public function __construct(private readonly BookService $books)
    {
    }

    // GET /api/books?category=Science&page=1&limit=20
    public function index(IndexBooksRequest $request): JsonResponse
    {
        $paginator = $this->books->paginate(
            $request->validated('category'),
            (int) $request->validated('limit', self::DEFAULT_LIMIT),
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
}
