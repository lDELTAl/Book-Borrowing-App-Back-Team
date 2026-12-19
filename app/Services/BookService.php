<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class BookService
{
    /**
     * @param  array{title:string, author:string, category_id:int, quantity:int, price:float|int|string, description:string, image_url?:?string}  $data
     */
    public function create(array $data): Book
    {
        try {
            $book = Book::create($data); // الحقول المسموحة فقط ($fillable)
        } catch (UniqueConstraintViolationException) {
            // طلبان متزامنان لنفس الكتاب مرّا من التحقق وفشل الثاني بقيد قاعدة البيانات: نفس الـ 422
            throw ValidationException::withMessages([
                'title' => 'A book with this title and author already exists',
            ]);
        }

        return $book->load('category');
    }

    public function paginate(?string $categoryName, int $limit): LengthAwarePaginator
    {
        return Book::query()
            // Eager loading: استعلامان فقط (الكتب ثم تصنيفاتها) بدل استعلام تصنيف لكل كتاب (N+1)
            ->with('category')
            // WHERE EXISTS (SELECT ... FROM categories WHERE books.category_id = categories.id AND name = ?)
            ->when($categoryName, fn ($query) => $query->whereHas(
                'category',
                fn ($category) => $category->where('name', $categoryName)
            ))
            // ترتيب ثابت وإلا قد تتكرر الكتب أو تضيع بين الصفحات. id يكسر التعادل
            ->orderBy('title')
            ->orderBy('id')
            ->paginate($limit); // تقرأ page من الرابط تلقائياً وتنفذ COUNT واستعلام الصفحة
    }
}
