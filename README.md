# Vestro — Fashion E-Commerce Store

**Vestro** is a full-stack Laravel 12 fashion e-commerce web application featuring a customer storefront, shopping cart, checkout with stock management, order tracking, and a complete admin dashboard.

## Features

### Customer Storefront
- **Home & Collections:** Browse featured arrivals, filter by category, price range, search query, and sort order.
- **Product Details:** View product details, stock availability, and related items.
- **Authentication:** User registration, login, and logout using Laravel session authentication.
- **Shopping Cart & Checkout:** Add/update/remove cart items with stock validation, place orders inside database transactions, and view order confirmation.
- **My Orders:** Track order history and item-level order details.

### Admin Panel (`/admin`)
- **Dashboard:** Overview of total products, categories, stock status, orders, and revenue.
- **Category Management:** Create, edit, and delete product categories.
- **Product Management:** Create, edit, and delete products with image uploads (`public/uploads/products`).
- **Order Management:** View customer orders and update order status (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`).

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade Templates, Tailwind CSS
- **Database:** MySQL (`ecommerce`)

## Local Setup

1. Configure `.env` (already set up for local MySQL on port `3307`, database `ecommerce`).
2. Install dependencies (if needed):
   ```bash
   composer install
   npm install
   ```
3. Run migrations and seed initial data:
   ```bash
   php artisan migrate --seed
   ```
4. Start the development server:
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.
