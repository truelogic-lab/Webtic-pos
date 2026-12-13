Webtic POS

A modern Point of Sale and Business Management System

Webtic POS is a web-based Point of Sale (POS) system designed to help restaurants, cafés, fast-food businesses, and other retail operations manage their daily activities from one centralized platform.

The system brings together sales processing, payments, inventory-related operations, expense tracking, reporting, and staff management to make business operations easier to manage and monitor.

Overview

Webtic POS aims to simplify everyday business operations by providing an organized interface for handling transactions, monitoring performance, and managing business records.

It is built with a modern web technology stack, with a Laravel-powered backend and a Vue.js frontend.

Key Features

- Point of Sale: Create and manage customer orders through an intuitive sales interface.
- Product and Menu Management: Manage menu items, categories, and selling prices.
- Order Management: Track order information, totals, payment details, and order status.
- Payment Records: Maintain records of payments and sales transactions.
- Dashboard and Reports: View business performance and revenue information.
- Expense Management: Record and monitor business expenses.
- Staff Management: Support administrative and cashier operations.
- Business Settings: Configure supported business preferences, including tax settings.
- Audit Trail: Maintain records of important user activities.
- Receipt and Document Printing: Support printing of relevant business documents.

Technology Stack

Backend

- PHP 8.3+
- Laravel 13
- Laravel Sanctum
- PostgreSQL

Frontend

- Vue.js 3
- TypeScript
- Vite
- Axios
- Bootstrap

Project Structure

Webtic-pos/
├── backend/
│   ├── app/
│   ├── database/
│   ├── routes/
│   ├── config/
│   └── public/
│
├── frontend/
│   ├── src/
│   ├── public/
│   └── package.json
│
└── README.md

Installation

1. Clone the repository

git clone https://github.com/truelogic-lab/Webtic-pos.git
cd Webtic-pos

2. Backend setup

cd backend
composer install
cp .env.example .env
php artisan key:generate

Configure your database connection in the ".env" file.

Run migrations:

php artisan migrate

Start the backend:

php artisan serve

3. Frontend setup

Open another terminal:

cd frontend
npm install
npm run dev

Build the frontend for production:

npm run build

Configuration

The backend uses environment variables for application configuration, database credentials, authentication, and other environment-specific settings.

Never commit your actual ".env" file, production credentials, API keys, or private application secrets to GitHub.

Deployment

The application can be deployed using hosting environments that support Laravel, PHP, and PostgreSQL, with the frontend built for production.

Production deployments should use HTTPS, secure environment variables, restricted database access, and production-safe application settings.

Project Repository

GitHub: https://github.com/truelogic-lab/Webtic-pos

License

All rights reserved unless a separate open-source license is provided.

---

Webtic POS — Simplifying everyday business operations.