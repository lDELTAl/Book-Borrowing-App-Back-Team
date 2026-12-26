<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// كل منطق الطلبيات هنا: إنشاء، قوائم، تغيير الحالة والدفع مع تحديث المخزون
class OrderService
{
    // ينشئ الطلبية وبنودها بـ Transaction واحدة: إما كلها أو لا شيء
    // السعر يؤخذ من قاعدة البيانات (price_at_order) وليس من الطلب، والمجموع يُحسب ولا يُخزَّن
    // التحقق من الكمية هنا "فحص توفر" فقط: المخزون لا ينقص إلا عند "تم الإرسال"
    public function create(User $user, array $data): Order
    {
        try {
            return DB::transaction(function () use ($user, $data) {
                $items = array_values($data['items']);
                $books = Book::whereIn('id', array_column($items, 'book_id'))->get()->keyBy('id');

                $errors = [];
                foreach ($items as $index => $item) {
                    $book = $books->get($item['book_id']);

                    if ($book === null) {
                        $errors["items.$index.book_id"] = 'One of the selected books does not exist';
                    } elseif ($book->quantity < $item['quantity']) {
                        $errors["items.$index.quantity"] = "Only {$book->quantity} copies of \"{$book->title}\" are available";
                    }
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $order = new Order([
                    'user_id' => $user->id,
                    'payment_method' => ($data['payment_method'] ?? 'cash') === 'sham_cash' ? PaymentMethod::ShamCash : PaymentMethod::Cash,
                    'delivery_location' => $data['delivery_location'],
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ]);
                // status و payment_status غير قابلين للتعبئة الجماعية عمداً، فنضبطهما بكود صريح
                $order->forceFill([
                    'status' => OrderStatus::Preparing,
                    'payment_status' => PaymentStatus::Unpaid,
                    'transaction_reference' => $data['transaction_reference'] ?? null,
                ])->save();

                foreach ($items as $item) {
                    $order->items()->create([
                        'book_id' => $item['book_id'],
                        'quantity' => $item['quantity'],
                        'return_date' => $item['return_date'],
                        'price_at_order' => $books[$item['book_id']]->price,
                    ]);
                }

                return $order->load('items.book');
            });
        } catch (UniqueConstraintViolationException $e) {
            // طلبان بنفس الرمز بنفس اللحظة: قيد unique بالقاعدة يرفض الثاني
            if (! str_contains($e->getMessage(), 'transaction_reference')) {
                throw $e;
            }

            throw ValidationException::withMessages([
                'transaction_reference' => 'This transaction reference has already been used',
            ]);
        }
    }

    // طلبات مستعير واحد، الأحدث أولاً (يخدم الفهرس user_id, created_at)
    public function paginateForUser(User $user, int $limit): LengthAwarePaginator
    {
        return Order::where('user_id', $user->id)
            ->where('status', '!=', OrderStatus::Returned->value)
            ->with('items.book')
            ->latest()
            ->orderByDesc('id')
            ->paginate($limit);
    }

    // كل الطلبات لصاحب المكتبة مع فلتر اختياري على الحالة (يخدم الفهرس status, created_at)
    public function paginateForAdmin(?OrderStatus $status, int $limit): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user', 'items.book'])
            ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value])
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->latest()
            ->orderByDesc('id')
            ->paginate($limit);
    }

    // الانتقالات المسموحة (للأمام فقط): قيد التحضير ← تم الإرسال ← مستلمة
    //   صاحب المكتبة: الانتقالان
    //   المستعير: فقط "تم الإرسال ← مستلمة" (تأكيد أنه استلم كتبه)، وإلا استطاع خصم المخزون بنفسه
    // عند الوصول إلى "تم الإرسال" يُخصم المخزون بنفس الـ Transaction
    public function changeStatus(Order $order, OrderStatus $target, bool $asAdmin): Order
    {
        if (! $asAdmin && $target !== OrderStatus::Received) {
            abort(403, 'This action is unauthorized');
        }

        return DB::transaction(function () use ($order, $target, $asAdmin) {
            // نقفل صف الطلبية ونقرأ حالتها من القاعدة (لا من الكائن القديم)
            // فلو ضغط المالك الزر مرتين معاً ينجح الأول فقط، ولا يُخصم المخزون مرتين
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            $allowed = match ($locked->status) {
                OrderStatus::Preparing => $asAdmin
                    ? [OrderStatus::Shipped, OrderStatus::Cancelled]
                    : [OrderStatus::Shipped],
                OrderStatus::Shipped => [OrderStatus::Received],
                OrderStatus::Received => $asAdmin ? [OrderStatus::Returned] : [],
                default => [],
            };

            if (! in_array($target, $allowed, true)) {
                abort(409, "Cannot change the order status from {$locked->status->key()} to {$target->key()}");
            }

            if ($target === OrderStatus::Shipped) {
                $this->deductStock($locked);
                $locked->shipped_at = now();
            } elseif ($target === OrderStatus::Returned) {
                $this->restoreStock($locked);
            }

            $locked->status = $target;
            $locked->save();

            return $locked->load('items.book');
        });
    }

    // صاحب المكتبة يحدد مدفوع/غير مدفوع/مرفوض. وقت الدفع يُسجَّل فقط عند "مدفوع"
    public function changePaymentStatus(Order $order, PaymentStatus $target): Order
    {
        return DB::transaction(function () use ($order, $target) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($target === PaymentStatus::Rejected) {
                if (in_array($locked->status, [OrderStatus::Shipped, OrderStatus::Received], true)) {
                    $this->restoreStock($locked);
                }

                if ($locked->status !== OrderStatus::Returned) {
                    $locked->status = OrderStatus::Cancelled;
                }
            }

            $locked->payment_status = $target;
            $locked->paid_at = $target === PaymentStatus::Paid ? now() : null;
            $locked->save();

            return $locked->load('items.book');
        });
    }

    // يُستدعى داخل Transaction تغيير الحالة فقط
    // نقفل صفوف الكتب مرتبة بالـ id دائماً: ترتيب ثابت يمنع الـ deadlock بين طلبيتين تتشاركان كتباً
    // withTrashed: كتاب حُذف (soft) بعد الطلب يبقى مخزونه محسوباً
    private function deductStock(Order $order): void
    {
        $order->loadMissing('items');

        $books = Book::withTrashed()
            ->whereIn('id', $order->items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // نتحقق من كل البنود أولاً، ثم نخصم: لا يُخصم نصف الطلبية ثم يفشل الباقي
        foreach ($order->items as $item) {
            $book = $books[$item->book_id];

            if ($book->quantity < $item->quantity) {
                abort(409, "Insufficient stock for \"{$book->title}\": {$book->quantity} available, {$item->quantity} required");
            }
        }

        foreach ($order->items as $item) {
            $books[$item->book_id]->decrement('quantity', $item->quantity);
        }
    }

    // يُستدعى داخل Transaction بعد تحقق انتقال مسموح خُصم فيه المخزون
    private function restoreStock(Order $order): void
    {
        $order->loadMissing('items');

        $books = Book::withTrashed()
            ->whereIn('id', $order->items->pluck('book_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($order->items as $item) {
            $books[$item->book_id]->increment('quantity', $item->quantity);
        }
    }
}
