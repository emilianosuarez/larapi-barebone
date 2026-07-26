# Larapi Barebone

Larapi Barebone is a **minimal, API-first Laravel starter** focused on building scalable and maintainable REST APIs.  
It is a **maintained fork** of the original [esbenp/larapi](https://github.com/esbenp/larapi), which is currently **no longer actively maintained**.

This repository keeps the original Larapi philosophy while modernizing the stack, adding **multitenancy support**, and updating or replacing discontinued dependencies.

Repository: https://github.com/emilianosuarez/larapi-barebone

---

## Key Differences from the Original Larapi

Larapi Barebone diverges from the original Larapi in several important ways:

- ✅ **Actively maintained fork** of an unmaintained upstream repository
- ✅ **Laravel 12 support**
- ✅ **Built-in multitenancy** via the `Ecosystem` entity
- ✅ Uses **updated and maintained package forks**, replacing discontinued dependencies
- ✅ Explicit ecosystem resolution via **request headers**, suitable for multi-application backends

---

## Features

Larapi Barebone includes:

- **Laravel 12**
- **Laravel Passport** for OAuth authentication  
  - Proxy support for password and refresh-token grants
- **Multitenant architecture**
  - Each request is resolved against an `Ecosystem`
  - Designed for SaaS and multi-application APIs
- **API-oriented directory structure**
  - Separates infrastructure and domain concerns
  - Groups controllers, models, etc. by resource type
- **Opinionated API defaults**
  - Consistent request validation
  - Structured error handling
  - Clean REST-oriented patterns

---

## Requirements

- PHP **8.2+**
- Composer
- A supported database (MySQL, PostgreSQL, or SQLite)
- PHP extensions:
  - `openssl`
  - `pdo`
  - `mbstring`
  - `tokenizer`
  - `xml`
  - `ctype`
  - `json`

---

## Multitenancy & Ecosystem Resolution

Larapi Barebone provides **first-class multitenancy support** using the `Ecosystem` entity.

Every API request must identify the ecosystem it belongs to by sending a **custom HTTP header**.  
The expected header names are dynamically derived from an environment variable.

### Environment Configuration

Define the following environment variable in your `.env` file.  
If your application name is `MyApp`, configure it as:

```env
APP_NAME_REQUEST_HEADER=myapp
```

### Supported Request Headers

Based on the configuration above, the API will accept **one** of the following headers per request:

- **By ecosystem ID**
```http
x-myapp-ecosystem-id: 1
```

- **By ecosystem name**
```http
x-myapp-ecosystem-name: test
```

Only one of these headers is required.

### Resolution Errors

- Missing both headers → `400 Bad Request`.
- A header is present but doesn't match any ecosystem (or `ecosystem-id` isn't
  a valid non-negative integer) → `404 Not Found` for an unknown ecosystem,
  `400 Bad Request` for a malformed `ecosystem-id`.

---

## Architecture Overview

Larapi Barebone follows a simple, API-oriented architecture with a strong separation between domain and infrastructure concerns.

### Ecosystem

The `Ecosystem` entity represents a tenant.  
Each request is resolved against a single ecosystem, which allows the same API instance to serve multiple applications or environments.

Ecosystem resolution is performed early in the request lifecycle and made available to the rest of the application.

### LoginProxy

Authentication is handled through a `LoginProxy`, which acts as a thin layer on top of Laravel Passport.

Its responsibilities include:
- Handling login and token refresh flows
- Mapping Passport credentials to application-specific configuration
- Centralizing authentication-related logic

### Request Headers

Multitenancy is resolved through custom HTTP headers derived from the `APP_NAME_REQUEST_HEADER` environment variable.

These headers are parsed before request handling and used to:
- Identify the current ecosystem
- Scope database queries and authentication
- Prevent cross-ecosystem data access

---

## Installation

Clone the repository:
```bash
git clone https://github.com/emilianosuarez/larapi-barebone my-api
cd my-api
```

Install PHP dependencies:
```bash
composer install
```

Copy the `.env` file and generate the application key:
```bash
cp .env.example .env
php artisan key:generate
```

Configure your database and required environment variables in `.env`, then run the migrations:
```bash
php artisan migrate
```

---

### Passport Installation
Larapi Barebone uses Laravel Passport as the default authentication method.

Install Passport by running:
```bash
php artisan passport:install
```

This command will generate client IDs and secrets.
Copy them into your `.env` file:
```bash
PERSONAL_CLIENT_ID=1
PERSONAL_CLIENT_SECRET=mR7k7ITv4f7DJqkwtfEOythkUAsy4GJ622hPkxe6

PASSWORD_CLIENT_ID=2
PASSWORD_CLIENT_SECRET=FJWQRS3PQj6atM6fz5f6AtDboo59toGplcuUYrKL
```

If you want to store these values elsewhere or change the variable names, update the LoginProxy implementation:
```
infrastructure/Auth/LoginProxy.php
```

---

### Test Installation

Create a test user using the built-in command:
```bash
php artisan users:add John john@email.com 1234
```

Start the local development server:
```bash
php artisan serve
```

Request an access token (remember to include the ecosystem header):
```bash
curl --location --request POST http://localhost:8000/login \
  --header 'Content-Type: application/json' \
  --header 'x-myapp-ecosystem-id: 1' \
  --data-raw '{
    "email": "john@email.com",
    "password": "1234"
  }'
```

A successful response will return an access token:
```bash
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiIs...",
  "expires_in": 600
}
```

---

Authenticated Request Example

Use the issued token to access protected endpoints:
```bash
curl http://localhost:8000/users \
  -H 'Authorization: Bearer YOUR_ACCESS_TOKEN'
```

Expected response:
```bash
{
  "users": [
    {
      "id": 1,
      "name": "John",
      "email": "john@email.com",
      "created_at": "2026-01-12 19:59:15",
      "updated_at": "2026-01-12 19:59:15"
    }
  ]
}
```

You can refresh the token using:
```bash
POST /login/refresh
```

And revoke it using:
```bash
POST /logout
```

---

## Motivation

Larapi Barebone exists to support **API-first and multi-tenant Laravel applications** with minimal overhead.

While Laravel is extremely powerful, its defaults still lean toward traditional web applications (HTML rendering, sessions, etc.).  
This project aims to slightly reshape the framework to better fit:

- REST APIs
- SaaS-style architectures
- Multi-application backends
- Long-lived, maintainable codebases

The result is a **lean but opinionated foundation** for modern Laravel APIs.

---

## Roadmap

- ~~Improve ecosystem resolution and validation~~ — done: correct 400/404 semantics and input validation, see `infrastructure/Context/Exceptions/` and `infrastructure/Context/Tests/`
- ~~Add automated tests for multitenancy and authentication flows~~ — done: see `api/Ecosystems/Tests/` and `api/Users/Tests/`


---

## Upstream & Credits

This project is based on the original **Larapi** by [Esben Petersen](https://github.com/esbenp):

- Original repository: https://github.com/esbenp/larapi

All credit for the original concept and foundation goes to the upstream author.  
This fork exists to ensure compatibility with modern Laravel versions and evolving API requirements.

---

## Contributing

Please see [CONTRIBUTING](https://github.com/emilianosuarez/architect/blob/master/CONTRIBUTING.md) for details.

---

## License

This project is open-sourced software licensed under the MIT license.  
See the [License File](https://github.com/emilianosuarez/architect/blob/master/LICENSE) for more information.
