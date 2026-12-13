# Docker Development Setup Guide

This project uses Docker Compose to run the Laravel application without relying on XAMPP for MySQL.

## Services & Default Ports

| Service | Container Name | Purpose | Port / URL |
| :--- | :--- | :--- | :--- |
| **Nginx** | `jr_inventory_nginx` | Web server serving `public/` | [http://localhost:8000](http://localhost:8000) |
| **Laravel (PHP-FPM)** | `jr_inventory_app` | PHP 8.3 + Composer + extensions | Internal (`9000`) |
| **MySQL 8.0** | `jr_inventory_mysql` | Persistent database (`mysql_data` volume) | `localhost:3307` (host) / `mysql:3306` (Docker network) |
| **phpMyAdmin** | `jr_inventory_phpmyadmin` | Database web UI | [http://localhost:8081](http://localhost:8081) |

---

## 1. Prerequisites

- **Windows 10/11** with **PowerShell**
- **Docker Desktop for Windows** (with WSL 2 backend enabled)
- Ensure ports `8000`, `3306`, and `8081` are free (stop XAMPP's MySQL if it is running on port `3306`)

---

## 2. Initial Setup

1. **Start Docker Desktop** and wait until the engine status shows as running.
2. **Verify `.env` database settings** (already configured for Docker):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=mysql
   DB_PORT=3306
   DB_DATABASE=inventory_system
   DB_USERNAME=laravel
   DB_PASSWORD=laravel123
   DB_ROOT_PASSWORD=rootpassword
   ```
   > **Note:** `DB_HOST` must be `mysql` (the Docker Compose service name), not `127.0.0.1` or `localhost`.
3. **Build and start the containers:**
   ```powershell
   docker compose up -d --build
   ```
4. **Verify container health:**
   ```powershell
   docker compose ps
   ```
   Wait until `jr_inventory_mysql` shows `(healthy)`.
5. **Clear Laravel's cached configuration** (if any):
   ```powershell
   docker compose exec app php artisan config:clear
   ```

---

## 3. Daily PowerShell Commands

| Action | PowerShell Command |
| :--- | :--- |
| **Start environment** | `docker compose up -d` |
| **Stop environment (keeps data)** | `docker compose down` |
| **Restart services** | `docker compose restart` |
| **View container status** | `docker compose ps` |
| **View all logs** | `docker compose logs -f` |
| **View Laravel/PHP logs** | `docker compose logs -f app` |
| **Access Laravel container shell** | `docker compose exec app bash` |
| **Run Artisan commands** | `docker compose exec app php artisan <command>` |
| **Run Composer commands** | `docker compose exec app composer <command>` |
| **Access MySQL CLI** | `docker compose exec mysql mysql -u laravel -p inventory_system` |
| **Check migration status** | `docker compose exec app php artisan migrate:status` |
| **Run Laravel migrations** | `docker compose exec app php artisan migrate` |

> **IMPORTANT:** Never run `docker compose down -v` unless you intentionally want to **delete** the `mysql_data` volume and wipe your database.

---

## 4. Accessing the Application & Tools

- **Laravel Application:** [http://localhost:8000](http://localhost:8000)
- **Filament Admin Panel:** [http://localhost:8000/admin](http://localhost:8000/admin)
- **phpMyAdmin:** [http://localhost:8081](http://localhost:8081)
  - **Server:** `mysql` (pre-configured)
  - **Username:** value of `DB_USERNAME` in `.env` (default: `laravel`) or `root`
  - **Password:** value of `DB_PASSWORD` in `.env` (or `DB_ROOT_PASSWORD` for `root`)

---

## 5. Migrating Your Existing XAMPP Database

Your existing XAMPP database is not touched by Docker. To copy your data from XAMPP into Docker MySQL:

### Step 1: Export from XAMPP
1. Temporarily start **MySQL** in the XAMPP Control Panel (if not already running).
2. Export `inventory_system` to a `.sql` file using PowerShell:
   ```powershell
   C:\xampp\mysql\bin\mysqldump.exe -u root inventory_system > xampp_inventory_backup.sql
   ```
   *(If your XAMPP MySQL `root` user has a password, add `-p` after `-u root`.)*
   Alternatively, open XAMPP phpMyAdmin, select `inventory_system`, and click **Export** -> **Quick** -> **SQL**.
3. **Stop MySQL in XAMPP** so port `3306` is free for Docker.

### Step 2: Import into Docker MySQL
1. Ensure Docker containers are running (`docker compose up -d`).
2. Import the `.sql` file into Docker MySQL using PowerShell:
   ```powershell
   Get-Content xampp_inventory_backup.sql -Raw | docker compose exec -T mysql mysql -u laravel -plaravel123 inventory_system
   ```
   *(Or open Docker phpMyAdmin at [http://localhost:8081](http://localhost:8081), select `inventory_system`, and use the **Import** tab.)*
3. Verify existing tables and migration state without modifying data:
   ```powershell
   docker compose exec app php artisan migrate:status
   ```

---

## 6. Backing Up & Restoring Docker MySQL

### Backup Database
```powershell
docker compose exec -T mysql mysqldump -u laravel -plaravel123 inventory_system > db_backup_$(Get-Date -Format 'yyyyMMdd_HHmmss').sql
```

### Restore Database
```powershell
Get-Content db_backup_YYYYMMDD_HHMMSS.sql -Raw | docker compose exec -T mysql mysql -u laravel -plaravel123 inventory_system
```

---

## 7. Troubleshooting

- **Docker daemon not running (`open //./pipe/dockerDesktopLinuxEngine: The system cannot find the file specified`)**:
  Open **Docker Desktop** from the Start menu and wait until it finishes starting.
- **Port `3306` already in use**:
  XAMPP MySQL or another local MySQL service is still running. Stop it in XAMPP Control Panel, or change the host port mapping in `docker-compose.yml` (e.g., `"3307:3306"`).
- **Port `8000` or `8081` already in use**:
  Update the host port in `docker-compose.yml` (e.g., `"8001:80"` for Nginx or `"8082:80"` for phpMyAdmin) and restart with `docker compose up -d`.
- **`SQLSTATE[HY000] [2002] Connection refused` or `php_network_getaddresses` error**:
  1. Confirm `DB_HOST=mysql` in `.env`.
  2. Confirm `jr_inventory_mysql` is healthy (`docker compose ps`).
  3. Clear config cache: `docker compose exec app php artisan config:clear`.
- **Permission denied in `storage/` or `bootstrap/cache/`**:
  ```powershell
  docker compose exec app chmod -R 775 storage bootstrap/cache
  ```
- **Vite manifest not found on Breeze routes (`/login`, `/dashboard`)**:
  Run `npm install` and `npm run build` on your host machine (or inside a Node container) to generate `public/build/manifest.json`.
