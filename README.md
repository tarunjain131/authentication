# Authentication API

A Laravel 8 REST API providing JWT-based authentication with OTP verification and password management.

## Features

- User registration with email & phone
- OTP-based login (email or phone channel)
- JWT token authentication (7-day TTL)
- Change & verify password endpoints
- Login count tracking

## Requirements

- PHP >= 7.4
- Composer
- MySQL

## Installation

```bash
git clone https://github.com/tarunjain131/authentication.git
cd authentication
composer install
cp .env.example .env
php artisan key:generate
```

Configure your `.env`:

```env
DB_DATABASE=your_db
DB_USERNAME=your_user
DB_PASSWORD=your_password

JWT_SECRET=your_jwt_secret
JWT_TTL_SECONDS=604800
```

Run migrations:

```bash
php artisan migrate
```

## API Endpoints

### Auth

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/login/register` | No | Register a new user |
| POST | `/api/login/generateOTP` | No | Generate OTP for email or phone |
| POST | `/api/login/verifyOTP` | No | Verify OTP and receive JWT token |
| POST | `/api/logout` | Yes | Logout and revoke token |

### Password

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/password/verify-password` | No | Verify email & password |
| POST | `/api/password/change-password` | Yes | Change authenticated user's password |

> Authenticated endpoints require `Authorization: Bearer <token>` header.

## Response Format

**Success**
```json
{
  "result": "1",
  "message": "...",
  "data": {}
}
```

**Error**
```json
{
  "result": "0",
  "message": "...",
  "data": {}
}
```

## Tech Stack

- **Laravel 8**
- **firebase/php-jwt** — JWT encoding/decoding
- **laravel/sanctum** — API token management
- **fruitcake/laravel-cors** — CORS support
