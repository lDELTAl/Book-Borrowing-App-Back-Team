<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookService
{
    /**
     * @param  array{title:string, author:string, category_id:int, quantity:int, price:float|int|string, description:string, image_url?:?string}  $data
     */
    public function create(array $data): Book
    {
        try {
            return DB::transaction(function () use ($data): Book {
                $existing = Book::withTrashed()
                    ->where('title', $data['title'])
                    ->where('author', $data['author'])
                    ->first();

                if ($existing !== null) {
                    if (! $existing->trashed()) {
                        throw ValidationException::withMessages([
                            'title' => 'A book with this title and author already exists',
                        ]);
                    }

                    $existing->restore();
                    $existing->update($data);

                    return $existing->load('category');
                }

                return Book::create($data)->load('category');
            });
        } catch (UniqueConstraintViolationException) {
            // طلبان متزامنان لنفس الكتاب مرّا من التحقق وفشل الثاني بقيد قاعدة البيانات: نفس الـ 422
            throw ValidationException::withMessages([
                'title' => 'A book with this title and author already exists',
            ]);
        }
    }

    public function paginate(
        ?string $categoryName,
        int $limit,
        ?string $search = null,
        ?int $categoryId = null,
    ): LengthAwarePaginator {
        $query = Book::query()
            // Eager loading: استعلامان فقط (الكتب ثم تصنيفاتها) بدل استعلام تصنيف لكل كتاب (N+1)
            ->with('category');

        $search = trim($search ?? '');

        if ($search !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $like = '%'.$escapedSearch.'%';

            $query->where(function (Builder $books) use ($like): void {
                $books->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("author LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas(
                        'category',
                        fn (Builder $category) => $category->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                    );
            });
        }

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        } elseif ($categoryName !== null && strcasecmp($categoryName, 'All') !== 0) {
            $query->whereHas('category', fn (Builder $category) => $category->where('name', $categoryName));
        }

        return $query
            // ترتيب ثابت وإلا قد تتكرر الكتب أو تضيع بين الصفحات. id يكسر التعادل
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($limit); // تقرأ page من الرابط تلقائياً وتنفذ COUNT واستعلام الصفحة
    }

    public function update(Book $book, array $data): Book
    {
        if (array_key_exists('title', $data) || array_key_exists('author', $data)) {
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

        try {
            $book->update($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'title' => 'A book with the same title and author already exists',
            ]);
        }

        return $book->load('category');
    }

    public function delete(Book $book): void
    {
        $book->delete();
    }
}
