<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;

class KupiMalakaIntegrationTest extends TestCase
{
    public function test_customer_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Kupi Malaka');
    }

    public function test_admin_dashboard_renders_successfully(): void
    {
        $response = $this->get('/admin');
        $response->assertStatus(200);
        $response->assertSee('Admin & Kasir Terminal');
    }

    public function test_owner_dashboard_renders_successfully(): void
    {
        $response = $this->get('/owner');
        $response->assertStatus(200);
        $response->assertSee('Owner Portal');
    }

    public function test_customer_can_place_order_and_admin_sees_it(): void
    {
        // 1. Pelanggan membuat pesanan baru
        $orderData = [
            'customer_name' => 'Budi Santoso',
            'order_type' => 'Dine In',
            'table_number' => '05',
            'payment_method' => 'Cash',
            'total_amount' => 45000,
            'items' => [
                [
                    'name' => 'Nasi Goreng Ayam Bawang',
                    'price' => 23000,
                    'qty' => 1,
                    'unit' => 26000,
                    'subtotal' => 26000,
                    'addons' => [
                        ['n' => 'Telur', 'p' => 3000, 'q' => 1]
                    ]
                ],
                [
                    'name' => 'Kopi Susu Malaka',
                    'price' => 16000,
                    'qty' => 1,
                    'unit' => 16000,
                    'subtotal' => 16000,
                    'addons' => []
                ]
            ]
        ];

        $response = $this->postJson('/customer/orders', $orderData);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'Menunggu Pembayaran'
        ]);

        $orderNumber = $response->json('order_number');
        $orderId = $response->json('order_id');

        // Pastikan order masuk ke tabel orders dan order_items
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'order_number' => $orderNumber,
            'customer_name' => 'Budi Santoso',
            'table_number' => '05',
            'payment_method' => 'Cash',
            'status' => 'Menunggu Pembayaran',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'menu_name' => 'Nasi Goreng Ayam Bawang',
        ]);

        // Pastikan log aktivitas tercatat
        $this->assertDatabaseHas('activity_logs', [
            'action' => "Pesanan Baru Masuk {$orderNumber}",
        ]);

        // 2. Admin melihat pesanan di dashboard kasir
        $adminResponse = $this->get('/admin');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee($orderNumber);
        $adminResponse->assertSee('Budi Santoso');

        // 3. Admin konfirmasi pembayaran kasir
        $confirmResponse = $this->post("/admin/orders/{$orderId}/confirm-payment");
        $confirmResponse->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'Sudah Dibayar',
        ]);

        // 4. Admin selesaikan pesanan
        $completeResponse = $this->post("/admin/orders/{$orderId}/complete");
        $completeResponse->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'Selesai',
        ]);

        // 5. Owner dashboard melihat transaksi selesai dalam total pendapatan
        $ownerResponse = $this->get('/owner');
        $ownerResponse->assertStatus(200);
        $ownerResponse->assertSee($orderNumber);
    }
}
