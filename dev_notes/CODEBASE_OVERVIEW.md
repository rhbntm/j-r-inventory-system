# Inventory System - Codebase Overview

## Project Description
A Laravel-based inventory management system with Filament admin panel for managing products and stock movements. The system tracks product inventory with automatic stock calculation based on stock movements (in/out).

## Technology Stack

### Backend
- **Framework**: Laravel 12.0
- **PHP**: ^8.2
- **Admin Panel**: Filament 3.3.*
- **Excel Export**: maatwebsite/excel ^3.1

### Frontend
- **CSS Framework**: Tailwind CSS ^3.1.0
- **JavaScript**: Alpine.js ^3.4.2
- **Build Tool**: Vite ^7.0.7
- **Forms**: @tailwindcss/forms ^0.5.2

### Testing
- **Testing Framework**: Pest PHP ^4.1
- **Mocking**: Mockery ^1.6

## Directory Structure

```
inventory-system/
├── app/
│   ├── Exports/
│   │   └── StockMovementsExport.php          # Excel export class for stock movements
│   ├── Filament/
│   │   ├── Pages/
│   │   │   └── AdminDashboard.php            # Filament admin dashboard page
│   │   └── Resources/
│   │       ├── ProductResource/
│   │       │   └── Pages/
│   │       │       ├── CreateProduct.php
│   │       │       ├── EditProduct.php
│   │       │       └── ListProducts.php
│   │       ├── ProductResource.php           # Filament resource for Product CRUD
│   │       ├── StockMovementResource/
│   │       │   └── Pages/
│   │       │       ├── CreateStockMovement.php
│   │       │       ├── EditStockMovement.php
│   │       │       └── ListStockMovements.php
│   │       └── StockMovementResource.php     # Filament resource for StockMovement CRUD
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                         # Laravel Breeze authentication controllers
│   │   │   │   ├── AuthenticatedSessionController.php
│   │   │   │   ├── ConfirmablePasswordController.php
│   │   │   │   ├── EmailVerificationNotificationController.php
│   │   │   │   ├── EmailVerificationPromptController.php
│   │   │   │   ├── NewPasswordController.php
│   │   │   │   ├── PasswordController.php
│   │   │   │   ├── PasswordResetLinkController.php
│   │   │   │   ├── RegisteredUserController.php
│   │   │   │   └── VerifyEmailController.php
│   │   │   ├── Controller.php                # Base controller
│   │   │   ├── ProfileController.php         # User profile management
│   │   │   └── StockMovementController.php   # Stock movement export controller
│   │   └── Requests/
│   │       ├── Auth/
│   │       │   └── LoginRequest.php
│   │       └── ProfileUpdateRequest.php
│   ├── Models/
│   │   ├── Product.php                       # Product model with stock tracking
│   │   ├── StockMovement.php                 # Stock movement model with auto stock calculation
│   │   └── User.php                          # User model
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── Filament/
│   │       └── AdminPanelProvider.php        # Filament admin panel configuration
│   └── View/
│       └── Components/
│           ├── AppLayout.php                 # Main application layout component
│           └── GuestLayout.php              # Guest layout component
│
├── bootstrap/
│   ├── app.php                               # Application bootstrap
│   ├── cache/                                # Framework cache files
│   └── providers.php
│
├── config/                                   # Laravel configuration files
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── services.php
│   └── session.php
│
├── database/
│   ├── factories/
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2025_11_18_043346_create_products_table.php
│   │   ├── 2025_11_18_044606_add_fabric_type_to_products_table.php
│   │   └── 2025_11_18_044952_create_stock_movements_table.php
│   └── seeders/
│       └── DatabaseSeeder.php
│
├── public/                                   # Public web root
│   ├── build/                                # Compiled assets
│   ├── css/
│   ├── js/
│   ├── favicon.ico
│   ├── index.php
│   └── robots.txt
│
├── resources/
│   ├── css/
│   │   └── app.css                           # Main stylesheet
│   ├── js/
│   │   ├── app.js                            # Main JavaScript entry
│   │   └── bootstrap.js
│   └── views/
│       ├── auth/                             # Authentication views (Breeze)
│       │   ├── confirm-password.blade.php
│       │   ├── forgot-password.blade.php
│       │   ├── login.blade.php
│       │   ├── register.blade.php
│       │   ├── reset-password.blade.php
│       │   └── verify-email.blade.php
│       ├── components/                       # Blade components
│       │   ├── application-logo.blade.php
│       │   ├── auth-session-status.blade.php
│       │   ├── danger-button.blade.php
│       │   ├── dropdown-link.blade.php
│       │   ├── dropdown.blade.php
│       │   ├── input-error.blade.php
│       │   ├── input-label.blade.php
│       │   ├── modal.blade.php
│       │   ├── nav-link.blade.php
│       │   ├── primary-button.blade.php
│       │   ├── responsive-nav-link.blade.php
│       │   ├── secondary-button.blade.php
│       │   └── text-input.blade.php
│       ├── dashboard.blade.php               # User dashboard view
│       ├── filament/
│       │   └── pages/
│       │       └── admin-dashboard.blade.php # Filament admin dashboard view
│       ├── layouts/
│       │   ├── app.blade.php                 # Main application layout
│       │   ├── guest.blade.php               # Guest layout
│       │   └── navigation.blade.php          # Navigation component
│       ├── profile/
│       │   ├── edit.blade.php
│       │   └── partials/
│       │       ├── delete-user-form.blade.php
│       │       ├── update-password-form.blade.php
│       │       └── update-profile-information-form.blade.php
│       └── welcome.blade.php                 # Welcome page
│
├── routes/
│   ├── auth.php                              # Authentication routes (Breeze)
│   ├── console.php                           # Artisan console routes
│   └── web.php                               # Web routes
│
├── tests/
│   ├── Feature/
│   │   ├── Auth/                             # Authentication tests
│   │   ├── ExampleTest.php
│   │   └── ProfileTest.php
│   ├── Pest.php                              # Pest configuration
│   ├── TestCase.php                          # Base test case
│   └── Unit/
│       └── ExampleTest.php
│
├── artisan                                   # Laravel CLI
├── composer.json                             # PHP dependencies
├── composer.lock                             # Locked PHP dependencies
├── package.json                              # Node.js dependencies
├── package-lock.json                         # Locked Node.js dependencies
├── phpunit.xml                               # PHPUnit configuration
├── postcss.config.js                         # PostCSS configuration
├── tailwind.config.js                        # Tailwind CSS configuration
└── vite.config.js                            # Vite build configuration
```

