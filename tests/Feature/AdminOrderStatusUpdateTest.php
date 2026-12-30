<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOrderStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_an_order_while_payment_remains_unpaid(): void
    {
        Bus::fake();
        Notification::fake();
        [$admin, $user, $order] = $this->createOrder();

        $response = $this->actingAs($admin, 'admin')
            ->put(route('admin.orders.update', $order), [
                'borrowing_status' => 'sent',
                'payment_status' => 'pending',
            ]);

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'borrowing_status' => 'sent',
            'payment_status' => 'pending',
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $order->books()->first()->id,
            'quantity' => 4,
        ]);
        Notification::assertSentTo($user, SystemNotification::class);
    }

    public function test_admin_can_independently_mark_payment_paid_when_confirmed(): void
    {
        Bus::fake();
        Notification::fake();
        [$admin, $user, $order] = $this->createOrder();

        $response = $this->actingAs($admin, 'admin')
            ->put(route('admin.orders.update', $order), [
                'borrowing_status' => 'preparing',
                'payment_status' => 'paid',
            ]);

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'borrowing_status' => 'preparing',
            'payment_status' => 'paid',
        ]);
        Notification::assertSentTo($user, SystemNotification::class);
    }

    public function test_admin_cannot_revert_paid_payment_to_unpaid(): void
    {
        [$admin, , $order] = $this->createOrder(paymentStatus: 'paid');

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->put(route('admin.orders.update', $order), [
                'borrowing_status' => 'preparing',
                'payment_status' => 'pending',
            ]);

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHasErrors('payment_status');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'borrowing_status' => 'preparing',
            'payment_status' => 'paid',
        ]);
    }

    public function test_unchanged_order_statuses_succeed_without_duplicate_notifications(): void
    {
        Bus::fake();
        Notification::fake();
        [$admin, , $order] = $this->createOrder();
        $updatedAt = $order->updated_at;

        $response = $this->actingAs($admin, 'admin')
            ->put(route('admin.orders.update', $order), [
                'borrowing_status' => 'preparing',
                'payment_status' => 'pending',
            ]);

        $response->assertRedirect(route('admin.orders.show', $order));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'borrowing_status' => 'preparing',
            'payment_status' => 'pending',
        ]);
        $this->assertEquals($updatedAt, $order->fresh()->updated_at);
        Notification::assertNothingSent();
        Bus::assertNothingDispatched();
    }

    private function createOrder(string $paymentStatus = 'pending'): array
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'phone' => '0999000001',
            'password' => 'password123',
        ]);
        $user = User::create([
            'name' => 'Test Customer',
            'phone' => '0999000002',
            'email' => 'status-test@example.com',
            'password' => 'password123',
        ]);
        $book = Book::create([
            'title' => 'Status Test Book',
            'author' => 'Test Author',
            'description' => 'A book for order status tests.',
            'price' => 10,
            'quantity' => 5,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => 10,
            'borrowing_status' => 'preparing',
            'payment_status' => $paymentStatus,
        ]);
        $order->books()->attach($book->id, [
            'quantity' => 1,
            'return_date' => today()->addDays(7)->toDateString(),
            'price' => 10,
        ]);

        return [$admin, $user, $order];
    }
}
