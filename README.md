# J&R Inventory Management System

An inventory, sales, and reservation management system for an online clothing store, built with **Laravel 12** and **Filament 3**.


---

## Features

- **Inventory & Catalog**: Manage products and categories, track stock levels, and browse products via the **Product Gallery** page.
- **Stock Movements**: Record and track stock changes with Excel export (`maatwebsite/excel`).
- **Sales Orders & Reservations**: Manage customer sales orders and reservations, with automatic stock handling and downloadable PDF invoices (`barryvdh/laravel-dompdf`).
- **Reports & Dashboard**: Admin dashboard widgets (stats overview, low-stock alerts, recent stock movements, best-selling products, inventory valuation) plus **Financial Report**, **Reports**, and printable valuation views.
- **Activity Logging**: Audit trail powered by `spatie/laravel-activitylog` and viewable in the admin panel.
- **PWA Support**: Includes PWA head integration for installable mobile/desktop access.

---

## Tech Stack

- **Backend**: PHP 8.2+ (PHP 8.3 in Docker), Laravel 12
- **Admin Panel**: Filament 3.3 (`/admin`)
- **Auth & Frontend**: Laravel Breeze, Blade, Tailwind CSS, Alpine.js, Vite
- **Database**: MySQL 8.0
- **Testing**: Pest 4
- **Packages**: `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `spatie/laravel-activitylog`

---

## Screenshots of all routes

<img width="1599" height="726" alt="image" src="https://github.com/user-attachments/assets/53b4dcfd-b5f7-4f9a-8703-f77f2013d238" />
<img width="1599" height="730" alt="image" src="https://github.com/user-attachments/assets/db0d9fbb-6c07-47f6-8bd9-d9f6c5ed221a" />
<img width="1599" height="725" alt="image" src="https://github.com/user-attachments/assets/479eea55-dfbe-4506-bf4e-e32fd5744099" />
<img width="1599" height="722" alt="image" src="https://github.com/user-attachments/assets/d7da2d2d-0a42-4ebe-aa64-6c1cde6d1752" />
<img width="1599" height="730" alt="image" src="https://github.com/user-attachments/assets/139fe821-b3d5-4cdc-8a82-2ced4bf521a5" />
<img width="1599" height="728" alt="image" src="https://github.com/user-attachments/assets/609a7dd6-1e79-4f47-8494-6b6ebfae85d6" />
<img width="1599" height="727" alt="image" src="https://github.com/user-attachments/assets/4f4e257f-6655-4c9f-bbac-88d4f29609c5" />
<img width="1599" height="727" alt="image" src="https://github.com/user-attachments/assets/4e0ae70e-cfcf-4cf7-a78c-204ca1079d82" />
<img width="1599" height="739" alt="image" src="https://github.com/user-attachments/assets/0fb8f5e4-33be-4c87-a942-c5e2fa1620e5" />
<img width="1599" height="719" alt="image" src="https://github.com/user-attachments/assets/cc6cdde1-40ea-448a-8dff-2326a6d6cc98" />



## Setup Instructions

### Option A: Docker Compose (Recommended)

The repository is pre-configured for Docker Compose (`docker-compose.yml` + `Dockerfile`). See [DOCKER_SETUP.md](DOCKER_SETUP.md) for the full guide, XAMPP migration steps, and backup/restore commands.

1. **Create `.env` from the example file:**
   ```bash
   cp .env.example .env
   ```
   Update the database credentials in `.env` (keep `DB_HOST=mysql` and `DB_PORT=3306` for Docker):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=inventory_system
   DB_USERNAME=laravel
   DB_PASSWORD=laravel123
   DB_ROOT_PASSWORD=rootpassword
   ```

2. **Build and start the containers:**
   ```bash
   docker compose up -d --build
   ```

3. **Install dependencies, generate the app key, and run migrations:**
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```

4. **Install Node dependencies and build frontend assets:**
   ```bash
   npm install
   npm run build
   ```

5. **Access the services:**
   - **Application**: http://localhost:8000
   - **Filament Admin Panel**: http://localhost:8000/admin
   - **phpMyAdmin**: http://localhost:8081
   - **MySQL (host port)**: `127.0.0.1:3307` (configurable via `DB_FORWARD_PORT`)

---

### Option B: Local Development (Without Docker)

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` to point to your local MySQL instance (`DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=inventory_system`, and your local `DB_USERNAME` / `DB_PASSWORD`).

3. **Run migrations:**
   ```bash
   php artisan migrate
   ```

4. **Start the local development stack** (runs `php artisan serve`, `php artisan queue:listen`, and `npm run dev` concurrently):
   ```bash
   composer dev
   ```
   Or build assets for production with `npm run build`.

> **Note on `composer setup`:** `composer setup` runs `composer install`, copies `.env.example` to `.env` if missing, generates `APP_KEY`, runs `php artisan migrate --force`, installs npm packages, and builds assets. Ensure your database is reachable and `.env` has valid `DB_*` credentials before running it.

---

## Useful Commands

- **Run tests**:
  ```bash
  composer test
  ```
- **Reset inventory and re-seed products from CSV** *(destructive: truncates `products` and `stock_movements`)*:
  ```bash
  php artisan inventory:reset
  ```
- **Database backup (Windows PowerShell + Docker)**:
  See [backup-database.ps1](backup-database.ps1) and [DOCKER_SETUP.md](DOCKER_SETUP.md).
