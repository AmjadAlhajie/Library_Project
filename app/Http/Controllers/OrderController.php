<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Notifications\SystemNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function adminIndex(Request $request)
    {
        $query = Order::with(['user:id,name,phone,email', 'books']);

        if ($request->filled('search')) {
            $search = trim((string) $request->string('search'));
            $query->where(function ($builder) use ($search) {
                $builder->whereKey($search)
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('books', function ($bookQuery) use ($search) {
                        $bookQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('borrowing_status')) {
            $query->where('borrowing_status', $request->string('borrowing_status')->toString());
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->string('payment_status')->toString());
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders', compact('orders'));
    }

    public function adminShow(int $id)
    {
        $order = Order::with(['user:id,name,phone,email', 'books'])->findOrFail($id);
        return view('admin.order-details', compact('order'));
    }

    public function adminUpdate(Request $request, int $id)
    {
        $validated = $request->validate([
            'borrowing_status' => 'sometimes|in:preparing,sent,received',
            'payment_status' => 'sometimes|in:pending,paid',
        ]);

        if (empty($validated)) {
            return back()->withErrors(['status' => 'Please select a status to update.']);
        }

        $response = $this->updateOrderStatus($request, $id);
        $data = $response->getData(true);
        if ($response->getStatusCode() !== 200) {
            $message = $data['message'] ?? 'The order status could not be updated.';
            return back()->withErrors(['status' => $message]);
        }

        return redirect()
            ->route('admin.orders.show', $id)
            ->with('success', 'Borrowing order updated successfully.');
    }

    public function getUserOrders()
    {
        /** @var User $user */
        $user = Auth::user();
        $orders = $user->orders()->with('books')->latest()->get();

        return response()->json([
            'orders' => $orders,
        ], 200);
    }

    public function confirmOrder(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $cart = $user->cart;

        if (!$cart) {
            return response()->json([
                'message' => 'Cart was not found!',
            ], 404);
        }

        $order = DB::transaction(function () use ($user, $cart) {
            $order_books = $cart->books()->lockForUpdate()->get();

            if ($order_books->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Cart is empty!',
                ]);
            }

            $total_price = 0;

            foreach ($order_books as $book) {
                if ($book->quantity < $book->pivot->quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => "The requested quantity is not available for book: {$book->title}",
                    ]);
                }

                if (!$book->pivot->return_date) {
                    throw ValidationException::withMessages([
                        'return_date' => "Please set a return date for book: {$book->title}",
                    ]);
                }

                $return_date = Carbon::parse($book->pivot->return_date)->toDateString();

                if ($return_date <= today()->toDateString() || $return_date > today()->addDays(30)->toDateString()) {
                    throw ValidationException::withMessages([
                        'return_date' => "Invalid return date for book: {$book->title}",
                    ]);
                }

                $total_price += $book->price * $book->pivot->quantity;
            }

            $order = Order::create([
                'user_id'          => $user->id,
                'total_price'      => $total_price,
                'borrowing_status' => 'preparing',
                'payment_status'   => 'pending',
            ]);

            foreach ($order_books as $book) {
                $order->books()->attach($book->id, [
                    'quantity'    => $book->pivot->quantity,
                    'return_date' => $book->pivot->return_date,
                    'price'       => $book->price,
                ]);
            }

            $cart->books()->detach();

            return $order;
        });

        $user_title = 'Order Confirmed';

        if ($order->payment_status === 'paid') 
        {
            $user_body = 'Your order #' . $order->id .
                ' is now being processed. Payment completed successfully.';

            $type = 'order_confirmed_paid';
        } 
        
        else 
        {
            $user_body = 'Your order #' . $order->id .
                ' is now being processed. Payment is pending.';

            $type = 'order_confirmed_pending';
        }

        $data = [
            'order_id' => (string) $order->id,
            'type' => $type,
        ];

        $user->notify(new SystemNotification(
            title: $user_title,
            body: $user_body,
            data: $data
        ));

        $admin = Admin::first();

        if($admin)
        {
            $title = 'New Borrow Order';
            $body = 'You have received a new order #' . $order->id . '. Please start preparing the items.';
            $admin_data = [
                'order_id' => (string) $order->id,
                'type' => 'new_order'
            ];

            $admin->notify(new SystemNotification(
                title: $title,
                body: $body,
                data: $admin_data
            ));

        }

        return response()->json($order->load('books'), 200);
    }

    public function getAllOrders()
    {
        $orders = Order::with(['user:id,name,phone', 'books'])->latest()->get();

        return response()->json([
            'orders' => $orders,
        ], 200);
    }

    public function updateOrderStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'borrowing_status' => 'sometimes|in:preparing,sent,received',
            'payment_status'   => 'sometimes|in:pending,paid',
        ]);

        if (empty($validated)) {
            return response()->json([
                'message' => 'Please provide borrowing_status or payment_status.',
            ], 422);
        }

        $result = DB::transaction(function () use ($validated, $id) {
            $order = Order::with('books')->lockForUpdate()->find($id);

            if (!$order) {
                return null;
            }

            $oldStatus = $order->borrowing_status;
            $newStatus = $validated['borrowing_status'] ?? $oldStatus;
            $borrowingStatusChanged = $newStatus !== $oldStatus;

            $oldPaymentStatus = $order->payment_status;
            $newPaymentStatus = $validated['payment_status'] ?? $oldPaymentStatus;
            $paymentStatusChanged = $newPaymentStatus !== $oldPaymentStatus;

            if ($borrowingStatusChanged && $oldStatus === 'preparing' && $newStatus === 'received') {
                throw ValidationException::withMessages([
                    'borrowing_status' => 'Order must be sent before it can be received.',
                ]);
            }

            if ($borrowingStatusChanged && $oldStatus === 'sent' && $newStatus === 'preparing') {
                throw ValidationException::withMessages([
                    'borrowing_status' => 'Cannot revert order to preparing.',
                ]);
            }

            if ($borrowingStatusChanged && $oldStatus === 'received') {
                throw ValidationException::withMessages([
                    'borrowing_status' => 'Cannot change a received order.',
                ]);
            }

            if ($paymentStatusChanged && $oldPaymentStatus === 'paid' && $newPaymentStatus === 'pending') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Cannot revert payment to pending.',
                ]);
            }

            // Deduct stock once when moving from preparing -> sent
            if ($newStatus === 'sent' && $order->borrowing_status === 'preparing') {
                $books = Book::whereIn('id', $order->books->pluck('id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($order->books as $item) {
                    $book = $books->get($item->id);

                    if (!$book || $book->quantity < $item->pivot->quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => "Insufficient stock for book: {$item->title}",
                        ]);
                    }

                    $book->decrement('quantity', $item->pivot->quantity);
                }
            }

            if ($borrowingStatusChanged || $paymentStatusChanged) {
                $order->update($validated);
            }

            return [
                'order' => $order->fresh(['user:id,name,phone', 'books']),
                'borrowing_status_changed' => $borrowingStatusChanged,
                'payment_status_changed' => $paymentStatusChanged,
            ];
        });

        if (!$result) {
            return response()->json([
                'message' => 'Order not found!',
            ], 404);
        }

        $order = $result['order'];

        if ($result['borrowing_status_changed'])
        {
            if($order->borrowing_status === 'sent')
            {
                $user = $order->user;
                $title = 'Order Sent';
                $body = 'Your order #' . $order->id . ' has been sent.';
                $data = [
                    'order_id' => (string) $order->id,
                    'type' => 'order_sent',
                ];

                $user->notify(new SystemNotification(
                    title: $title,
                    body: $body,
                    data: $data
                ));

            }

            if($order->borrowing_status === 'received')
            {
                $user = $order->user;
                $title = 'Order received';
                $body = 'Your order #' . $order->id . ' has been received.';
                $data = [
                    'order_id' => (string) $order->id,
                    'type' => 'order_received',
                ];

                $user->notify(new SystemNotification(
                    title: $title,
                    body: $body,
                    data: $data
                ));

            }
        }

        if ($result['payment_status_changed'])
        {
            if($order->payment_status === 'paid')
            {
                $user = $order->user;
                $title = 'Payment Successful';
                $body = 'Payment for your order #' . $order->id . ' has been completed successfully.';
                $data = [
                    'order_id' => (string) $order->id,
                    'type' => 'payment_paid',
                ];

                $user->notify(new SystemNotification(
                    title: $title,
                    body: $body,
                    data: $data
                ));

            }
        }
        

        return response()->json([
            'message' => 'Order updated successfully',
            'order'   => $order,
        ], 200);
    }

    
}
