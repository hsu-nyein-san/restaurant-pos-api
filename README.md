# Restaurant POS API

A RESTful Point of Sale (POS) API built with Laravel for restaurant management. The system provides product and category management, restaurant table management, order processing, payment handling, and role-based authorization.

## Features

### Authentication & Authorization
- User registration and login using Laravel Sanctum
- Token-based authentication
- Role-based access control (Admin and Cashier)
- Order ownership and authorization using Laravel Policies

### Category Management
- Create, read, update, and delete categories
- Protected management endpoints

### Product Management
- Product CRUD operations
- Product search and filtering
- Sorting and pagination

### Restaurant Table Management
- Create, view, update, and delete restaurant tables

### Order Management
- Create and retrieve orders
- Manage order items and quantities
- Automatic subtotal, discount, tax, and total calculation
- Order status management
- Order status transition validation
- Database transactions and row locking
- Cashier order ownership validation

### Payment Management
- Cash payment processing
- 2C2P sandbox online payment integration
- Payment callback handling and verification
- Payment status tracking
- Basic refund status management

> **Note:** The current refund endpoint updates the payment status in the database. Actual money refunds through the 2C2P gateway are not implemented yet.

## Tech Stack

- **Backend:** PHP, Laravel 13
- **Database:** MySQL
- **Authentication:** Laravel Sanctum
- **API Testing:** Postman
- **Payment Gateway:** 2C2P Sandbox
- **Development Tools:** Composer, Git, phpMyAdmin

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/hsu-nyein-san/restaurant-pos-api.git
cd restaurant-pos-api
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure environment

Copy the example environment file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Update your `.env` file with your database configuration:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_pos
DB_USERNAME=root
DB_PASSWORD=
```

Configure the 2C2P sandbox credentials if you want to test online payments:

```env
PAYMENT_ENV=sandbox
TWO_C2P_MERCHANT_ID=your_merchant_id
TWO_C2P_SECRET_KEY=your_secret_key
TWO_C2P_CURRENCY=SGD
TWO_C2P_BASE_URL=https://sandbox-pgw.2c2p.com
```

**Important:** Never commit your `.env` file or expose payment credentials.

### 4. Run database migrations

```bash
php artisan migrate
```

### 5. Start the development server

```bash
php artisan serve
```

The API will be available at:

```text
http://127.0.0.1:8000
```

## Authentication

Protected endpoints require a Sanctum Bearer token.

After logging in, copy the returned token and include it in the request header:

```http
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

## User Roles

| Role | Permissions |
|---|---|
| Admin | Manage products, categories, tables, orders, and refunds |
| Cashier | View products, categories, and tables; create orders and manage authorized orders |

Cashiers can update only their own orders, while administrators can update orders belonging to other users.

## Order Status Flow

```text
Pending
   |
   v
Preparing
   |
   v
Ready
   |
   v
Completed
```

Orders can also be cancelled from the Pending or Preparing status, subject to payment restrictions.

## API Modules

All API endpoints use the `/api` prefix.

| Module | Operations |
|---|---|
| Authentication | Register, Login, Current User |
| Categories | CRUD |
| Products | CRUD, Search, Sort, Pagination |
| Restaurant Tables | CRUD |
| Orders | Create, Read, Delete, Status Update |
| Payments | Create, View, Online Payment, Refund Status |

## API Testing

The API can be tested using Postman.

Example login request:

```http
POST /api/login
Content-Type: application/json
Accept: application/json
```

```json
{
    "email": "your_email@example.com",
    "password": "your_password"
}
```

Use the returned access token to test protected endpoints.

## Future Improvements

- Automated API testing with Pest or PHPUnit
- API documentation using OpenAPI / Swagger
- Inventory and stock management
- Sales reports and dashboard
- Actual 2C2P refund integration

## Author

**Hsu Nyein San**

GitHub: [hsu-nyein-san](https://github.com/hsu-nyein-san)

---

*This project was developed as a practical backend development project to demonstrate REST API development, database relationships, authentication, authorization, payment integration, and business logic using Laravel.*