<?php

namespace Tests\Feature;

use App\Models\SalesOrder;
use App\Models\User;
use App\Models\Product;
use App\Models\SalesOrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_download_invoice()
    {
        // Create a user and authenticate
        $user = User::factory()->create();
        
        // Create a product
        $product = Product::create([
            'sku' => 'TEST-SKU',
            'name' => 'Test Product',
            'category' => 'Test',
            'size' => 'M',
            'color' => 'Red',
            'cost_price' => 100,
            'selling_price' => 200,
            'stock' => 10,
        ]);

        // Create a sales order
        $order = SalesOrder::create([
            'order_id' => 'ORD-123',
            'buyer_name' => 'John Doe',
            'platform' => 'shopee',
            'status' => 'pending',
            'total_amount' => 200,
            'platform_deduction' => 10,
            'actual_income' => 190,
            'order_date' => now(),
        ]);

        // Create a sales order item
        SalesOrderItem::create([
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'cost_price' => 100,
            'selling_price' => 200,
            'subtotal' => 200,
        ]);

        $response = $this->actingAs($user)->get(route('admin.sales-orders.invoice', $order));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('Content-Disposition', 'attachment; filename=Invoice-ORD-123.pdf');
    }

    public function test_unauthenticated_user_cannot_download_invoice()
    {
        $order = SalesOrder::factory()->create();

        $response = $this->get(route('admin.sales-orders.invoice', $order));

        $response->assertRedirect('/login');
    }
}
