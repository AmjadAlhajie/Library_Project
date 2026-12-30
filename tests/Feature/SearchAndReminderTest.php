<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\BookSeeder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SearchAndReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_book_seeder_uses_the_supplied_cover_paths(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(BookSeeder::class);

        foreach ([
            'Programming Dart' => 'programming_dart.jpg',
            'The Design of Everyday Things' => 'design_of_everyday_things.jpg',
            'Atomic Habits' => 'atomic_habits.jpg',
            'Deep Work' => 'deep_work.jpg',
            'The 7 Habits of Highly Effective People' => 'seven_habits.jpg',
        ] as $title => $image) {
            $this->assertDatabaseHas('books', [
                'title' => $title,
                'image' => 'books_photos/' . $image,
            ]);
        }
    }

    public function test_search_supports_title_author_category_and_id(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Search Customer',
            'phone' => '0911111111',
            'email' => 'search@example.com',
            'password' => bcrypt('password123'),
        ]);

        $category = Category::create(['name' => 'Programming']);
        $book = Book::create([
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'description' => 'Clean software design',
            'price' => 20,
            'quantity' => 4,
        ]);
        $book->categories()->attach($category->id);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/books/search?q=Clean')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Clean Code']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/books/search?q=Robert')
            ->assertOk()
            ->assertJsonFragment(['author' => 'Robert C. Martin']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/books/search?category=Programming')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Programming']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/books/search?id=' . $book->id)
            ->assertOk()
            ->assertJsonFragment(['id' => $book->id]);
    }

    public function test_return_reminder_command_creates_one_in_app_notification(): void
    {
        $user = User::create([
            'name' => 'Reminder Customer',
            'phone' => '0922222222',
            'email' => 'reminder@example.com',
            'password' => bcrypt('password123'),
        ]);
        $cart = $user->cart()->create();
        $book = Book::create([
            'title' => 'Reminder Book',
            'author' => 'Test Author',
            'description' => 'Test description',
            'price' => 10,
            'quantity' => 3,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'total_price' => 10,
            'borrowing_status' => 'sent',
            'payment_status' => 'pending',
        ]);
        $order->books()->attach($book->id, [
            'quantity' => 1,
            'return_date' => today()->toDateString(),
            'price' => 10,
        ]);

        $this->artisan('library:send-return-reminders')
            ->assertSuccessful();
        $this->artisan('library:send-return-reminders')
            ->assertSuccessful();

        $this->assertDatabaseCount('notifications', 1);
    }
}
