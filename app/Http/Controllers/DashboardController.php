<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;

class DashboardController extends Controller
{
    public function index()
    {
        $books = Book::with('categories')->latest()->get();
        $categories = Category::orderBy('name')->get();
        $preparingOrdersCount = \App\Models\Order::where('borrowing_status', 'preparing')->count();
        return view('admin.dashboard', compact('books', 'categories', 'preparingOrdersCount'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.add-book', compact('categories'));
    }

    public function editBook(int $id)
    {
        $book = Book::with('categories')->findOrFail($id);
        $categories = Category::orderBy('name')->get();
        return view('admin.edit-book', compact('book', 'categories'));
    }
}
