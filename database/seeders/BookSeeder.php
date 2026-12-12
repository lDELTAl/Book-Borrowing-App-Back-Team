<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIds = Category::pluck('id', 'name');

        // [العنوان، المؤلف، التصنيف، الكمية، السعر، الوصف]
        // كتاب كميته 0 عمداً لاختبار حالة "غير متوفر"
        $books = [
            ['Clean Code', 'Robert C. Martin', 'Science', 5, 25.00, 'A handbook of agile software craftsmanship.'],
            ['Crime and Punishment', 'Fyodor Dostoevsky', 'Novels', 10, 20.00, 'A psychological novel about guilt and redemption.'],
            ['A Brief History of Time', 'Stephen Hawking', 'Science', 3, 18.50, 'From the Big Bang to black holes.'],
            ['Sapiens', 'Yuval Noah Harari', 'History', 4, 22.00, 'A brief history of humankind.'],
            ['The Guns of August', 'Barbara Tuchman', 'History', 0, 19.00, 'The opening month of the First World War.'],
            ['One Hundred Years of Solitude', 'Gabriel Garcia Marquez', 'Novels', 2, 15.50, 'The story of the Buendia family.'],
            ['The Selfish Gene', 'Richard Dawkins', 'Science', 6, 17.00, 'A gene-centred view of evolution.'],
        ];

        foreach ($books as [$title, $author, $category, $quantity, $price, $description]) {
            // withTrashed: لو كان الكتاب محذوفاً (soft) فالإنشاء سيصطدم بقيد (title, author) الفريد
            Book::withTrashed()->firstOrCreate(
                ['title' => $title, 'author' => $author],
                [
                    'category_id' => $categoryIds[$category],
                    'quantity' => $quantity,
                    'price' => $price,
                    'description' => $description,
                ]
            );
        }
    }
}
