<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $categories = DB::table('categories')->orderBy('sort_order')->get();
        $menus = DB::table('menus')->where('is_available', true)->orderBy('name')->get();
        $addons = DB::table('addons')->get()->groupBy('addon_type');
        $tableNumber = $request->query('meja', '-');

        $categoriesJson = $categories->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'g' => $c->group,
                'a' => $c->addon_type,
            ];
        })->values()->toArray();

        $addonsJson = [];
        foreach ($addons as $type => $groupAddons) {
            $addonsJson[$type] = $groupAddons->map(function ($a) {
                return ['n' => $a->name, 'p' => (int) $a->price];
            })->values()->toArray();
        }

        $menusJson = $menus->map(function ($m) {
            $excluded = [];
            if (!empty($m->excluded_addons)) {
                if (is_array($m->excluded_addons)) {
                    $excluded = $m->excluded_addons;
                } else {
                    $decoded = json_decode($m->excluded_addons, true);
                    if (is_array($decoded)) {
                        $excluded = $decoded;
                    }
                }
            }
            return [
                'id' => $m->id,
                'cat' => $m->category_id,
                'n' => $m->name,
                'p' => (int) $m->price,
                'd' => $m->description ?? '',
                'x' => $excluded,
                'img' => \App\Services\MenuImageService::getImage($m->name, $m->category_id),
            ];
        })->values()->toArray();

        return view('pelanggan.index', compact(
            'categories',
            'menus',
            'addons',
            'categoriesJson',
            'addonsJson',
            'menusJson',
            'tableNumber'
        ));
    }

    public function createOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:100',
            'order_type' => 'required|in:Dine In,Take Away',
            'table_number' => 'nullable|string|max:20',
            'payment_method' => 'required|in:Cash,QRIS',
            'items' => 'required|array|min:1',
            'total_amount' => 'nullable|numeric',
        ]);

        $orderNumber = '#KM-' . rand(1000, 9999);
        while (DB::table('orders')->where('order_number', $orderNumber)->exists()) {
            $orderNumber = '#KM-' . rand(1000, 9999);
        }

        $totalAmount = 0;
        foreach ($request->items as $it) {
            $subtotal = $it['subtotal'] ?? (($it['unit'] ?? $it['price'] ?? 0) * ($it['qty'] ?? 1));
            $totalAmount += $subtotal;
        }

        $table = $validated['order_type'] === 'Dine In' ? ($validated['table_number'] ?: '-') : '-';

        $orderId = DB::table('orders')->insertGetId([
            'order_number' => $orderNumber,
            'customer_name' => $validated['customer_name'],
            'table_number' => $table,
            'order_type' => $validated['order_type'],
            'payment_method' => $validated['payment_method'],
            'status' => 'Menunggu Pembayaran',
            'total_amount' => $totalAmount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($request->items as $it) {
            $menuName = $it['name'] ?? ($it['item']['n'] ?? 'Menu');
            $price = $it['price'] ?? ($it['item']['p'] ?? 0);
            $qty = $it['qty'] ?? ($it['q'] ?? 1);
            $subtotal = $it['subtotal'] ?? (($it['unit'] ?? $price) * $qty);

            $addonsList = [];
            if (isset($it['addons']) && is_array($it['addons'])) {
                foreach ($it['addons'] as $ad) {
                    $addonsList[] = [
                        'name' => $ad['n'] ?? ($ad['name'] ?? ''),
                        'price' => $ad['p'] ?? ($ad['price'] ?? 0),
                        'qty' => $ad['q'] ?? ($ad['qty'] ?? 1)
                    ];
                }
            }

            DB::table('order_items')->insert([
                'order_id' => $orderId,
                'menu_name' => $menuName,
                'price' => $price,
                'quantity' => $qty,
                'subtotal' => $subtotal,
                'addons_detail' => count($addonsList) ? json_encode($addonsList) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('activity_logs')->insert([
            'user_name' => 'Pelanggan (' . $validated['customer_name'] . ')',
            'action' => "Pesanan Baru Masuk {$orderNumber}",
            'details' => "Tipe: {$validated['order_type']} | Meja: {$table} | Bayar: {$validated['payment_method']} | Total: Rp " . number_format($totalAmount, 0, ',', '.'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Auto-generate QRIS if payment method is QRIS
        $qrCodeUrl = null;
        $midtransTransactionId = null;
        $qrError = null;
        if ($validated['payment_method'] === 'QRIS') {
            try {
                $midtransCtrl = new MidtransController();
                // Build a fake Request-like call internally
                $qrisResponse = $midtransCtrl->generateQrisForOrder($orderId, $orderNumber, $totalAmount, $validated['customer_name']);
                $qrCodeUrl = $qrisResponse['qr_code_url'] ?? null;
                $midtransTransactionId = $qrisResponse['midtrans_transaction_id'] ?? null;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Auto QRIS gen failed: ' . $e->getMessage());
                if (str_contains($e->getMessage(), '402') || str_contains($e->getMessage(), 'not activated')) {
                    $qrError = 'Layanan QRIS belum aktif di akun Midtrans Production Anda (Error 402: Payment channel is not activated). Harap aktifkan metode pembayaran QRIS di Dashboard Midtrans (menu Payment Methods) atau pilih Bayar Tunai di Kasir.';
                } else {
                    $qrError = 'Gagal membuat QRIS: ' . $e->getMessage();
                }
            }
        }

        return response()->json([
            'success'      => true,
            'message'      => 'Pesanan berhasil dikirim ke kasir!',
            'order_id'     => $orderId,
            'order_number' => $orderNumber,
            'status'       => 'Menunggu Pembayaran',
            'total_amount' => $totalAmount,
            'qr_code_url'  => $qrCodeUrl,
            'qr_error'     => $qrError,
            'midtrans_transaction_id' => $midtransTransactionId,
        ]);
    }

    public function simulatePayment(Request $request, $orderIdentifier)
    {
        $order = DB::table('orders')
            ->where('id', $orderIdentifier)
            ->orWhere('order_number', $orderIdentifier)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        DB::table('orders')->where('id', $order->id)->update([
            'status' => 'Sudah Dibayar',
            'paid_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => 'Pelanggan (' . $order->customer_name . ')',
            'action' => "Simulasi Bayar QRIS {$order->order_number}",
            'details' => "Pembayaran QRIS Rp " . number_format($order->total_amount, 0, ',', '.'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Pembayaran {$order->order_number} berhasil dikonfirmasi!",
            'order_number' => $order->order_number
        ]);
    }

    public function switchToCash(Request $request, $orderIdentifier)
    {
        $order = DB::table('orders')
            ->where('id', $orderIdentifier)
            ->orWhere('order_number', $orderIdentifier)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        DB::table('orders')->where('id', $order->id)->update([
            'payment_method' => 'Cash',
            'updated_at'     => now(),
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Metode pembayaran dialihkan ke Tunai di Kasir.',
            'order_number' => $order->order_number
        ]);
    }
}