## Key Models

### Product Model
- **Location**: `app/Models/Product.php`
- **Fields**: sku, name, category, size, color, fabric_type, cost_price, selling_price, stock
- **Relationships**: 
  - `hasMany(StockMovement::class)` - One product has many stock movements
- **Features**: Stock is automatically maintained via StockMovement model events

### StockMovement Model
- **Location**: `app/Models/StockMovement.php`
- **Fields**: product_id, type (in/out), quantity, note
- **Relationships**: 
  - `belongsTo(Product::class)` - Each movement belongs to a product
- **Features**: 
  - Automatic stock calculation via model events (booted method)
  - Updates product stock on create, update, and delete
  - Handles type changes and quantity adjustments

### User Model
- **Location**: `app/Models/User.php`
- **Standard Laravel authentication model**

## Database Schema

### Products Table
- id (primary key)
- sku (string)
- name (string)
- category (string)
- size (string)
- color (string)
- fabric_type (string, nullable)
- cost_price (decimal)
- selling_price (decimal)
- stock (integer) - Automatically maintained
- timestamps

### Stock Movements Table
- id (primary key)
- product_id (foreign key to products)
- type (enum: 'in' or 'out')
- quantity (integer)
- note (text, nullable)
- timestamps

### Users Table
- Standard Laravel authentication table

## Key Features

### 1. Product Management
- CRUD operations via Filament admin panel
- Product attributes: SKU, name, category, size, color, fabric type, pricing
- Real-time stock tracking

### 2. Stock Movement Management
- Record stock in/out movements
- Automatic stock calculation
- Notes/remarks for each movement
- Export functionality to Excel

### 3. Admin Panel (Filament)
- Custom admin dashboard (`AdminDashboard.php`)
- Product resource with full CRUD
- Stock movement resource with full CRUD
- Accessible at `/admin` route

### 4. Authentication
- Laravel Breeze implementation
- User registration, login, password reset
- Email verification
- Profile management

### 5. Export Functionality
- Excel export for stock movements (`StockMovementsExport.php`)
- Route: `POST /admin/stock-movements/export`
- Uses maatwebsite/excel package

## Routes

### Web Routes (`routes/web.php`)
- `/` - Welcome page
- `/dashboard` - User dashboard (authenticated)
- `/admin` - Redirects to `/admin/dashboard`
- `/admin/stock-movements/export` - Export stock movements (POST)
- `/profile/*` - Profile management routes

### Filament Routes (Auto-generated)
- `/admin/dashboard` - Admin dashboard
- `/admin/products` - Product management
- `/admin/stock-movements` - Stock movement management

## Configuration Files

- `composer.json` - PHP dependencies and scripts
- `package.json` - Node.js dependencies
- `vite.config.js` - Vite build configuration
- `tailwind.config.js` - Tailwind CSS configuration
- `postcss.config.js` - PostCSS configuration
- `phpunit.xml` - PHPUnit test configuration

## Important Notes

1. **Stock Calculation**: Stock is automatically maintained on the Product model via StockMovement model events. The stock field is always current and should not be manually updated.

2. **Filament Admin**: The admin panel is configured via `app/Providers/Filament/AdminPanelProvider.php` and is accessible at `/admin` route.

3. **Export**: Stock movements can be exported to Excel via the dedicated export route and controller.

4. **Authentication**: Uses Laravel Breeze with standard authentication features.

5. **Build Process**: Uses Vite for asset compilation. Run `npm run dev` for development or `npm run build` for production.

