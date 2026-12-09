<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;

class OwnerDashboardController extends Controller
{
    public function index(Request $request)
    {
        // Proteksi Otorisasi: Wajib login & Hanya role 'owner' yang diizinkan (Admin Kasir Ditolak)
        if (!auth()->check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk mengakses Portal Owner.');
        }

        if (auth()->user()->role !== 'owner') {
            return redirect()->route('admin.dashboard')->with('error', 'Akses Ditolak: Anda masuk sebagai Admin Kasir dan tidak memiliki izin wewenang untuk membuka Portal Owner.');
        }

        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonth = Carbon::now()->subMonth()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

        // ========================================================
        // 1. KPI & STATISTIK PENJUALAN
        // ========================================================
        $totalRevenueAll = DB::table('orders')->whereIn('status', ['Sudah Dibayar', 'Selesai'])->sum('total_amount');
        $totalTransactionsAll = DB::table('orders')->whereIn('status', ['Sudah Dibayar', 'Selesai'])->count();

        $todayOrders = DB::table('orders')->whereDate('created_at', $today)->get();
        $todayRevenue = $todayOrders->whereIn('status', ['Sudah Dibayar', 'Selesai'])->sum('total_amount');
        $todayCount = $todayOrders->count();
        $todayCompleted = $todayOrders->where('status', 'Selesai')->count();
        $todayCanceled = $todayOrders->where('status', 'Dibatalkan')->count();

        $revenueCash = DB::table('orders')
            ->whereIn('status', ['Sudah Dibayar', 'Selesai'])
            ->where('payment_method', 'Cash')
            ->sum('total_amount');
        $revenueQRIS = DB::table('orders')
            ->whereIn('status', ['Sudah Dibayar', 'Selesai'])
            ->where('payment_method', 'QRIS')
            ->sum('total_amount');

        $thisMonthRevenue = DB::table('orders')
            ->whereIn('status', ['Sudah Dibayar', 'Selesai'])
            ->where('created_at', '>=', $thisMonth)
            ->sum('total_amount');

        $lastMonthRevenue = DB::table('orders')
            ->whereIn('status', ['Sudah Dibayar', 'Selesai'])
            ->whereBetween('created_at', [$lastMonth, $lastMonthEnd])
            ->sum('total_amount');

        // Menu Terlaris & Paling Sedikit
        $menuStats = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status', ['Sudah Dibayar', 'Selesai'])
            ->select(
                'order_items.menu_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal) as total_revenue')
            )
            ->groupBy('order_items.menu_name')
            ->orderBy('total_qty', 'desc')
            ->get();

        $topSelling = $menuStats->take(5);
        $leastSelling = $menuStats->sortBy('total_qty')->take(5);

