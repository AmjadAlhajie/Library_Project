# LibraryHub Database Schema

## Core accounts

- `users`: customer accounts. `phone` and `email` are unique. Email verification is stored in `email_verified_at`.
- `admins`: separate administrator accounts; `phone` is unique.
- `email_otps`: one active OTP record per customer.
- `personal_access_tokens`: Sanctum API tokens.
- `password_reset_tokens`: Laravel password-reset records.
- `sessions`: Laravel session records.

## Catalog

- `categories`: library categories.
- `books`: title, author, description, price, image, and available quantity.
- `book_category`: many-to-many relationship between books and categories.
- `favorites`: one unique favorite record per customer/book pair.

## Borrowing and cart

- `carts`: one cart per customer.
- `cart_items`: cart books, quantity, and requested return date.
- `orders`: customer borrowing order with borrowing and payment status.
- `order_items`: books attached to an order, quantity, price snapshot, and return date.

Relationships:

- User -> Cart is one-to-one.
- User -> Orders is one-to-many.
- Order -> Books is many-to-many through `order_items`.
- Book -> Categories is many-to-many through `book_category`.
- User -> Favorites -> Books is many-to-many.

## Wallet

- `wallets`: one wallet per customer; `balance` is decimal with two places.
- `wallet_transactions`: deposit, checkout, and refund ledger entries. `reference_type/reference_id` link entries to application records.

Customer wallet checkout is transaction-safe: the wallet is locked, balance is checked, the balance is deducted, the order is marked paid, and the ledger entry is created in one database transaction.

## Notifications

- `notifications`: Laravel database notifications, including read state.
- `device_tokens`: customer FCM tokens.
- `admin_device_tokens`: administrator FCM tokens.

## Laravel support

- `cache`, `cache_locks`: Laravel cache tables.
- `jobs`, `job_batches`, `failed_jobs`: queue tables.
- `migrations`: migration status metadata.
