<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $books = [
            ['title' => 'Clean Code', 'author' => 'Robert C. Martin', 'category' => 'Programming', 'description' => 'A practical guide to writing clean, readable, maintainable and professional software code.', 'price' => 24.99, 'quantity' => 8, 'image' => 'clean_code.jpg'],
            ['title' => 'The Pragmatic Programmer', 'author' => 'Andrew Hunt and David Thomas', 'category' => 'Programming', 'description' => 'A guide to practical software development, problem solving and professional programming habits.', 'price' => 29.99, 'quantity' => 6, 'image' => 'pragmatic_programmer.jpg'],
            ['title' => 'Design Patterns', 'author' => 'Erich Gamma, Richard Helm, Ralph Johnson and John Vlissides', 'category' => 'Software Engineering', 'description' => 'An introduction to reusable object-oriented software design patterns.', 'price' => 34.99, 'quantity' => 5, 'image' => 'design_patterns.jpg'],
            ['title' => 'Refactoring', 'author' => 'Martin Fowler', 'category' => 'Software Engineering', 'description' => 'A guide to improving existing code structure while preserving its behavior.', 'price' => 32.99, 'quantity' => 5, 'image' => 'refactoring.jpg'],
            ['title' => 'Introduction to Algorithms', 'author' => 'Thomas H. Cormen and others', 'category' => 'Computer Science', 'description' => 'A comprehensive introduction to algorithms and computational problem solving.', 'price' => 39.99, 'quantity' => 7, 'image' => 'introduction_to_algorithms.jpg'],
            ['title' => 'Flutter in Action', 'author' => 'Eric Windmill', 'category' => 'Mobile Development', 'description' => 'An introduction to building mobile applications using Flutter and Dart.', 'price' => 27.99, 'quantity' => 8, 'image' => 'flutter_in_action.jpg'],
            ['title' => 'Programming Dart', 'author' => 'Dart Programming Language Reference', 'category' => 'Programming', 'description' => 'An introductory reference covering Dart syntax, programming concepts and application development.', 'price' => 22.99, 'quantity' => 4, 'image' => 'programming_dart.jpg'],
            ['title' => 'Head First Java', 'author' => 'Kathy Sierra and Bert Bates', 'category' => 'Programming', 'description' => 'A visual introduction to Java programming and object-oriented concepts.', 'price' => 28.99, 'quantity' => 7, 'image' => 'head_first_java.jpg'],
            ['title' => 'Effective Java', 'author' => 'Joshua Bloch', 'category' => 'Programming', 'description' => 'Practical recommendations for writing robust and maintainable Java applications.', 'price' => 31.99, 'quantity' => 6, 'image' => 'effective_java.jpg'],
            ['title' => 'C++ Primer', 'author' => 'Stanley B. Lippman, Josée Lajoie and Barbara E. Moo', 'category' => 'Programming', 'description' => 'A detailed introduction to modern C++ programming.', 'price' => 35.99, 'quantity' => 6, 'image' => 'cpp_primer.jpg'],
            ['title' => 'Computer Networking: A Top-Down Approach', 'author' => 'James Kurose and Keith Ross', 'category' => 'Networks', 'description' => 'An introduction to computer networking concepts and Internet protocols.', 'price' => 36.99, 'quantity' => 5, 'image' => 'computer_networking.jpg'],
            ['title' => 'Network Security Essentials', 'author' => 'William Stallings', 'category' => 'Cyber Security', 'description' => 'An introduction to network security principles and protection mechanisms.', 'price' => 33.99, 'quantity' => 5, 'image' => 'network_security_essentials.jpg'],
            ['title' => 'The Web Application Hacker\'s Handbook', 'author' => 'Dafydd Stuttard and Marcus Pinto', 'category' => 'Cyber Security', 'description' => 'A technical reference to web application security concepts and vulnerabilities.', 'price' => 37.99, 'quantity' => 4, 'image' => 'web_application_hackers_handbook.jpg'],
            ['title' => 'Database System Concepts', 'author' => 'Abraham Silberschatz, Henry Korth and S. Sudarshan', 'category' => 'Databases', 'description' => 'A comprehensive introduction to database systems and their core concepts.', 'price' => 38.99, 'quantity' => 7, 'image' => 'database_system_concepts.jpg'],
            ['title' => 'SQL Queries for Mere Mortals', 'author' => 'John L. Viescas and Michael J. Hernandez', 'category' => 'Databases', 'description' => 'A practical introduction to writing and understanding SQL queries.', 'price' => 30.99, 'quantity' => 6, 'image' => 'sql_queries.jpg'],
            ['title' => 'Don\'t Make Me Think', 'author' => 'Steve Krug', 'category' => 'Design', 'description' => 'A guide to usability and intuitive user interface design.', 'price' => 25.99, 'quantity' => 8, 'image' => 'dont_make_me_think.jpg'],
            ['title' => 'The Design of Everyday Things', 'author' => 'Don Norman', 'category' => 'Design', 'description' => 'An exploration of human-centered design and everyday usability.', 'price' => 26.99, 'quantity' => 6, 'image' => 'design_of_everyday_things.jpg'],
            ['title' => 'Atomic Habits', 'author' => 'James Clear', 'category' => 'Self Development', 'description' => 'A practical guide to building positive habits and improving daily routines.', 'price' => 23.99, 'quantity' => 9, 'image' => 'atomic_habits.jpg'],
            ['title' => 'Deep Work', 'author' => 'Cal Newport', 'category' => 'Self Development', 'description' => 'A guide to focused work and managing distractions.', 'price' => 24.99, 'quantity' => 8, 'image' => 'deep_work.jpg'],
            ['title' => 'The 7 Habits of Highly Effective People', 'author' => 'Stephen R. Covey', 'category' => 'Self Development', 'description' => 'A guide to personal effectiveness and productive habits.', 'price' => 27.99, 'quantity' => 7, 'image' => 'seven_habits.jpg'],
        ];

        foreach ($books as $data) {
            $book = Book::query()->firstOrCreate(
                ['title' => $data['title']],
                [
                    'author' => $data['author'],
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'quantity' => $data['quantity'],
                    'image' => isset($data['image']) ? 'books_photos/' . $data['image'] : null,
                ]
            );

            $category = Category::query()->where('name', $data['category'])->first();
            if ($category) {
                $book->categories()->syncWithoutDetaching([$category->id]);
            }
        }
    }
}
