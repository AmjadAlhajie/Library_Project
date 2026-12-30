<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowing Orders</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6fa; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: 245px; background: #0f172a; color: #cbd5e1; padding: 20px 14px; }
        .brand { color: #fff; font-size: 18px; font-weight: 700; padding: 6px 10px 24px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .nav { display: block; margin-top: 6px; padding: 10px 12px; color: #cbd5e1; text-decoration: none; border-radius: 8px; }
        .nav.active, .nav:hover { background: #2563eb; color: #fff; }
        .main { flex: 1; min-width: 0; }
        .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 18px 28px; }
        .header h1 { margin: 0; font-size: 20px; }
        .content { padding: 24px 28px; }
        .filters { display: flex; gap: 10px; align-items: end; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; margin-bottom: 16px; }
        .field { display: flex; flex-direction: column; gap: 5px; }
        .field.search { flex: 1; }
        input, select { height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; background: #fff; }
        button, .button { height: 38px; border: 0; border-radius: 8px; background: #2563eb; color: #fff; padding: 0 14px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
        .table-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; border-bottom: 1px solid #eef2f7; text-align: left; white-space: nowrap; }
        th { background: #f8fafc; color: #64748b; font-size: 12px; text-transform: uppercase; }
        .status { display: inline-block; border-radius: 999px; padding: 4px 8px; background: #e0f2fe; color: #0369a1; font-size: 12px; }
        .pagination { margin-top: 14px; }
        @media (max-width: 768px) { .layout { flex-direction: column; } .sidebar { width: 100%; } .filters { flex-wrap: wrap; } }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">📚 Library Admin</div>
        <a class="nav" href="{{ route('admin.dashboard') }}">Available Books</a>
        <a class="nav" href="{{ route('admin.books.create') }}">Add New Book</a>
        <a class="nav active" href="{{ route('admin.orders.index') }}">Borrowing Orders</a>
        <a class="nav" href="{{ route('admin.wallets') }}">Payments &amp; Wallets</a>
        <a class="nav" href="{{ route('admin.reports') }}">Reports</a>
    </aside>
    <main class="main">
        <header class="header"><h1>Borrowing Orders</h1></header>
        <div class="content">
            <form class="filters" method="GET" action="{{ route('admin.orders.index') }}">
                <div class="field search">
                    <label>Search</label>
                    <input name="search" value="{{ request('search') }}" placeholder="Order, customer, phone or book">
                </div>
                <div class="field">
                    <label>Borrowing status</label>
                    <select name="borrowing_status">
                        <option value="">All</option>
                        @foreach(['preparing' => 'Preparing', 'sent' => 'Sent', 'received' => 'Received'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('borrowing_status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Payment status</label>
                    <select name="payment_status">
                        <option value="">All</option>
                        <option value="pending" @selected(request('payment_status') === 'pending')>Unpaid</option>
                        <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                    </select>
                </div>
                <button type="submit">Filter</button>
                <a class="button" href="{{ route('admin.orders.index') }}">Clear</a>
            </form>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Request date</th>
                            <th>Books</th>
                            <th>Borrowing</th>
                            <th>Payment</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>#{{ $order->id }}</td>
                            <td>{{ $order->user->name ?? '-' }}</td>
                            <td>{{ $order->user->phone ?? '-' }}</td>
                            <td>{{ $order->created_at?->format('Y-m-d') }}</td>
                            <td>{{ $order->books->sum('pivot.quantity') }}</td>
                            <td><span class="status">{{ ucfirst($order->borrowing_status) }}</span></td>
                            <td><span class="status">{{ $order->payment_status === 'paid' ? 'Paid' : 'Unpaid' }}</span></td>
                            <td><a class="button" href="{{ route('admin.orders.show', $order->id) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" style="text-align:center;padding:32px;color:#64748b;">No borrowing orders found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="pagination">{{ $orders->links() }}</div>
        </div>
    </main>
</div>
</body>
</html>
