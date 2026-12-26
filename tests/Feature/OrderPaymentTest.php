<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_sham_cash_reference_is_saved_and_visible_to_admin(): void
    {
        $book = $this->createBook();
        $this->actAs(UserRole::Borrower, '0991111111');

        $this->postJson('/api/orders', $this->payload($book, ['total_amount' => 1]))
            ->assertCreated()
            ->assertJsonPath('data.transaction_reference', 'TX-1')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.total_amount', 25);

        $this->actAs(UserRole::Owner, '0992222222');

        $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonPath('data.0.transaction_reference', 'TX-1')
            ->assertJsonPath('data.0.payment_method', 'sham_cash');
    }

    public function test_reference_rules(): void
    {
        $book = $this->createBook();
        $this->actAs(UserRole::Borrower, '0991111111');

        $this->postJson('/api/orders', $this->payload($book, ['transaction_reference' => '']))
            ->assertUnprocessable();

        $this->postJson('/api/orders', $this->payload($book))->assertCreated();
        $this->postJson('/api/orders', $this->payload($book))->assertUnprocessable();

        $this->postJson('/api/orders', $this->payload($book, ['payment_method' => 'cash']))
            ->assertCreated()
            ->assertJsonPath('data.transaction_reference', null);

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_only_admin_can_change_payment_status(): void
    {
        $book = $this->createBook();
        $this->actAs(UserRole::Borrower, '0991111111');
        $id = $this->postJson('/api/orders', $this->payload($book))->json('data.id');
        $url = "/api/admin/orders/{$id}/payment-status";

        $this->patchJson($url, ['payment_status' => 'paid'])->assertForbidden();

        $this->actAs(UserRole::Owner, '0992222222');

        foreach (['paid', 'rejected', 'unpaid'] as $status) {
            $this->patchJson($url, ['payment_status' => $status])
                ->assertOk()
                ->assertJsonPath('data.payment_status', $status);
        }
    }

    public function test_rejected_order_is_hidden_from_admin_but_remains_visible_to_borrower(): void
    {
        $book = $this->createBook();
        $borrowerToken = $this->actAs(UserRole::Borrower, '0991111111');
        $id = $this->postJson('/api/orders', $this->payload($book))->json('data.id');

        $this->actAs(UserRole::Owner, '0992222222');
        $this->patchJson("/api/admin/orders/{$id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(0, 'data');

        $this->app['auth']->forgetGuards();
        $this->withToken($borrowerToken);
        $this->getJson('/api/orders/my')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'cancelled');
    }

    public function test_returned_order_is_hidden_from_admin_and_borrower_lists(): void
    {
        $book = $this->createBook();
        $borrowerToken = $this->actAs(UserRole::Borrower, '0991111111');
        $id = $this->postJson('/api/orders', $this->payload($book))->json('data.id');

        $this->actAs(UserRole::Owner, '0992222222');
        $url = "/api/admin/orders/{$id}/status";
        $this->patchJson($url, ['status' => 'sent'])->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 1]);
        $this->patchJson($url, ['status' => 'received'])->assertOk();
        $this->patchJson($url, ['status' => 'returned'])
            ->assertOk()
            ->assertJsonPath('data.status', 'returned');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);
        $this->patchJson($url, ['status' => 'returned'])->assertStatus(409);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);

        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(0, 'data');

        $this->app['auth']->forgetGuards();
        $this->withToken($borrowerToken);
        $this->getJson('/api/orders/my')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_insufficient_stock_leaves_no_partial_order(): void
    {
        $book = $this->createBook();
        $this->actAs(UserRole::Borrower, '0991111111');
        $payload = $this->payload($book);
        $payload['items'][0]['quantity'] = 4;

        $this->postJson('/api/orders', $payload)->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_rejected_payment_cancels_order_and_restores_deducted_stock_once(): void
    {
        $book = $this->createBook();
        $this->actAs(UserRole::Borrower, '0991111111');
        $id = $this->postJson('/api/orders', $this->payload($book))->json('data.id');

        $this->actAs(UserRole::Owner, '0992222222');
        $this->patchJson("/api/admin/orders/{$id}/status", ['status' => 'sent'])
            ->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 1]);

        $url = "/api/admin/orders/{$id}/payment-status";
        $this->patchJson($url, ['payment_status' => 'rejected'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'rejected')
            ->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);

        $this->patchJson($url, ['payment_status' => 'rejected'])->assertOk();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 3]);
        $this->getJson('/api/admin/orders')->assertOk()->assertJsonCount(0, 'data');
    }

    private function payload(Book $book, array $override = []): array
    {
        return array_merge([
            'items' => [[
                'book_id' => $book->id,
                'quantity' => 2,
                'return_date' => now()->addDays(14)->format('Y-m-d'),
            ]],
            'delivery_location' => 'Damascus',
            'payment_method' => 'sham_cash',
            'transaction_reference' => 'TX-1',
        ], $override);
    }

    private function createBook(): Book
    {
        return Book::create([
            'title' => 'Test Book',
            'author' => 'Writer',
            'category_id' => Category::create(['name' => 'Science'])->id,
            'quantity' => 3,
            'price' => 12.50,
        ]);
    }

    private function actAs(UserRole $role, string $phone): string
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Test User',
            'phone' => $phone,
            'password' => 'password123',
            'role' => $role,
        ])->save();

        // ننسى المستخدم السابق حتى يُقرأ التوكن الجديد
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token);

        return $token;
    }
}
