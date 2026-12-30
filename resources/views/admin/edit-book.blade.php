<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book</title>
    <style>
        * { box-sizing: border-box; } body { margin: 0; background: #f3f6fa; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .layout { display: flex; min-height: 100vh; } .sidebar { width: 245px; background: #0f172a; color: #cbd5e1; padding: 20px 14px; }
        .brand { color: #fff; font-size: 18px; font-weight: 700; padding: 6px 10px 24px; border-bottom: 1px solid rgba(255,255,255,.08); }
        .nav { display: block; margin-top: 6px; padding: 10px 12px; color: #cbd5e1; text-decoration: none; border-radius: 8px; }
        .nav.active, .nav:hover { background: #2563eb; color: #fff; } .main { flex: 1; } .header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 18px 28px; }
        .header h1 { margin: 0; font-size: 20px; } .content { padding: 24px 28px; } .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; } .field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        input, textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; background: #fff; } textarea { min-height: 120px; }
        .categories { display: flex; flex-wrap: wrap; gap: 10px; } .category { display: flex; align-items: center; gap: 6px; }
        .actions { display: flex; gap: 10px; margin-top: 16px; } button, .button { height: 40px; border: 0; border-radius: 8px; padding: 0 16px; background: #2563eb; color: #fff; text-decoration: none; display: inline-flex; align-items: center; }
        .button-secondary { background: #e2e8f0; color: #334155; } .error { color: #dc2626; font-size: 12px; }
        @media (max-width: 768px) { .layout { flex-direction: column; } .sidebar { width: 100%; } .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="brand">📚 Library Admin</div>
        <a class="nav active" href="{{ route('admin.dashboard') }}">Available Books</a>
        <a class="nav" href="{{ route('admin.books.create') }}">Add New Book</a>
        <a class="nav" href="{{ route('admin.orders.index') }}">Borrowing Orders</a>
        <a class="nav" href="{{ route('admin.wallets') }}">Payments &amp; Wallets</a>
        <a class="nav" href="{{ route('admin.reports') }}">Reports</a>
    </aside>
    <main class="main">
        <header class="header"><h1>Edit Book</h1></header>
        <div class="content">
            <form class="card" method="POST" action="{{ route('admin.books.update', $book->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="grid">
                    <div>
                        <div class="field"><label>Title</label><input name="title" value="{{ old('title', $book->title) }}" required>@error('title')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label>Author</label><input name="author" value="{{ old('author', $book->author) }}" required>@error('author')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label>Price</label><input type="number" name="price" min="0" step="0.01" value="{{ old('price', $book->price) }}" required></div>
                        <div class="field"><label>Quantity</label><input type="number" name="quantity" min="0" step="1" value="{{ old('quantity', $book->quantity) }}" required></div>
                        <div class="field"><label>Image (optional)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
                    </div>
                    <div>
                        <div class="field"><label>Description</label><textarea name="description" required>{{ old('description', $book->description) }}</textarea></div>
                        <div class="field">
                            <label>Categories</label>
                            <div class="categories">
                                @foreach($categories as $category)
                                    <label class="category"><input type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, old('category_ids', $book->categories->pluck('id')->all())))>{{ $category->name }}</label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <button type="submit">Save changes</button>
                    <a class="button button-secondary" href="{{ route('admin.dashboard') }}">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</div>
</body>
</html>
