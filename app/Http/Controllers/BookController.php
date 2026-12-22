<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    // GET /api/books?search=&category=&category_id=&page=&limit=
    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // الكتب المحذوفة (soft delete) تختفي تلقائياً من هذا الاستعلام
        $query = Book::query()->with('category');

        // البحث بالاسم أو المؤلف أو اسم التصنيف
        $search = trim($params['search'] ?? '');
        if ($search !== '') {
            // نهرّب % و _ حتى تُعامل كحروف عادية وليست رموز بحث
            $like = '%'.addcslashes($search, '\\%_').'%';

            $query->where(function (Builder $q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('author', 'like', $like)
                    ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $like));
            });
        }

        // الفلترة: category_id هو الأفضل، ونقبل category (الاسم) لأن الفرونت يرسله حالياً.
        // قيمة All تعني بلا فلترة (هكذا يعرضها الفرونت)
        if (! empty($params['category_id'])) {
            $query->where('category_id', $params['category_id']);
        } elseif (! empty($params['category']) && strcasecmp($params['category'], 'All') !== 0) {
            $query->whereHas('category', fn (Builder $c) => $c->where('name', $params['category']));
        }

        // ترتيب ثابت (id أخيراً) حتى لا تتكرر العناصر أو تضيع بين الصفحات
        $paginator = $query->orderBy('title')->orderBy('id')->paginate($params['limit'] ?? 20);

        return ApiResponse::paginated($paginator, BookResource::list($paginator->items()));
    }

    // GET /api/books/{book}  (404 تلقائياً لو الكتاب غير موجود أو محذوف)
    public function show(Book $book): JsonResponse
    {
        $book->load('category');

        return ApiResponse::success((new BookResource($book))->resolve());
    }
}
