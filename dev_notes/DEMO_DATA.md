# Demo Data Management

## Seeding Demo Data

To populate the database with realistic demo data for training and testing:

```bash
php artisan db:seed --class=DemoDataSeeder
```

This will create:
- **10 realistic clothing products** (T-shirts, dresses, jeans, jackets, accessories)
- **Stock movement history** simulating:
  - Initial supplier delivery (2 weeks ago)
  - Multiple Shopee live selling sessions
  - Restocking events
  - Individual online orders
- **Active reservations** for pending customer orders

## Resetting Demo Data

To completely reset and refresh the demo data:

```bash
# Fresh migration (WARNING: Deletes all data)
php artisan migrate:fresh

# Seed demo data
php artisan db:seed --class=DemoDataSeeder
```

## What Gets Created

### Products (10 items)
- Basic Cotton T-Shirt (Black, M)
- Basic Cotton T-Shirt (White, L)
- Premium Cotton T-Shirt (Navy, S)
- Floral Summer Dress (M)
- Little Black Dress (L)
- Skinny Jeans (Blue, 30)
- Skinny Jeans (Black, 32)
- Denim Jacket (M)
- Leather Jacket (L)
- Silk Scarf (One Size)

### Stock Movements
- Initial stock-in events (20-50 units per product)
- 3 simulated live selling sessions with varying quantities
- Restock events
- Individual sales

### Reservations
- 2-3 pending reservations on products with sufficient stock
- Created at different times to simulate real workflow

## Verifying Demo Data

After seeding, you can verify the data in Filament:

1. Navigate to `/admin/products` - View all products with current stock levels
2. Navigate to `/admin/stock-movements` - See complete movement history
3. Navigate to `/admin/reservations` - View pending reservations

Look for:
- ✅ Products with varying stock levels (some low, some in stock)
- ✅ Color-coded stock indicators (red/yellow/green)
- ✅ Complete audit trail of all movements
- ✅ Realistic timestamps spanning 2 weeks

## Use Cases

### Training New Users
Use the demo data to train business partners on:
- How to check stock levels before live selling
- How to record stock-out during live sessions
- How to process restocking
- How to manage reservations

### Testing Features
Use the demo data to test:
- Low stock filters and alerts
- Stock movement history
- Reservation workflows
- Excel export functionality

### Development
Use the demo data for:
- UI/UX testing
- Performance testing with realistic data
- Feature development and debugging
