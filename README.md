## Laravel API

JWT-secured API that exposes authentication, product CRUD, carts, and ordering logic for the dashboard.

### Requirements

- PHP 8.3+
- Composer
- SQLite (default) or configure another DB driver inside `.env`

### Setup

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret

# database + demo records
php artisan migrate --seed

# run API
php artisan serve
```

Seeded account: `admin@example.com / password`.

### Key Endpoints

| Method | URI | Purpose |
| --- | --- | --- |
| POST | `/api/auth/register` | name, email, password |
| POST | `/api/auth/login` | email + password |
| POST | `/api/auth/logout` | invalidate JWT |
| GET | `/api/auth/me` | current profile |
| CRUD | `/api/products` | manage catalog, enforces `out_of_stock` rule |
| GET | `/api/cart` | user cart with product snapshots |
| POST | `/api/cart/items` | add/update with stock validation |
| PUT/DELETE | `/api/cart/items/{id}` | quantity adjustments / removal |
| DELETE | `/api/cart` | clear cart |
| POST | `/api/orders` | consumes cart, decreases stock, clears cart |
| GET | `/api/orders` | list user orders |
| GET | `/api/orders/{id}` | detail with items |

### Rules

- Cart is unique per user and persisted in DB.
- Stock is validated on cart mutations and once more during ordering.
- Order placement generates an order number, stores item snapshots, decrements product stock, and empties the cart.

### Testing

```bash
php artisan test
```

See the repository root `README.md` for the DB diagram, endpoint reference, and frontend instructions.***