        // Laporan Transaksi Penjualan
        $query = DB::table('orders')->orderBy('created_at', 'desc');

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ]);
        } elseif ($request->filter_period === 'today') {
            $query->whereDate('created_at', $today);
        } elseif ($request->filter_period === 'month') {
            $query->where('created_at', '>=', $thisMonth);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->paginate(20)->withQueryString();

        // ========================================================
        // 2. BELANJA HARIAN & PENGELUARAN (PRD FR-01 s/d FR-35)
        // ========================================================
        $todayExpense = DB::table('expense_transactions')
            ->whereDate('transaction_date', $today)
            ->where('status', 'tersimpan')
            ->sum('total_amount');

        $weekExpense = DB::table('expense_transactions')
            ->whereBetween('transaction_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->where('status', 'tersimpan')
            ->sum('total_amount');

        $monthExpense = DB::table('expense_transactions')
            ->where('transaction_date', '>=', $thisMonth)
            ->where('status', 'tersimpan')
            ->sum('total_amount');

        $totalExpenseAll = DB::table('expense_transactions')
            ->where('status', 'tersimpan')
            ->sum('total_amount');

        $expenseCountToday = DB::table('expense_transactions')
            ->whereDate('transaction_date', $today)
            ->count();

        $expenseCountAll = DB::table('expense_transactions')
            ->where('status', 'tersimpan')
            ->count();

        $draftCount = DB::table('expense_transactions')
            ->where('status', 'draft')
            ->count();

        // Ringkasan Pengeluaran per Kategori
        $categoryExpenses = DB::table('expense_items')
            ->join('expense_transactions', 'expense_items.transaction_id', '=', 'expense_transactions.id')
            ->where('expense_transactions.status', 'tersimpan')
            ->select('expense_items.category', DB::raw('SUM(expense_items.total_price) as total_amount'))
            ->groupBy('expense_items.category')
            ->get();

        // Data Grafik Belanja 7 Hari Terakhir
        $expenseChartLabels = [];
        $expenseChartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $expenseChartLabels[] = $d->translatedFormat('d M');
            $val = DB::table('expense_transactions')
                ->whereDate('transaction_date', $d)
                ->where('status', 'tersimpan')
                ->sum('total_amount');
            $expenseChartValues[] = (int) $val;
        }

        // Top 5 Bahan Paling Sering Dibeli (FR-23)
        $topBoughtIngredients = DB::table('expense_items')
            ->join('expense_transactions', 'expense_items.transaction_id', '=', 'expense_transactions.id')
            ->where('expense_transactions.status', 'tersimpan')
            ->select(
                'expense_items.item_name',
                'expense_items.category',
                'expense_items.unit',
                DB::raw('COUNT(expense_items.id) as buy_count'),
                DB::raw('SUM(expense_items.quantity) as total_qty'),
                DB::raw('SUM(expense_items.total_price) as total_cost')
            )
            ->groupBy('expense_items.item_name', 'expense_items.category', 'expense_items.unit')
            ->orderBy('total_qty', 'desc')
            ->take(5)
            ->get();

        // Peringatan Stok Menipis (FR-31)
        $lowStockIngredients = DB::table('ingredients')
            ->whereRaw('current_stock <= minimum_stock')
            ->orderBy('current_stock', 'asc')
            ->get();

        // Semua Bahan (untuk dropdown input belanja & tab stok)
        $allIngredients = DB::table('ingredients')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        // Query Riwayat Belanja (FR-16, FR-17, FR-20)
        $expQuery = DB::table('expense_transactions')->orderBy('transaction_date', 'desc');

        if ($request->filled('exp_search')) {
            $s = trim($request->exp_search);
            $expQuery->where(function ($q) use ($s) {
                $q->where('transaction_number', 'like', "%$s%")
                  ->orWhere('buyer_name', 'like', "%$s%")
                  ->orWhere('notes', 'like', "%$s%")
                  ->orWhereExists(function ($sub) use ($s) {
                      $sub->select(DB::raw(1))
                          ->from('expense_items')
                          ->whereColumn('expense_items.transaction_id', 'expense_transactions.id')
                          ->where('item_name', 'like', "%$s%");
                  });
            });
        }

        if ($request->filled('exp_start') && $request->filled('exp_end')) {
            $expQuery->whereBetween('transaction_date', [
                Carbon::parse($request->exp_start)->startOfDay(),
                Carbon::parse($request->exp_end)->endOfDay()
            ]);
        } elseif ($request->exp_period === 'today') {
            $expQuery->whereDate('transaction_date', $today);
        } elseif ($request->exp_period === 'week') {
            $expQuery->whereBetween('transaction_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        } elseif ($request->exp_period === 'month') {
            $expQuery->where('transaction_date', '>=', $thisMonth);
        }

        if ($request->filled('exp_status')) {
            $expQuery->where('status', $request->exp_status);
        }

        if ($request->filled('exp_payment')) {
            $expQuery->where('payment_method', $request->exp_payment);
        }

        $expenseTransactions = $expQuery->get();
        foreach ($expenseTransactions as $et) {
            $et->items = DB::table('expense_items')->where('transaction_id', $et->id)->get();
        }

        // Riwayat Mutasi Stok Terakhir
        $recentMutations = DB::table('stock_mutations')
            ->join('ingredients', 'stock_mutations.ingredient_id', '=', 'ingredients.id')
            ->select('stock_mutations.*', 'ingredients.name as ingredient_name', 'ingredients.unit')
            ->orderBy('stock_mutations.created_at', 'desc')
            ->take(25)
            ->get();

        // Kategori & Satuan Standar
        $expenseCategories = [
            'Bahan Baku Makanan',
            'Bahan Minuman',
            'Operasional & Kebersihan',
            'Kemasan & Perlengkapan'
        ];
        $expenseUnits = ['kg', 'g', 'L', 'ml', 'pcs', 'pack', 'ikat', 'kaleng', 'botol', 'pouch', 'dus'];

        // ========================================================
        // 3. MASTER MENU & ACTIVITY LOGS
        // ========================================================
        $categories = DB::table('categories')->orderBy('sort_order')->get();
        $menus = DB::table('menus')->orderBy('category_id')->orderBy('name')->get();
        $addons = DB::table('addons')->get();
        $activityLogs = DB::table('activity_logs')->orderBy('created_at', 'desc')->take(20)->get();

        $baseOrderUrl = 'https://kupimalaka.securehub25.my.id/order';
        $tables = [];
        for ($i = 1; $i <= 18; $i++) {
            $tableNum = str_pad($i, 2, '0', STR_PAD_LEFT);
            $tables[] = [
                'table_number' => $tableNum,
                'label' => 'Meja ' . $tableNum,
                'is_vip' => false,
                'url' => $baseOrderUrl . '?meja=' . $tableNum,
            ];
        }
        foreach (['VIP 1', 'VIP 2'] as $vipName) {
            $tables[] = [
                'table_number' => $vipName,
                'label' => 'Meja ' . $vipName,
                'is_vip' => true,
                'url' => $baseOrderUrl . '?meja=' . rawurlencode($vipName),
            ];
        }

        return view('owner.dashboard', compact(
            'totalRevenueAll',
            'totalTransactionsAll',
            'todayRevenue',
            'todayCount',
            'todayCompleted',
            'todayCanceled',
            'revenueCash',
            'revenueQRIS',
            'thisMonthRevenue',
            'lastMonthRevenue',
            'topSelling',
            'leastSelling',
            'transactions',
            'categories',
            'menus',
            'addons',
            'activityLogs',
            'tables',
            // Belanja Harian Data
            'todayExpense',
            'weekExpense',
            'monthExpense',
            'totalExpenseAll',
            'expenseCountToday',
            'expenseCountAll',
            'draftCount',
            'categoryExpenses',
            'expenseChartLabels',
            'expenseChartValues',
            'topBoughtIngredients',
            'lowStockIngredients',
            'allIngredients',
            'expenseTransactions',
            'recentMutations',
            'expenseCategories',
            'expenseUnits'
        ));
    }

    // ========================================================
    // FITUR BELANJA HARIAN: STORE TRANSAKSI (FR-01 s/d FR-11, FR-29)
    // ========================================================
    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'buyer_name'       => 'required|string|max:100',
            'payment_method'   => 'required|string|in:Tunai,Transfer Bank',
            'status'           => 'required|string|in:tersimpan,draft',
            'notes'            => 'nullable|string',
            'receipt_photo'    => 'nullable|image|max:5120', // max 5MB
            'items'            => 'required|array|min:1',
            'items.*.item_name'=> 'required|string|max:150',
            'items.*.category' => 'required|string|max:100',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit'     => 'required|string|max:50',
            'items.*.total_price' => 'required|numeric|min:0',
            'items.*.unit_price'  => 'nullable|numeric|min:0',
            'items.*.ingredient_id' => 'nullable|integer',
        ]);

        // Generate Transaction Number (TRX-BLJ-YYYYMMDD-XXXX)
        $dateStr = Carbon::parse($validated['transaction_date'])->format('Ymd');
        $countToday = DB::table('expense_transactions')
            ->whereDate('transaction_date', Carbon::parse($validated['transaction_date']))
            ->count() + 1;
        $trxNumber = 'TRX-BLJ-' . $dateStr . '-' . str_pad($countToday, 4, '0', STR_PAD_LEFT);

        // Upload Nota Bukti Pembelian (Opsional - FR-10)
        $receiptPath = null;
        if ($request->hasFile('receipt_photo')) {
            $file = $request->file('receipt_photo');
            $fileName = 'nota_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/receipts'), $fileName);
            $receiptPath = 'uploads/receipts/' . $fileName;
        }

        // Hitung total pengeluaran
        $totalAmount = 0;
        foreach ($validated['items'] as $item) {
            $totalAmount += (float) $item['total_price'];
        }

        $trxId = DB::table('expense_transactions')->insertGetId([
            'transaction_number' => $trxNumber,
            'transaction_date'   => $validated['transaction_date'],
            'buyer_name'         => $validated['buyer_name'],
            'payment_method'     => $validated['payment_method'],
            'total_amount'       => $totalAmount,
            'status'             => $validated['status'],
            'receipt_photo'      => $receiptPath,
            'notes'              => $validated['notes'] ?? null,
            'created_by'         => auth()->id(),
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // Simpan setiap item bahan & integrasi stok
        foreach ($validated['items'] as $item) {
            $qty = (float) $item['quantity'];
            $totalItem = (float) $item['total_price'];
            $unitPrice = (!empty($item['unit_price']) && (float)$item['unit_price'] > 0)
                ? (float) $item['unit_price']
                : ($qty > 0 ? round($totalItem / $qty, 2) : 0);

            $ingredientId = !empty($item['ingredient_id']) ? (int) $item['ingredient_id'] : null;

            // Jika bahan baru belum ada di database, buat otomatis (FR-03)
            if (!$ingredientId) {
                $existingIng = DB::table('ingredients')
                    ->where('name', trim($item['item_name']))
                    ->first();
                if ($existingIng) {
                    $ingredientId = $existingIng->id;
                } else {
                    $ingredientId = DB::table('ingredients')->insertGetId([
                        'name'                 => trim($item['item_name']),
                        'category'             => $item['category'],
                        'unit'                 => $item['unit'],
                        'current_stock'        => 0,
                        'minimum_stock'        => 5,
                        'last_purchased_price' => $unitPrice,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]);
                }
            }

            // Insert detail item belanja
            DB::table('expense_items')->insert([
                'transaction_id' => $trxId,
                'ingredient_id'  => $ingredientId,
                'item_name'      => trim($item['item_name']),
                'category'       => $item['category'],
                'quantity'       => $qty,
                'unit'           => $item['unit'],
                'unit_price'     => $unitPrice,
                'total_price'    => $totalItem,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Jika status tersimpan, otomatis tambah stok masuk (FR-29)
            if ($validated['status'] === 'tersimpan' && $ingredientId) {
                $ing = DB::table('ingredients')->where('id', $ingredientId)->first();
                if ($ing) {
                    $stockBefore = (float) $ing->current_stock;
                    $stockAfter = $stockBefore + $qty;

                    DB::table('ingredients')->where('id', $ingredientId)->update([
                        'current_stock'        => $stockAfter,
                        'last_purchased_price' => $unitPrice,
                        'updated_at'           => now(),
                    ]);

                    DB::table('stock_mutations')->insert([
                        'ingredient_id'  => $ingredientId,
                        'type'           => 'masuk',
                        'quantity'       => $qty,
                        'stock_before'   => $stockBefore,
                        'stock_after'    => $stockAfter,
                        'reference_type' => 'purchase',
                        'reference_id'   => $trxId,
                        'notes'          => "Belanja {$trxNumber} ({$validated['buyer_name']})",
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }
            }
        }

        // Catat Log Aktivitas (FR-34)
        DB::table('activity_logs')->insert([
            'user_name' => auth()->user()->name ?? 'Owner',
            'action'    => "Tambah Belanja {$trxNumber}",
            'details'   => "Total: Rp " . number_format($totalAmount, 0, ',', '.') . " | Pembeli: {$validated['buyer_name']} | Status: {$validated['status']}",
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        $statusMsg = $validated['status'] === 'draft' ? 'disimpan sebagai draft' : 'berhasil dicatat dan stok otomatis diperbarui';
        return redirect()->route('owner.dashboard', ['tab' => 'expenses'])
            ->with('success', "Transaksi Belanja {$trxNumber} {$statusMsg}!");
    }

    // ========================================================
    // GET DETAIL BELANJA (JSON UNTUK MODAL DETAIL / EDIT - FR-12)
    // ========================================================
    public function getExpenseDetail($id)
    {
        $trx = DB::table('expense_transactions')->where('id', $id)->first();
        if (!$trx) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan'], 404);
        }

        $items = DB::table('expense_items')->where('transaction_id', $id)->get();

        return response()->json([
            'success'     => true,
            'transaction' => $trx,
            'items'       => $items,
            'photo_url'   => $trx->receipt_photo ? asset($trx->receipt_photo) : null,
        ]);
    }

    // ========================================================
    // UPDATE TRANSAKSI BELANJA (FR-13)
    // ========================================================
    public function updateExpense(Request $request, $id)
    {
        $trx = DB::table('expense_transactions')->where('id', $id)->first();
        if (!$trx) {
            return back()->with('error', 'Transaksi belanja tidak ditemukan.');
        }

        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'buyer_name'       => 'required|string|max:100',
            'payment_method'   => 'required|string|in:Tunai,Transfer Bank',
            'status'           => 'required|string|in:tersimpan,draft',
            'notes'            => 'nullable|string',
            'receipt_photo'    => 'nullable|image|max:5120',
            'items'            => 'required|array|min:1',
            'items.*.item_name'=> 'required|string|max:150',
            'items.*.category' => 'required|string|max:100',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit'     => 'required|string|max:50',
            'items.*.total_price' => 'required|numeric|min:0',
            'items.*.unit_price'  => 'nullable|numeric|min:0',
            'items.*.ingredient_id' => 'nullable|integer',
        ]);

        // Jika transaksi lama berstatus 'tersimpan', kembalikan (roll back) stok sebelumnya
        if ($trx->status === 'tersimpan') {
            $oldItems = DB::table('expense_items')->where('transaction_id', $id)->get();
            foreach ($oldItems as $old) {
                if ($old->ingredient_id) {
                    $ing = DB::table('ingredients')->where('id', $old->ingredient_id)->first();
                    if ($ing) {
                        $stockBefore = (float) $ing->current_stock;
                        $stockAfter = max(0, $stockBefore - (float) $old->quantity);

                        DB::table('ingredients')->where('id', $old->ingredient_id)->update([
                            'current_stock' => $stockAfter,
                            'updated_at'    => now(),
                        ]);

                        DB::table('stock_mutations')->insert([
                            'ingredient_id'  => $old->ingredient_id,
                            'type'           => 'penyesuaian',
                            'quantity'       => $old->quantity,
                            'stock_before'   => $stockBefore,
                            'stock_after'    => $stockAfter,
                            'reference_type' => 'adjustment',
                            'reference_id'   => $id,
                            'notes'          => "Koreksi edit transaksi {$trx->transaction_number}",
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);
                    }
                }
            }
        }

        // Hapus item lama
        DB::table('expense_items')->where('transaction_id', $id)->delete();

        // Handle upload foto baru jika ada
        $receiptPath = $trx->receipt_photo;
        if ($request->hasFile('receipt_photo')) {
            if ($receiptPath && File::exists(public_path($receiptPath))) {
                @unlink(public_path($receiptPath));
            }
            $file = $request->file('receipt_photo');
            $fileName = 'nota_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/receipts'), $fileName);
            $receiptPath = 'uploads/receipts/' . $fileName;
        }

        // Hitung total baru
        $totalAmount = 0;
        foreach ($validated['items'] as $item) {
            $totalAmount += (float) $item['total_price'];
        }

        DB::table('expense_transactions')->where('id', $id)->update([
            'transaction_date' => $validated['transaction_date'],
            'buyer_name'       => $validated['buyer_name'],
            'payment_method'   => $validated['payment_method'],
            'total_amount'     => $totalAmount,
            'status'           => $validated['status'],
            'receipt_photo'    => $receiptPath,
            'notes'            => $validated['notes'] ?? null,
            'updated_at'       => now(),
        ]);

        // Simpan item-item baru dan terapkan stok jika tersimpan
        foreach ($validated['items'] as $item) {
            $qty = (float) $item['quantity'];
            $totalItem = (float) $item['total_price'];
            $unitPrice = (!empty($item['unit_price']) && (float)$item['unit_price'] > 0)
                ? (float) $item['unit_price']
                : ($qty > 0 ? round($totalItem / $qty, 2) : 0);

            $ingredientId = !empty($item['ingredient_id']) ? (int) $item['ingredient_id'] : null;

            if (!$ingredientId) {
                $existingIng = DB::table('ingredients')->where('name', trim($item['item_name']))->first();
                if ($existingIng) {
                    $ingredientId = $existingIng->id;
                } else {
                    $ingredientId = DB::table('ingredients')->insertGetId([
                        'name'                 => trim($item['item_name']),
                        'category'             => $item['category'],
                        'unit'                 => $item['unit'],
                        'current_stock'        => 0,
                        'minimum_stock'        => 5,
                        'last_purchased_price' => $unitPrice,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]);
                }
            }

            DB::table('expense_items')->insert([
                'transaction_id' => $id,
                'ingredient_id'  => $ingredientId,
                'item_name'      => trim($item['item_name']),
                'category'       => $item['category'],
                'quantity'       => $qty,
                'unit'           => $item['unit'],
                'unit_price'     => $unitPrice,
                'total_price'    => $totalItem,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            if ($validated['status'] === 'tersimpan' && $ingredientId) {
                $ing = DB::table('ingredients')->where('id', $ingredientId)->first();
                if ($ing) {
                    $stockBefore = (float) $ing->current_stock;
                    $stockAfter = $stockBefore + $qty;

                    DB::table('ingredients')->where('id', $ingredientId)->update([
                        'current_stock'        => $stockAfter,
                        'last_purchased_price' => $unitPrice,
                        'updated_at'           => now(),
                    ]);

                    DB::table('stock_mutations')->insert([
                        'ingredient_id'  => $ingredientId,
                        'type'           => 'masuk',
                        'quantity'       => $qty,
                        'stock_before'   => $stockBefore,
                        'stock_after'    => $stockAfter,
                        'reference_type' => 'purchase',
                        'reference_id'   => $id,
                        'notes'          => "Update Belanja {$trx->transaction_number}",
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);
                }
            }
        }

        DB::table('activity_logs')->insert([
            'user_name' => auth()->user()->name ?? 'Owner',
            'action'    => "Perbarui Belanja {$trx->transaction_number}",
            'details'   => "Total baru: Rp " . number_format($totalAmount, 0, ',', '.') . " | Status: {$validated['status']}",
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        return redirect()->route('owner.dashboard', ['tab' => 'expenses'])
            ->with('success', "Transaksi Belanja {$trx->transaction_number} berhasil diperbarui!");
    }

    // ========================================================
    // DELETE TRANSAKSI BELANJA (FR-14)
    // ========================================================
    public function deleteExpense($id)
    {
        $trx = DB::table('expense_transactions')->where('id', $id)->first();
        if (!$trx) {
            return back()->with('error', 'Transaksi belanja tidak ditemukan.');
        }

        // Jika transaksi berstatus 'tersimpan', kurangi kembali stok yang sudah masuk
        if ($trx->status === 'tersimpan') {
            $items = DB::table('expense_items')->where('transaction_id', $id)->get();
            foreach ($items as $item) {
                if ($item->ingredient_id) {
                    $ing = DB::table('ingredients')->where('id', $item->ingredient_id)->first();
                    if ($ing) {
                        $stockBefore = (float) $ing->current_stock;
                        $stockAfter = max(0, $stockBefore - (float) $item->quantity);

                        DB::table('ingredients')->where('id', $item->ingredient_id)->update([
                            'current_stock' => $stockAfter,
                            'updated_at'    => now(),
                        ]);

                        DB::table('stock_mutations')->insert([
                            'ingredient_id'  => $item->ingredient_id,
                            'type'           => 'penyesuaian',
                            'quantity'       => $item->quantity,
                            'stock_before'   => $stockBefore,
                            'stock_after'    => $stockAfter,
                            'reference_type' => 'adjustment',
                            'reference_id'   => $id,
                            'notes'          => "Pembatalan/hapus transaksi {$trx->transaction_number}",
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);
                    }
                }
            }
        }

        // Hapus foto nota fisik jika ada
        if ($trx->receipt_photo && File::exists(public_path($trx->receipt_photo))) {
            @unlink(public_path($trx->receipt_photo));
        }

        // Hapus transaksi (cascade hapus expense_items)
        DB::table('expense_transactions')->where('id', $id)->delete();

        DB::table('activity_logs')->insert([
            'user_name' => auth()->user()->name ?? 'Owner',
            'action'    => "Hapus Belanja {$trx->transaction_number}",
            'details'   => "Nominal dihapus: Rp " . number_format($trx->total_amount, 0, ',', '.'),
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        return redirect()->route('owner.dashboard', ['tab' => 'expenses'])
            ->with('success', "Transaksi Belanja {$trx->transaction_number} berhasil dihapus.");
    }

    // ========================================================
    // CETAK & EKSPOR PDF LAPORAN BELANJA (FR-21, FR-24 s/d FR-27)
    // ========================================================
    public function printExpenseReport(Request $request)
    {
        $period = $request->query('period', 'this_month');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $category = $request->query('category');

        $query = DB::table('expense_transactions')
            ->where('status', 'tersimpan')
            ->orderBy('transaction_date', 'asc');

        $periodLabel = '';
        $today = Carbon::today();

        if ($startDate && $endDate) {
            $s = Carbon::parse($startDate)->startOfDay();
            $e = Carbon::parse($endDate)->endOfDay();
            $query->whereBetween('transaction_date', [$s, $e]);
            $periodLabel = Carbon::parse($startDate)->translatedFormat('d M Y') . ' - ' . Carbon::parse($endDate)->translatedFormat('d M Y');
            $fileName = 'Laporan_Belanja_' . Carbon::parse($startDate)->format('Y-m-d') . '_' . Carbon::parse($endDate)->format('Y-m-d');
        } elseif ($period === 'today') {
            $query->whereDate('transaction_date', $today);
            $periodLabel = 'Hari Ini (' . $today->translatedFormat('d F Y') . ')';
            $fileName = 'Laporan_Belanja_' . $today->format('Y-m-d');
        } elseif ($period === 'this_week') {
            $s = Carbon::now()->startOfWeek();
            $e = Carbon::now()->endOfWeek();
            $query->whereBetween('transaction_date', [$s, $e]);
            $periodLabel = 'Minggu Ini (' . $s->translatedFormat('d M') . ' - ' . $e->translatedFormat('d M Y') . ')';
            $fileName = 'Laporan_Belanja_Minggu_' . $s->format('Y-m-d');
        } else { // this_month
            $s = Carbon::now()->startOfMonth();
            $e = Carbon::now()->endOfMonth();
            $query->whereBetween('transaction_date', [$s, $e]);
            $periodLabel = 'Bulan ' . $s->translatedFormat('F Y');
            $fileName = 'Laporan_Belanja_' . $s->format('Y-m');
        }

        $transactions = $query->get();
        $totalExpense = $transactions->sum('total_amount');
        $totalTrx = $transactions->count();

        // Ambil detail seluruh item
        $trxIds = $transactions->pluck('id')->toArray();
        $itemsQuery = DB::table('expense_items')
            ->join('expense_transactions', 'expense_items.transaction_id', '=', 'expense_transactions.id')
            ->whereIn('expense_items.transaction_id', $trxIds);

        if ($category) {
            $itemsQuery->where('expense_items.category', $category);
        }

        $items = $itemsQuery->select(
            'expense_items.*',
            'expense_transactions.transaction_number',
            'expense_transactions.transaction_date',
            'expense_transactions.buyer_name',
            'expense_transactions.payment_method'
        )->orderBy('expense_transactions.transaction_date', 'asc')->get();

        $categorySummary = $items->groupBy('category')->map(function ($rows) {
            return $rows->sum('total_price');
        });

        return view('owner.expense-report-pdf', compact(
            'periodLabel',
            'fileName',
            'totalExpense',
            'totalTrx',
            'items',
            'categorySummary',
            'startDate',
            'endDate'
        ));
    }

    // ========================================================
    // CETAK & EKSPOR PDF LAPORAN PENJUALAN (HARIAN / MINGGUAN / BULANAN / RENTANG)
    // ========================================================
    public function printSalesReport(Request $request)
    {
        $template      = $request->query('template', 'custom'); // daily | weekly | monthly | custom
        $startDate     = $request->query('start_date');
        $endDate       = $request->query('end_date');
        $paymentMethod = $request->query('payment_method');
        $status        = $request->query('status');

        $nowWib = Carbon::now('Asia/Jakarta');

        if ($template === 'daily') {
            $s = $startDate ? Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay() : $nowWib->copy()->startOfDay();
            $e = $s->copy()->endOfDay();
            $templateLabel = 'Laporan Penjualan Harian';
            $periodLabel   = $s->translatedFormat('d F Y');
            $fileName      = 'Laporan_Penjualan_Harian_' . $s->format('d-m-Y');
        } elseif ($template === 'weekly') {
            $s = $nowWib->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $e = $nowWib->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $templateLabel = 'Laporan Penjualan Mingguan';
            $periodLabel   = $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
            $fileName      = 'Laporan_Penjualan_Mingguan_' . $s->format('d-m-Y') . '_sd_' . $e->format('d-m-Y');
        } elseif ($template === 'monthly') {
            $s = $nowWib->copy()->startOfMonth()->startOfDay();
            $e = $nowWib->copy()->endOfMonth()->endOfDay();
            $templateLabel = 'Laporan Penjualan Bulanan';
            $periodLabel   = $s->translatedFormat('F Y') . ' (' . $s->format('d/m/Y') . ' - ' . $e->format('d/m/Y') . ')';
            $fileName      = 'Laporan_Penjualan_Bulanan_' . $s->format('d-m-Y') . '_sd_' . $e->format('d-m-Y');
        } else {
            if ($startDate && $endDate) {
                $s = Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay();
                $e = Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay();
            } elseif ($startDate) {
                $s = Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay();
                $e = $s->copy()->endOfDay();
            } elseif ($endDate) {
                $s = Carbon::parse($endDate, 'Asia/Jakarta')->startOfDay();
                $e = Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay();
            } else {
                $s = $nowWib->copy()->startOfMonth()->startOfDay();
                $e = $nowWib->copy()->endOfMonth()->endOfDay();
            }
            $templateLabel = 'Laporan Penjualan';
            $periodLabel   = $s->isSameDay($e)
                ? $s->translatedFormat('d F Y')
                : $s->translatedFormat('d M Y') . ' s/d ' . $e->translatedFormat('d M Y');
            $fileName      = $s->isSameDay($e)
                ? 'Laporan_Penjualan_' . $s->format('d-m-Y')
                : 'Laporan_Penjualan_' . $s->format('d-m-Y') . '_sd_' . $e->format('d-m-Y');
        }

        $query = DB::table('orders')
            ->whereBetween('created_at', [$s->copy()->timezone(config('app.timezone', 'Asia/Jakarta')), $e->copy()->timezone(config('app.timezone', 'Asia/Jakarta'))])
            ->orderBy('created_at', 'asc');

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $orders = $query->get();

        $validOrders   = $orders->filter(fn($o) => in_array($o->status, ['Sudah Dibayar', 'Selesai']));
        $totalRevenue  = $validOrders->sum('total_amount');
        $totalOrders   = $orders->count();
        $paidOrders    = $validOrders->count();
        $cashRevenue   = $validOrders->where('payment_method', 'Cash')->sum('total_amount');
        $qrisRevenue   = $validOrders->where('payment_method', 'QRIS')->sum('total_amount');
        $avgOrder      = $paidOrders > 0 ? round($totalRevenue / $paidOrders) : 0;

        $orderIds = $validOrders->pluck('id')->toArray();
        $topMenus = collect();
        if (!empty($orderIds)) {
            $topMenus = DB::table('order_items')
                ->whereIn('order_id', $orderIds)
                ->select('menu_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_sales'))
                ->groupBy('menu_name')
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();
        }

        return view('owner.sales-report-pdf', compact(
            'template',
            'templateLabel',
            'periodLabel',
            'fileName',
            'orders',
            'totalRevenue',
            'totalOrders',
            'paidOrders',
            'cashRevenue',
            'qrisRevenue',
            'avgOrder',
            'topMenus',
            'paymentMethod',
            'status'
        ));
    }

    // ========================================================
    // PENGELOLAAN STOK BAHAN (FR-28, FR-30, FR-31)
    // ========================================================
    public function storeIngredient(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:150|unique:ingredients,name',
            'category'      => 'required|string|max:100',
            'unit'          => 'required|string|max:50',
            'current_stock' => 'required|numeric|min:0',
            'minimum_stock' => 'required|numeric|min:0',
            'last_purchased_price' => 'nullable|numeric|min:0',
        ]);

        $id = DB::table('ingredients')->insertGetId([
            'name'                 => trim($validated['name']),
            'category'             => $validated['category'],
            'unit'                 => $validated['unit'],
            'current_stock'        => $validated['current_stock'],
            'minimum_stock'        => $validated['minimum_stock'],
            'last_purchased_price' => $validated['last_purchased_price'] ?? 0,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        if ($validated['current_stock'] > 0) {
            DB::table('stock_mutations')->insert([
                'ingredient_id'  => $id,
                'type'           => 'masuk',
                'quantity'       => $validated['current_stock'],
                'stock_before'   => 0,
                'stock_after'    => $validated['current_stock'],
                'reference_type' => 'adjustment',
                'reference_id'   => null,
                'notes'          => 'Pencatatan saldo stok awal bahan',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        DB::table('activity_logs')->insert([
            'user_name' => auth()->user()->name ?? 'Owner',
            'action'    => "Tambah Bahan Stok {$validated['name']}",
            'details'   => "Stok awal: {$validated['current_stock']} {$validated['unit']}",
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        return redirect()->route('owner.dashboard', ['tab' => 'stocks'])
            ->with('success', "Bahan {$validated['name']} berhasil ditambahkan ke daftar stok!");
    }

    public function updateIngredient(Request $request, $id)
    {
        $ing = DB::table('ingredients')->where('id', $id)->first();
        if (!$ing) {
            return back()->with('error', 'Bahan tidak ditemukan.');
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:150|unique:ingredients,name,' . $id,
            'category'      => 'required|string|max:100',
            'unit'          => 'required|string|max:50',
            'current_stock' => 'required|numeric|min:0',
            'minimum_stock' => 'required|numeric|min:0',
        ]);

        $oldStock = (float) $ing->current_stock;
        $newStock = (float) $validated['current_stock'];

        DB::table('ingredients')->where('id', $id)->update([
            'name'          => trim($validated['name']),
            'category'      => $validated['category'],
            'unit'          => $validated['unit'],
            'current_stock' => $newStock,
            'minimum_stock' => $validated['minimum_stock'],
            'updated_at'    => now(),
        ]);

        // Jika stok diubah secara manual, catat mutasi penyesuaian
        if ($oldStock !== $newStock) {
            $diff = abs($newStock - $oldStock);
            $type = $newStock > $oldStock ? 'masuk' : 'keluar';
            DB::table('stock_mutations')->insert([
                'ingredient_id'  => $id,
                'type'           => 'penyesuaian',
                'quantity'       => $diff,
                'stock_before'   => $oldStock,
                'stock_after'    => $newStock,
                'reference_type' => 'adjustment',
                'reference_id'   => null,
                'notes'          => "Penyesuaian manual oleh Owner ({$oldStock} -> {$newStock})",
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        return redirect()->route('owner.dashboard', ['tab' => 'stocks'])
            ->with('success', "Data bahan {$validated['name']} berhasil diperbarui!");
    }

    public function deleteIngredient($id)
    {
        $ing = DB::table('ingredients')->where('id', $id)->first();
        if ($ing) {
            DB::table('ingredients')->where('id', $id)->delete();
            return redirect()->route('owner.dashboard', ['tab' => 'stocks'])
                ->with('success', "Bahan {$ing->name} berhasil dihapus dari sistem.");
        }
        return back()->with('error', 'Bahan tidak ditemukan.');
    }

    // CATAT PEMAKAIAN STOK (STOK KELUAR - FR-30)
    public function recordStockUsage(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'quantity'      => 'required|numeric|min:0.01',
            'usage_date'    => 'required|date',
            'notes'         => 'required|string|max:255',
        ]);

        $ing = DB::table('ingredients')->where('id', $validated['ingredient_id'])->first();
        $qty = (float) $validated['quantity'];
        $stockBefore = (float) $ing->current_stock;
        $stockAfter = max(0, $stockBefore - $qty);

        DB::table('ingredients')->where('id', $ing->id)->update([
            'current_stock' => $stockAfter,
            'updated_at'    => now(),
        ]);

        DB::table('stock_mutations')->insert([
            'ingredient_id'  => $ing->id,
            'type'           => 'keluar',
            'quantity'       => $qty,
            'stock_before'   => $stockBefore,
            'stock_after'    => $stockAfter,
            'reference_type' => 'usage',
            'reference_id'   => null,
            'notes'          => $validated['notes'],
            'created_at'     => Carbon::parse($validated['usage_date']),
            'updated_at'     => now(),
        ]);

        DB::table('activity_logs')->insert([
            'user_name' => auth()->user()->name ?? 'Owner',
            'action'    => "Catat Pemakaian Stok {$ing->name}",
            'details'   => "Jumlah: {$qty} {$ing->unit} | Keterangan: {$validated['notes']}",
            'created_at'=> now(),
            'updated_at'=> now(),
        ]);

        return redirect()->route('owner.dashboard', ['tab' => 'stocks'])
            ->with('success', "Pemakaian stok {$ing->name} ({$qty} {$ing->unit}) berhasil dicatat!");
    }

    // ========================================================
    // CRUD MENU OLEH OWNER (EXISTING)
    // ========================================================
    public function storeMenu(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:150',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        DB::table('menus')->insert([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'],
            'is_available' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Menu {$validated['name']} berhasil ditambahkan!");
    }

    public function updateMenu(Request $request, $id)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:150',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        DB::table('menus')->where('id', $id)->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'],
            'updated_at' => now(),
        ]);

        return back()->with('success', "Menu {$validated['name']} berhasil diperbarui!");
    }

    public function deleteMenu($id)
    {
        $menu = DB::table('menus')->where('id', $id)->first();
        if ($menu) {
            DB::table('menus')->where('id', $id)->delete();
            return back()->with('success', "Menu {$menu->name} berhasil dihapus.");
        }
        return back()->with('error', "Menu tidak ditemukan.");
    }
}
