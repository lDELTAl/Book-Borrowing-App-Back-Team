<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_books_can_be_searched_by_title_author_and_category(): void
    {
        $category = Category::create(['name' => 'Research']);
        $titleMatch = $this->createBook($category, 'Quiet Systems', 'Writer One');
        $authorMatch = $this->createBook($category, 'Other Title', 'Ursula Writer');
        $categoryMatch = $this->createBook($category, 'Third Title', 'Writer Three');
        $literalMatch = $this->createBook($category, '100% Effective', 'Writer Four');
        $reader = $this->createUser(UserRole::Borrower, '0991111111');
        $this->authenticateAs($reader);

        $this->getJson('/api/books?search=Quiet')
            ->assertOk()
            ->assertJsonPath('data.0.id', $titleMatch->id);

        $this->getJson('/api/books?search=Ursula')
            ->assertOk()
            ->assertJsonPath('data.0.id', $authorMatch->id);

        $this->getJson('/api/books?search=Research')
            ->assertOk()
            ->assertJsonFragment(['id' => $categoryMatch->id]);

        $this->getJson('/api/books?search=%25')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $literalMatch->id);

        $this->getJson('/api/books?category=All')
            ->assertOk()
            ->assertJsonCount(4, 'data');

        $this->getJson('/api/books?category_id='.$category->id)
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_admin_can_update_a_book(): void
    {
        $category = Category::create(['name' => 'Science']);
        $book = $this->createBook($category, 'Original Title', 'Original Author');
        $admin = $this->createUser(UserRole::Owner, '0991111111');

        $this->authenticateAs($admin);

        $this->patchJson('/api/admin/books/'.$book->id, ['title' => 'Updated Title'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Title');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Updated Title',
        ]);
    }

    public function test_reader_cannot_update_a_book(): void
    {
        $category = Category::create(['name' => 'Science']);
        $book = $this->createBook($category, 'Original Title', 'Original Author');
        $reader = $this->createUser(UserRole::Borrower, '0992222222');
        $this->authenticateAs($reader);

        $this->patchJson('/api/admin/books/'.$book->id, ['title' => 'Reader Attempt'])
            ->assertForbidden();

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_admin_can_soft_delete_a_book_and_deleted_book_is_not_visible(): void
    {
        $category = Category::create(['name' => 'Novels']);
        $book = $this->createBook($category, 'Deleted Title', 'Writer');
        $admin = $this->createUser(UserRole::Owner, '0991111111');

        $this->authenticateAs($admin);

        $this->deleteJson('/api/admin/books/'.$book->id)
            ->assertOk()
            ->assertJsonPath('message', 'Book deleted successfully');

        $this->assertTrue(Book::withTrashed()->findOrFail($book->id)->trashed());

        $reader = $this->createUser(UserRole::Borrower, '0992222222');
        $this->authenticateAs($reader);

        $this->getJson('/api/books/'.$book->id)->assertNotFound();
    }

    public function test_adding_a_previously_deleted_book_restores_its_record(): void
    {
        $category = Category::create(['name' => 'History']);
        $book = $this->createBook($category, 'Restored Title', 'Writer');
        $book->delete();

        $admin = $this->createUser(UserRole::Owner, '0991111111');
        $this->authenticateAs($admin);

        $this->postJson('/api/admin/books', [
            'title' => 'Restored Title',
            'author' => 'Writer',
            'category_id' => $category->id,
            'quantity' => 7,
            'price' => 20,
            'description' => 'Restored from Postman',
        ])
            ->assertCreated()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.quantity', 7);

        $this->assertFalse($book->fresh()->trashed());
    }

    public function test_admin_book_updates_reject_duplicate_title_and_author(): void
    {
        $category = Category::create(['name' => 'Science']);
        $book = $this->createBook($category, 'First Title', 'Same Author');
        $this->createBook($category, 'Existing Title', 'Same Author');
        $admin = $this->createUser(UserRole::Owner, '0991111111');

        $this->authenticateAs($admin);

        $this->patchJson('/api/admin/books/'.$book->id, ['title' => 'Existing Title'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'First Title',
        ]);
    }

    private function createBook(Category $category, string $title, string $author): Book
    {
        return Book::create([
            'title' => $title,
            'author' => $author,
            'category_id' => $category->id,
            'quantity' => 3,
            'price' => 12.50,
            'description' => 'Test book',
        ]);
    }

    private function createUser(UserRole $role, string $phone): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Test User',
            'phone' => $phone,
            'password' => 'password123',
            'role' => $role,
        ])->save();

        return $user;
    }

    private function authenticateAs(User $user): void
    {
        $token = $user->createToken('feature-test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token);
    }
}
