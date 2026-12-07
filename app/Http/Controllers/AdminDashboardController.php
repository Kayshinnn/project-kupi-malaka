<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // Proteksi Autentikasi: Hanya pengguna yang sudah login yang dapat mengakses Terminal Kasir
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengakses Terminal Kasir.');
        }

        // 1. Data menu & add-on untuk Assisted Ordering (pemesanan manual)
        $categories = DB::table('categories')->orderBy('sort_order')->get();
        $menus = DB::table('menus')->orderBy('name')->get()->map(function ($m) {
            $m->image_url = \App\Services\MenuImageService::getImage($m->name, $m->category_id);
            return $m;
        });
        $addons = DB::table('addons')->get()->groupBy('addon_type');

        // 2. Data transaksi kasir hari ini (same-day)
        // Admin hanya melihat pesanan hari ini yang belum dibayar dan yang sedang berlangsung (atau selesai hari ini)
        $todayOrders = DB::table('orders')
            ->whereDate('created_at', Carbon::today())
            ->orderBy('created_at', 'desc')
            ->get();

        // Ambil item untuk setiap order
        $orderIds = $todayOrders->pluck('id');
        $items = DB::table('order_items')->whereIn('order_id', $orderIds)->get()->groupBy('order_id');

        foreach ($todayOrders as $order) {
            $order->items = $items->get($order->id, collect());
        }

        // Hitung metrik kasir hari ini
        $waitingOrders = $todayOrders->where('status', 'Menunggu Pembayaran');
        $paidOrders = $todayOrders->where('status', 'Sudah Dibayar');
        $completedOrders = $todayOrders->where('status', 'Selesai');
        $canceledOrders = $todayOrders->where('status', 'Dibatalkan');

        return view('admin.dashboard', compact(
            'categories',
            'menus',
            'addons',
            'todayOrders',
            'waitingOrders',
            'paidOrders',
            'completedOrders',
            'canceledOrders'
        ));
    }

    public function createOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'order_type' => 'required|in:Dine In,Take Away',
            'table_number' => 'nullable|string|max:10',
            'payment_method' => 'required|in:Cash,QRIS',
            'items' => 'required|array|min:1',
        ]);

        $orderNumber = '#KM-' . rand(1000, 9999);
        while (DB::table('orders')->where('order_number', $orderNumber)->exists()) {
            $orderNumber = '#KM-' . rand(1000, 9999);
        }

        $totalAmount = 0;
        foreach ($request->items as $it) {
            $totalAmount += $it['subtotal'];
        }

        $orderId = DB::table('orders')->insertGetId([
            'order_number' => $orderNumber,
            'customer_name' => $validated['customer_name'],
            'table_number' => $validated['order_type'] === 'Dine In' ? ($validated['table_number'] ?: '01') : '-',
            'order_type' => $validated['order_type'],
            'payment_method' => $validated['payment_method'],
            'status' => 'Menunggu Pembayaran',
            'total_amount' => $totalAmount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($request->items as $it) {
            DB::table('order_items')->insert([
                'order_id' => $orderId,
                'menu_name' => $it['name'],
                'price' => $it['price'],
                'quantity' => $it['qty'],
                'subtotal' => $it['subtotal'],
                'addons_detail' => isset($it['addons']) && count($it['addons']) ? json_encode($it['addons']) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('activity_logs')->insert([
            'user_name' => 'Admin Kasir',
            'action' => "Membuat Pesanan Manual {$orderNumber}",
            'details' => "Pelanggan: {$validated['customer_name']} - Total: Rp " . number_format($totalAmount, 0, ',', '.'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat!',
            'order_number' => $orderNumber,
            'order_id' => $orderId
        ]);
    }

    public function confirmPayment($id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        if (!$order) {
            return back()->with('error', 'Pesanan tidak ditemukan.');
        }

        DB::table('orders')->where('id', $id)->update([
            'status' => 'Sudah Dibayar',
            'paid_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => 'Admin Kasir',
            'action' => "Konfirmasi Pembayaran {$order->order_number}",
            'details' => "Metode: {$order->payment_method} - Total: Rp " . number_format($order->total_amount, 0, ',', '.'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Pembayaran {$order->order_number} berhasil dikonfirmasi!");
    }

    public function completeOrder($id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        if (!$order) {
            return back()->with('error', 'Pesanan tidak ditemukan.');
        }

        DB::table('orders')->where('id', $id)->update([
            'status' => 'Selesai',
            'completed_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Pesanan {$order->order_number} telah diselesaikan!");
    }

    public function cancelOrder($id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        if (!$order) {
            return back()->with('error', 'Pesanan tidak ditemukan.');
        }

        // Sesuai PRD 5.5: Hanya bisa membatalkan pesanan yang belum diproses (Menunggu Pembayaran)
        if ($order->status !== 'Menunggu Pembayaran') {
            return back()->with('error', 'Pesanan yang sudah dibayar atau diproses tidak dapat dibatalkan sepihak.');
        }

        DB::table('orders')->where('id', $id)->update([
            'status' => 'Dibatalkan',
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => 'Admin Kasir',
            'action' => "Membatalkan Pesanan {$order->order_number}",
            'details' => "Alasan: Dibatalkan sebelum pembayaran diproses.",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Pesanan {$order->order_number} berhasil dibatalkan.");
    }

    public function toggleAvailability($id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if (!$menu) {
            return back()->with('error', 'Menu tidak ditemukan.');
        }

        $newStatus = !$menu->is_available;
        DB::table('menus')->where('id', $id)->update([
            'is_available' => $newStatus,
            'updated_at' => now(),
        ]);

        $statusText = $newStatus ? 'Tersedia' : 'Habis (Sold Out)';
        DB::table('activity_logs')->insert([
            'user_name' => 'Admin Kasir',
            'action' => "Ubah Ketersediaan Menu {$menu->name}",
            'details' => "Status diubah menjadi: {$statusText}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Menu {$menu->name} ditandai sebagai {$statusText}.");
    }
}
