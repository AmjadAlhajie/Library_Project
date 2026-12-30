<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendBorrowReturnReminders extends Command
{
    protected $signature = 'library:send-return-reminders';
    protected $description = 'Send return-date reminders for borrowing orders.';

    public function handle(): int
    {
        $today = today()->toDateString();
        $twoDays = today()->addDays(2)->toDateString();

        $items = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->whereIn('order_items.return_date', [$today, $twoDays])
            ->where('orders.borrowing_status', '!=', 'received')
            ->select(
                'order_items.id as item_id',
                'order_items.order_id',
                'order_items.book_id',
                'order_items.return_date',
                'orders.user_id',
                'books.title'
            )
            ->get();

        foreach ($items as $item) {
            $isToday = $item->return_date === $today;
            $reminderType = $isToday ? 'return_due_today' : 'return_due_in_2_days';
            $title = $isToday ? 'Borrowing period ends today' : 'Book return reminder';
            $body = $isToday
                ? 'Your borrowing period ends today. Please return your book.'
                : 'Your borrowed book is due in 2 days. Please remember to return it.';

            $user = User::find($item->user_id);
            if (!$user) {
                continue;
            }

            $alreadySent = $user->notifications()
                ->where('data', 'like', '%"order_id":"' . $item->order_id . '"%')
                ->where('data', 'like', '%"item_id":"' . $item->item_id . '"%')
                ->where('data', 'like', '%"' . $reminderType . '"%')
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $data = [
                'order_id' => (string) $item->order_id,
                'item_id' => (string) $item->item_id,
                'book_id' => (string) $item->book_id,
                'type' => $reminderType,
            ];

            $user->notify(new SystemNotification(
                title: $title,
                body: $body,
                data: $data
            ));

        }

        $this->info('Return reminders processed: ' . $items->count());
        return self::SUCCESS;
    }
}
