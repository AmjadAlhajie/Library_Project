<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #{{ $order->id }}</title>
    <style>
        * { box-sizing: border-box; } body { margin: 0; background: #f3f6fa; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .layout { display: flex; min-height: 100vh; } .sidebar { width: 245px; background: #0f172a; color: #cbd5e1; padding: 20px 14px; }
        .brand { color: #fff; font-size: 18px; font-weight: 700; padding: 6px 10px 24px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .nav { display: block; margin-top: 6px; padding: 10px 12px; color: #cbd5e1; text-decoration: none; border-radius: 8px; }
        .nav.active, .nav:hover { background: #2563eb; color: #fff; } .main { flex: 1; } .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 18px 28px; }
        .header h1 { margin: 0; font-size: 20px; } .content { padding: 24px 28px; } .grid { display: grid; grid-template-columns: 1fr 340px; gap: 16px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; } table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #eef2f7; text-align: left; } th { color: #64748b; }
        label { display: block; margin: 10px 0 5px; font-weight: 600; } select { width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; }
        button { width: 100%; margin-top: 12px; height: 40px; border: 0; border-radius: 8px; background: #2563eb; color: #fff; cursor: pointer; }
        .alert-success { background: #dcfce7; color: #166534; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 8px; margin-bottom: 12px; }
        @media (max-width: 900px) { .layout { flex-direction: column; } .sidebar { width: 100%; } .grid { grid-template-columns: 1fr; } }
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
        <header class="header"><h1>Order #{{ $order->id }}</h1></header>
        <div class="content">
            @if(session('success')) <div class="alert-success">{{ session('success') }}</div> @endif
            @if($errors->any()) <div class="alert-error">{{ $errors->first() }}</div> @endif
            <div class="grid">
                <div class="card">
                    <h2>Customer</h2>
                    <p><strong>Name:</strong> {{ $order->user->name ?? '-' }}</p>
                    <p><strong>Phone:</strong> {{ $order->user->phone ?? '-' }}</p>
                    <p><strong>Email:</strong> {{ $order->user->email ?? '-' }}</p>
                    <p><strong>Request date:</strong> {{ $order->created_at?->format('Y-m-d H:i') }}</p>

                    <h2>Books</h2>
                    <table>
                        <thead><tr><th>Book</th><th>Quantity</th><th>Return date</th><th>Price</th></tr></thead>
                        <tbody>
                        @foreach($order->books as $book)
                            <tr>
                                <td>{{ $book->title }}<br><small>ID: {{ $book->id }} · {{ $book->author }}</small></td>
                                <td>{{ $book->pivot->quantity }}</td>
                                <td>{{ $book->pivot->return_date }}</td>
                                <td>${{ number_format((float) $book->pivot->price, 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card">
                    <h2>Update status</h2>
                    <form method="POST" action="{{ route('admin.orders.update', $order->id) }}">
                        @csrf
                        @method('PUT')
                        <label for="borrowing_status">Borrowing status</label>
                        <select id="borrowing_status" name="borrowing_status">
                            @foreach(['preparing' => 'Preparing', 'sent' => 'Sent', 'received' => 'Received'] as $value => $label)
                                <option value="{{ $value }}" @selected($order->borrowing_status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="payment_status">Payment status</label>
                        <select id="payment_status" name="payment_status">
                            <option value="pending" @selected($order->payment_status === 'pending')>Unpaid</option>
                            <option value="paid" @selected($order->payment_status === 'paid')>Paid</option>
                        </select>
                        <button type="submit">Save changes</button>
                    </form>
                    <p><strong>Total:</strong> ${{ number_format((float) $order->total_price, 2) }}</p>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
