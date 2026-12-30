<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InAppNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_list_notifications_and_mark_individual_or_all_read(): void
    {
        $user = $this->createUser('0911111111');
        $otherUser = $this->createUser('0911111112');
        $user->notify(new SystemNotification('First', 'First notice.'));
        $user->notify(new SystemNotification('Second', 'Second notice.'));
        $otherUser->notify(new SystemNotification('Private', 'Other user notice.'));
        $notification = $user->notifications()->oldest()->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJson(['unread_count' => 2]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/notifications/' . $notification->id . '/read')
            ->assertOk();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJson(['unread_count' => 1]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJson(['updated_count' => 1]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJson(['unread_count' => 0]);

        $this->actingAs($otherUser, 'sanctum')
            ->postJson('/api/notifications/' . $notification->id . '/read')
            ->assertNotFound();
    }

    public function test_new_book_creation_stores_an_in_app_notification_for_customers(): void
    {
        $admin = Admin::create([
            'name' => 'Reports Admin',
            'phone' => '0999000001',
            'password' => 'password123',
        ]);
        $user = $this->createUser('0911111113');
        $category = Category::create(['name' => 'History']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.books.store'), [
                'title' => 'A Newly Added Book',
                'author' => 'Library Author',
                'description' => 'A new title for notification testing.',
                'price' => 12.50,
                'quantity' => 4,
                'category_ids' => [$category->id],
            ])
            ->assertRedirect(route('admin.dashboard'));

        $notification = $user->notifications()->firstOrFail();
        $data = $notification->data;

        $this->assertSame(SystemNotification::class, $notification->type);
        $this->assertSame('new_book', $data['data']['type']);
        $this->assertSame('1', $data['data']['book_id']);
    }

    private function createUser(string $phone): User
    {
        return User::create([
            'name' => 'Notification Customer',
            'phone' => $phone,
            'email' => $phone . '@example.com',
            'password' => 'password123',
        ]);
    }
}
