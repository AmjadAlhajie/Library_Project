<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function storeBook(StoreBookRequest $request)
    {
        $data = $request->validated();
        $categoryIds = $data['category_ids'];
        unset($data['category_ids']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('books_photos', 'public');
        }

        $book = Book::create($data);
        $book->categories()->syncWithoutDetaching($categoryIds);

        User::query()->select('id')->chunkById(100, function ($users) use ($book) {
            foreach ($users as $user) {
                $user->notify(new SystemNotification(
                    title: 'New book added',
                    body: $book->title . ' was added to the library.',
                    data: [
                        'type' => 'new_book',
                        'book_id' => (string) $book->id,
                    ],
                ));
            }
        });

        return redirect()->route('admin.dashboard')->with('success', 'Book added successfully.');
    }

    public function getBooksByCategory(int $id)
    {
        $category = Category::findOrFail($id);

        $books = $category->books()->where('quantity', '>', 0)->get();

        return response()->json([
            'category' => $category->name,
            'books'    => $books,
        ], 200);
    }

    public function getBookByTitle(string $title)
    {
        $books = Book::with('categories')->where('title', 'like', "%{$title}%")->get();

        if ($books->isEmpty()) {
            return response()->json([
                'message' => 'book was not found',
            ], 404);
        }

        return response()->json([
            'books' => $books,
        ], 200);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'author' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'id' => 'nullable|integer|min:1',
        ]);

        $query = Book::with('categories');

        if (!empty($validated['id'])) {
            $query->whereKey((int) $validated['id']);
        }

        if (!empty($validated['q'])) {
            $term = trim($validated['q']);
            $query->where(function ($builder) use ($term) {
                $builder->where('title', 'like', "%{$term}%")
                    ->orWhere('author', 'like', "%{$term}%")
                    ->orWhere('id', $term)
                    ->orWhereHas('categories', function ($categoryQuery) use ($term) {
                        $categoryQuery->where('name', 'like', "%{$term}%");
                    });
            });
        }

        if (!empty($validated['title'])) {
            $query->where('title', 'like', '%' . trim($validated['title']) . '%');
        }

        if (!empty($validated['author'])) {
            $query->where('author', 'like', '%' . trim($validated['author']) . '%');
        }

        if (!empty($validated['category'])) {
            $query->whereHas('categories', function ($categoryQuery) use ($validated) {
                $categoryQuery->where('name', 'like', '%' . trim($validated['category']) . '%');
            });
        }

        return response()->json([
            'books' => $query->orderBy('title')->get(),
        ], 200);
    }

    public function getAllBooks()
    {

        $books = Book::with('categories')->get();
        return response()->json([
            'books' => $books
        ], 200);
    }

    public function show(int $id)
    {
        $book = Book::with('categories')->find($id);

        if (!$book) {
            return response()->json([
                'message' => 'book was not found',
            ], 404);
        }

        return response()->json([
            'book' => $book,
        ], 200);
    }

    public function editBook(Request $request,$book_id)
    {
        $validated_data = $request->validate([
            'title' => 'nullable|string|max:100',
            'author' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'price' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|integer|min:0',
        ]);

        $book = Book::findOrFail($book_id);

        if($request->hasFile('image'))
        {
            $validated_data['image'] = $request->file('image')->store('books_photos', 'public');

            if($book->image)
            {       
                Storage::disk('public')->delete($book->image);
            }

            $book->image = $validated_data['image'];
        }
        
        $book->fill($validated_data);

        $book->save();
        $categoryIds = $request->input('category_ids');
        if (is_array($categoryIds)) {
            $book->categories()->sync($categoryIds);
        }

        if (!$request->expectsJson()) {
            return redirect()->route('admin.dashboard')->with('success', 'Book updated successfully.');
        }
        return response()->json([
            'message' => 'Book updated successfully.',
            'book' => $book
        ], 200);
    }

    public function destroy($book_id)
    {
        $book = Book::with('categories')->findOrFail($book_id);
        
        $book->delete();

        if (!request()->expectsJson()) {
            return redirect()->route('admin.dashboard')->with('success', 'Book deleted successfully.');
        }
        return response()->json([
            'message' => 'Book deleted successfully'
        ], 200);
    }
}
