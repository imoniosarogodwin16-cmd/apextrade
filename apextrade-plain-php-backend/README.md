# ApexTrade Plain PHP Backend

This is the plain PHP version of the ApexTrade backend. It keeps the same API shape as the old backend, but uses plain PHP classes, PDO, and a small router.

## Structure

- `public/index.php` is the front controller.
- `routes.php` contains the API routes, matching the `/api/v1/...` paths used by the frontend.
- `src/Core` contains the router, request, response, database, and token auth code.
- `src/Controllers` contains the endpoint logic.
- `database/schema.sql` creates the MySQL database and tables.
- `config/config.php` reads `.env` and returns application settings.

## Setup

1. Copy `.env.example` to `.env`.
2. Update the database username and password in `.env`.
3. Import the database:

```bash
mysql -u root -p < database/schema.sql
```

4. Start the backend:

```bash
php -S localhost:8081 -t public
```

5. Test an endpoint:

```bash
curl http://localhost:8081/api/v1/markets
```

## Authentication

Login and registration return a bearer token:

```json
{
  "data": {
    "user": {},
    "token": "..."
  }
}
```

Send protected requests with:

```http
Authorization: Bearer YOUR_TOKEN_HERE
```

## Notes

This backend runs without framework tooling, service providers, Composer dependencies, or migrations.
