<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class KitchenController extends Controller
{
    /**
     * Pastikan skema database memiliki kolom dan akun yang dibutuhkan KDS
     */
    public static function ensureDatabaseSetup(): void
    {
        try {
            // Clean up reset flag jika dipanggil
            if (request()->has('reset_orders') && request()->get('reset_orders') == '1') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                DB::table('order_items')->truncate();
                DB::table('orders')->truncate();
                DB::table('activity_logs')->truncate();
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }

            // 1. Tambah kolom kitchen_notes / kitchen_status jika belum ada di tabel orders
            if (Schema::hasTable('orders')) {
                if (!Schema::hasColumn('orders', 'kitchen_status')) {
                    Schema::table('orders', function ($table) {
                        $table->string('kitchen_status')->default('Menunggu Diproses')->after('status');
                    });
                }
                if (!Schema::hasColumn('orders', 'kitchen_alert')) {
                    Schema::table('orders', function ($table) {
                        $table->text('kitchen_alert')->nullable()->after('kitchen_status');
                    });
                }
                if (!Schema::hasColumn('orders', 'customer_notes')) {
                    Schema::table('orders', function ($table) {
                        $table->text('customer_notes')->nullable()->after('kitchen_alert');
                    });
                }
            }

            // 2. Tambah kolom notes di order_items jika belum ada
            if (Schema::hasTable('order_items')) {
                if (!Schema::hasColumn('order_items', 'notes')) {
                    Schema::table('order_items', function ($table) {
                        $table->string('notes')->nullable()->after('addons_detail');
                    });
                }
            }

            // 3. Pastikan user Dapur (Koki & Barista) tersedia di tabel users
            if (Schema::hasTable('users')) {
                $dapurUser = DB::table('users')->where('email', 'dapur@kupimalaka.com')->first();
                if (!$dapurUser) {
                    DB::table('users')->insert([
                        'name' => 'Dapur Kupi Malaka',
                        'email' => 'dapur@kupimalaka.com',
                        'password' => \Illuminate\Support\Facades\Hash::make('dapur123'),
                        'role' => 'dapur',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else if (!isset($dapurUser->role) || $dapurUser->role !== 'dapur') {
                    DB::table('users')->where('email', 'dapur@kupimalaka.com')->update([
                        'role' => 'dapur',
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Kitchen setup error: ' . $e->getMessage());
        }
    }

    /**
     * Tampilan Utama Kitchen Display System (KDS)
     */
    public function index()
    {
        self::ensureDatabaseSetup();

        // Autentikasi: Hanya staf dapur atau admin/owner yang login yang dapat membuka KDS
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', 'Silakan login dengan akun dapur untuk mengakses Kitchen Display System.');
        }

        return view('kitchen.index');
    }

    /**
     * API Real-time Antrean KDS (FIFO)
     * Hanya mengambil pesanan yang sudah dibayar (Sudah Dibayar) dan belum Selesai/Dibatalkan
     */
    public function getActiveQueue()
    {
        self::ensureDatabaseSetup();

        // Sesuai PRD Section 6 & 7 dan Aturan Reset Harian:
        // Antrean FIFO berdasarkan waktu konfirmasi pembayaran (paid_at), bukan saat mulai pesan.
        // Pesanan yang belum dibayar TIDAK tampil di KDS.
        // Pesanan selesai langsung dikeluarkan dari antrean aktif.
        // RESET HARIAN: Pesanan pada tanggal yang berbeda (hari kemarin/lampau) tidak akan muncul di layar.
        // Hanya pesanan pada tanggal HARI INI (same-day) yang aktif diproses di KDS.
        $orders = DB::table('orders')
            ->where('status', 'Sudah Dibayar')
            ->whereDate('created_at', Carbon::today())
            ->orderByRaw('COALESCE(paid_at, created_at) ASC, id ASC')
            ->get();

        $orderIds = $orders->pluck('id');
        $items = DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->get();

        // Ambil pemetaan kategori menu untuk memisahkan Makanan dan Minuman secara visual
        $menus = DB::table('menus')
            ->join('categories', 'menus.category_id', '=', 'categories.id')
            ->select('menus.name as menu_name', 'categories.group as group_name')
            ->get()
            ->keyBy('menu_name');

        // Kelompokkan item per order dan pisahkan ke grup Makanan, Minuman, Lainnya
        $groupedItems = [];
        foreach ($items as $it) {
            $catGroup = 'Makanan'; // Default jika tidak ditemukan
            if (isset($menus[$it->menu_name])) {
                $catGroup = $menus[$it->menu_name]->group_name;
            } else {
                // Heuristik nama
                $lowerName = strtolower($it->menu_name);
                if (str_contains($lowerName, 'kopi') || str_contains($lowerName, 'coffee') || str_contains($lowerName, 'tea') || str_contains($lowerName, 'teh') || str_contains($lowerName, 'latte') || str_contains($lowerName, 'jeruk') || str_contains($lowerName, 'milo') || str_contains($lowerName, 'matcha') || str_contains($lowerName, 'coklat') || str_contains($lowerName, 'red velvet')) {
                    $catGroup = 'Minuman';
                }
            }

            $addons = [];
            if (!empty($it->addons_detail)) {
                $decoded = json_decode($it->addons_detail, true);
                if (is_array($decoded)) {
                    $addons = $decoded;
                }
            }

            $groupedItems[$it->order_id][] = [
                'id' => $it->id,
                'name' => $it->menu_name,
                'quantity' => $it->quantity,
                'group' => $catGroup, // 'Makanan' atau 'Minuman'
                'addons' => $addons,
                'notes' => $it->notes ?? null
            ];
        }

        $formattedOrders = [];
        $serverNow = Carbon::now('Asia/Jakarta');

        foreach ($orders as $ord) {
            $ordItems = $groupedItems[$ord->id] ?? [];
            $makananItems = array_values(array_filter($ordItems, fn($i) => $i['group'] === 'Makanan' || $i['group'] === 'Lainnya'));
            $minumanItems = array_values(array_filter($ordItems, fn($i) => $i['group'] === 'Minuman'));

            $rawTime = $ord->paid_at ?: $ord->created_at;
            $paidTimestamp = Carbon::parse($rawTime)->timezone('Asia/Jakarta');
            $waitMinutes = (int) floor(max(0, $paidTimestamp->diffInMinutes($serverNow)));
            $waitSeconds = (int) floor(max(0, $paidTimestamp->diffInSeconds($serverNow)));

            $formattedOrders[] = [
                'id' => $ord->id,
                'order_number' => $ord->order_number,
                'customer_name' => $ord->customer_name,
                'table_number' => $ord->table_number,
                'order_type' => $ord->order_type,
                'payment_method' => $ord->payment_method,
                'status' => $ord->status,
                'kitchen_status' => $ord->kitchen_status ?? 'Menunggu Diproses',
                'kitchen_alert' => $ord->kitchen_alert ?? null,
                'customer_notes' => $ord->customer_notes ?? null,
                'paid_at' => $paidTimestamp->toIso8601String(),
                'paid_time_formatted' => $paidTimestamp->format('H:i') . ' WIB',
                'wait_minutes' => $waitMinutes,
                'wait_seconds' => $waitSeconds,
                'makanan_items' => $makananItems,
                'minuman_items' => $minumanItems,
                'all_items' => $ordItems,
                'total_items_count' => count($ordItems),
            ];
        }

        return response()->json([
            'success' => true,
            'server_time' => $serverNow->toIso8601String(),
            'total_active_orders' => count($formattedOrders),
            'orders' => $formattedOrders,
        ]);
    }

    /**
     * Staf Dapur Melaporkan Kendala / Bahan Habis ke Admin (PRD Section 12)
     */
    public function reportIssue(Request $request, $id)
    {
        $request->validate([
            'issue_message' => 'required|string|max:255'
        ]);

        $order = DB::table('orders')->where('id', $id)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $msg = trim($request->input('issue_message'));

        DB::table('orders')->where('id', $id)->update([
            'kitchen_alert' => $msg,
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => 'Dapur (Koki/Barista)',
            'action' => "Kendala Dapur {$order->order_number}",
            'details' => $msg,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pemberitahuan kendala berhasil dikirimkan ke Admin Kasir.'
        ]);
    }

    /**
     * Staf Dapur menandai status pesanan menjadi 'Siap Disajikan'
     * (Sesuai PRD Section 9: status visual pesanan sebelum Admin menandai Selesai)
     */
    public function markReady(Request $request, $id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $newStatus = $order->kitchen_status === 'Siap Disajikan' ? 'Menunggu Diproses' : 'Siap Disajikan';

        DB::table('orders')->where('id', $id)->update([
            'kitchen_status' => $newStatus,
            'updated_at' => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => 'Dapur (Koki/Barista)',
            'action' => "Status KDS {$order->order_number}",
            'details' => "Status dapur diubah menjadi: {$newStatus}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'kitchen_status' => $newStatus,
            'message' => "Pesanan {$order->order_number} ditandai sebagai {$newStatus}."
        ]);
    }

    /**
     * Fitur Reset / Bersihkan Seluruh Data Transaksi Pesanan
     * Menghapus seluruh tabel orders, order_items, dan log aktivitas transaksi pesanan.
     */
    public function resetAllOrders()
    {
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            DB::table('order_items')->truncate();
            DB::table('orders')->truncate();
            DB::table('activity_logs')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            return response()->json([
                'success' => true,
                'message' => 'Seluruh data pesanan dan riwayat penjualan berhasil dibersihkan.'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mereset pesanan: ' . $e->getMessage()
            ], 500);
        }
    }
}
