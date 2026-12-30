<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function borrowingStatistics(Request $request)
    {
        $filters = $this->validateReportRange($request);
        $orders = $this->ordersInRange($filters);

        return response()->json([
            'report' => 'borrowing_statistics',
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
            'orders_count' => $orders->count(),
            'books_borrowed_count' => $orders->sum(
                fn (Order $order) => $order->books->sum('pivot.quantity')
            ),
            'unique_borrowers' => $orders->pluck('user_id')->unique()->count(),
            'borrowing_status_counts' => [
                'preparing' => $orders->where('borrowing_status', 'preparing')->count(),
                'sent' => $orders->where('borrowing_status', 'sent')->count(),
                'received' => $orders->where('borrowing_status', 'received')->count(),
            ],
        ], 200);
    }

    public function mostBorrowedBooks(Request $request)
    {
        $filters = $this->validateReportRange($request);
        $orders = $this->ordersInRange($filters);
        $limit = $request->validate([
            'limit' => 'sometimes|integer|min:1|max:100',
        ])['limit'] ?? 10;
        $totals = [];

        foreach ($orders as $order) {
            foreach ($order->books as $book) {
                $totals[$book->id] ??= [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'quantity_borrowed' => 0,
                ];
                $totals[$book->id]['quantity_borrowed'] += (int) $book->pivot->quantity;
            }
        }

        $books = collect($totals)
            ->sortByDesc('quantity_borrowed')
            ->take((int) $limit)
            ->values();

        return response()->json([
            'report' => 'most_borrowed_books',
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
            'books' => $books,
        ], 200);
    }

    public function revenueAndPayments(Request $request)
    {
        $filters = $this->validateReportRange($request);
        $orders = $this->ordersInRange($filters);
        $paid = $orders->where('payment_status', 'paid');

        return response()->json([
            'report' => 'revenue_and_payment_status',
            'start_date' => $filters['start_date'] ?? null,
            'end_date' => $filters['end_date'] ?? null,
            'paid_orders_count' => $paid->count(),
            'pending_orders_count' => $orders->where('payment_status', 'pending')->count(),
            'paid_revenue' => (float) $paid->sum('total_price'),
            'pending_revenue' => (float) $orders->where('payment_status', 'pending')->sum('total_price'),
        ], 200);
    }

    private function validateReportRange(Request $request): array
    {
        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            return [];
        }

        return $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
    }

    private function ordersInRange(array $filters)
    {
        $query = Order::with('books');
        if (isset($filters['start_date'], $filters['end_date'])) {
            $query->whereBetween('created_at', [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay(),
            ]);
        }
        return $query->get();
    }
    public function index(Request $request)
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $reportReady = false;
        $ordersCount = 0;
        $booksBorrowedCount = 0;
        $totalRevenue = 0;
        $uniqueBorrowers = 0;
        $statusCounts = [
            'preparing' => 0,
            'sent'      => 0,
            'received'  => 0,
        ];
        $paymentCounts = [
            'paid'    => 0,
            'pending' => 0,
        ];
        $topBooks = collect();

        if ($request->filled('start_date') || $request->filled('end_date')) {
            $validated = $request->validate([
                'start_date' => 'required|date',
                'end_date'   => 'required|date|after_or_equal:start_date',
            ]);

            $startDate = $validated['start_date'];
            $endDate = $validated['end_date'];

            $orders = Order::with('books')
                ->whereBetween('created_at', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay(),
                ])
                ->get();

            $ordersCount = $orders->count();
            $booksBorrowedCount = $orders->sum(
                fn (Order $order) => $order->books->sum('pivot.quantity')
            );
            $totalRevenue = $orders->sum('total_price');
            $uniqueBorrowers = $orders->pluck('user_id')->unique()->count();

            $statusCounts = [
                'preparing' => $orders->where('borrowing_status', 'preparing')->count(),
                'sent'      => $orders->where('borrowing_status', 'sent')->count(),
                'received'  => $orders->where('borrowing_status', 'received')->count(),
            ];

            $paymentCounts = [
                'paid'    => $orders->where('payment_status', 'paid')->count(),
                'pending' => $orders->where('payment_status', 'pending')->count(),
            ];

            $bookTotals = [];
            foreach ($orders as $order) {
                foreach ($order->books as $book) {
                    if (!isset($bookTotals[$book->id])) {
                        $bookTotals[$book->id] = [
                            'title'    => $book->title,
                            'quantity' => 0,
                        ];
                    }
                    $bookTotals[$book->id]['quantity'] += (int) $book->pivot->quantity;
                }
            }

            $topBooks = collect($bookTotals)
                ->sortByDesc('quantity')
                ->take(5)
                ->values();

            $reportReady = true;
        }

        return view('admin.reports', compact(
            'startDate',
            'endDate',
            'reportReady',
            'ordersCount',
            'booksBorrowedCount',
            'totalRevenue',
            'uniqueBorrowers',
            'statusCounts',
            'paymentCounts',
            'topBooks'
        ));
    }
}
