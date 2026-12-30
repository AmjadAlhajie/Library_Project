-- Optional non-sensitive LibraryHub SQLite sample data.
-- Run only after libraryhub_schema.sql.

BEGIN;

INSERT INTO categories (name, created_at, updated_at) VALUES
  ('Fiction', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
  ('Science', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
  ('History', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT INTO books (title, author, description, price, image, quantity, created_at, updated_at) VALUES
  ('The Sample Novel', 'Test Author', 'Optional demonstration novel.', 12.50, NULL, 5, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
  ('Introduction to Science', 'Test Author', 'Optional demonstration science book.', 18.00, NULL, 5, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP),
  ('A Brief History', 'Test Author', 'Optional demonstration history book.', 15.75, NULL, 5, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP);

INSERT OR IGNORE INTO book_category (book_id, category_id, created_at, updated_at)
SELECT 1, id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM categories WHERE name = 'Fiction';

INSERT OR IGNORE INTO book_category (book_id, category_id, created_at, updated_at)
SELECT 2, id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM categories WHERE name = 'Science';

INSERT OR IGNORE INTO book_category (book_id, category_id, created_at, updated_at)
SELECT 3, id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM categories WHERE name = 'History';

COMMIT;
