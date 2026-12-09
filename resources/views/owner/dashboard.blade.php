<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Owner — Kupi Malaka</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script src="{{ asset('js/chart.min.js') }}"></script>
    <style>
        @media print { .no-print { display: none !important; } }
    </style>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-[#1E1B18] antialiased flex flex-col lg:flex-row" x-data="ownerPortal()" x-init="initCharts()">

    <!-- Warm Light Sidebar (Consistent Theme — PRD Section 2 #3) -->
    <aside class="no-print lg:w-64 lg:min-h-screen bg-[#F2EFE9] border-b lg:border-b-0 lg:border-r border-[#E6E1D8] flex flex-col justify-between shrink-0">
        <div>
            <div class="h-[72px] px-6 flex items-center gap-3 border-b border-[#E6E1D8]">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1 shrink-0">
                <div class="leading-tight min-w-0">
                    <span class="block text-[15px] font-semibold text-[#1E1B18] truncate">Kupi Malaka</span>
                    <span class="block text-[12px] text-[#5C564F]">Portal Owner</span>
                </div>
            </div>

            <nav class="p-4 flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar">
                @php
                    $navItems = [
                        ['id' => 'overview', 'label' => 'Ringkasan Bisnis', 'badge' => null],
                        ['id' => 'expenses', 'label' => 'Belanja Harian', 'badge' => $draftCount > 0 ? $draftCount : null],
                        ['id' => 'stocks',   'label' => 'Pengelolaan Stok', 'badge' => $lowStockIngredients->count() > 0 ? $lowStockIngredients->count() : null],
                        ['id' => 'reports',  'label' => 'Laporan Penjualan', 'badge' => null],
                        ['id' => 'menus',    'label' => 'Manajemen Menu', 'badge' => null],
                        ['id' => 'qr',       'label' => 'QR Code Meja', 'badge' => null],
                        ['id' => 'logs',     'label' => 'Log Aktivitas', 'badge' => null],
                    ];
                @endphp
                @foreach($navItems as $n)
                    <button @click="setTab('{{ $n['id'] }}')"
                            :class="tab === '{{ $n['id'] }}' ? 'bg-[#082894] text-white' : 'text-[#5C564F] hover:bg-[#E9E4DB] hover:text-[#1E1B18]'"
                            class="flex items-center justify-between px-4 py-2.5 min-h-[42px] rounded-full text-[14px] font-medium whitespace-nowrap transition-colors">
                        <span>{{ $n['label'] }}</span>
                        @if($n['badge'])
                            <span class="ml-2 px-2 py-0.5 rounded-full text-[12px] tabular-nums"
                                  :class="tab === '{{ $n['id'] }}' ? 'bg-white text-[#082894]' : 'bg-white text-[#1E1B18]'">
                                {{ $n['badge'] }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </nav>
        </div>

        <div class="hidden lg:block p-6 border-t border-[#E6E1D8] space-y-4">
            <div>
                <div class="text-[12px] text-[#8A8279]">Pemilik usaha</div>
                <div class="text-[14px] font-semibold text-[#1E1B18]">{{ auth()->user()->name ?? 'Owner' }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full !bg-white">Keluar</button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print h-[72px] px-5 md:px-8 border-b border-[#E6E1D8] bg-[#FAF8F5] flex items-center justify-between gap-4 shrink-0">
            <div>
                <h1 class="text-[20px] md:text-[24px] font-semibold text-[#1E1B18] leading-tight" x-text="tabTitle()"></h1>
                <p class="text-[13px] text-[#8A8279]">{{ now()->translatedFormat('l, d F Y') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('landing') }}" class="btn-back hidden sm:inline-flex">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    Beranda
                </a>
                <form method="POST" action="{{ route('logout') }}" class="lg:hidden m-0">
                    @csrf
                    <button type="submit" class="btn-back">Keluar</button>
                </form>
            </div>
        </header>

        @if(session('success'))
            <div class="no-print px-5 md:px-8 py-3 bg-[#F2EFE9] border-b border-[#E6E1D8] text-[14px] font-medium text-[#1E1B18] flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-[#5C564F]">Tutup</button>
            </div>
        @endif
        @if(session('error'))
            <div class="no-print px-5 md:px-8 py-3 bg-red-50 border-b border-red-200 text-[14px] font-medium text-red-800 flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button onclick="this.parentElement.remove()" class="text-red-700">Tutup</button>
            </div>
        @endif
        @if($errors->any())
            <div class="no-print px-5 md:px-8 py-3 bg-red-50 border-b border-red-200 text-[14px] text-red-800 flex items-start justify-between gap-4">
                <div>
                    <div class="font-semibold">Mohon periksa kembali isian formulir:</div>
                    <ul class="list-disc list-inside text-[13px] mt-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button onclick="this.parentElement.remove()" class="text-red-700 shrink-0">Tutup</button>
            </div>
        @endif

        <!-- TAB 1: RINGKASAN BISNIS -->
        <section x-show="tab === 'overview'" class="flex-1 px-5 md:px-8 py-8 space-y-10">
            <!-- Open Hairline KPI Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 pb-8 border-b border-[#E6E1D8]">
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Omzet Hari Ini</div>
                    <div class="text-[26px] font-semibold text-[#082894] mt-1 tabular-nums">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
                    <div class="text-[13px] text-[#5C564F] mt-1">{{ $todayCount }} pesanan · {{ $todayCompleted }} selesai</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Omzet Bulan Ini</div>
                    <div class="text-[26px] font-semibold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($thisMonthRevenue, 0, ',', '.') }}</div>
                    <div class="text-[13px] text-[#5C564F] mt-1 tabular-nums">Bulan lalu: Rp {{ number_format($lastMonthRevenue, 0, ',', '.') }}</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Total Akumulasi</div>
                    <div class="text-[26px] font-semibold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($totalRevenueAll, 0, ',', '.') }}</div>
                    <div class="text-[13px] text-[#5C564F] mt-1">{{ $totalTransactionsAll }} transaksi lunas</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Belanja Bulan Ini</div>
                    <div class="text-[26px] font-semibold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($monthExpense, 0, ',', '.') }}</div>
                    <div class="text-[13px] text-[#5C564F] mt-1 tabular-nums">Hari ini: Rp {{ number_format($todayExpense, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                <div class="lg:col-span-7 space-y-6">
                    <h2 class="text-[18px] font-semibold text-[#1E1B18]">Distribusi Pembayaran &amp; Tren Belanja 7 Hari</h2>
                    @php
                        $sumPay = $revenueCash + $revenueQRIS;
                        $pctCash = $sumPay > 0 ? round(($revenueCash / $sumPay) * 100) : 0;
                        $pctQris = $sumPay > 0 ? (100 - $pctCash) : 0;
                    @endphp
                    <div class="space-y-3">
                        <div class="h-2.5 w-full rounded-full bg-[#E6E1D8] overflow-hidden flex">
                            <div class="bg-[#082894] h-full" style="width: {{ $pctCash }}%"></div>
                            <div class="bg-[#8A8279] h-full" style="width: {{ $pctQris }}%"></div>
                        </div>
                        <div class="flex flex-wrap justify-between gap-4 text-[14px]">
                            <div><span class="text-[#5C564F]">Tunai ({{ $pctCash }}%):</span> <strong class="text-[#1E1B18] tabular-nums">Rp {{ number_format($revenueCash, 0, ',', '.') }}</strong></div>
                            <div><span class="text-[#5C564F]">QRIS ({{ $pctQris }}%):</span> <strong class="text-[#1E1B18] tabular-nums">Rp {{ number_format($revenueQRIS, 0, ',', '.') }}</strong></div>
                        </div>
                    </div>

                    <div class="bg-white border border-[#E6E1D8] rounded-2xl p-5 h-64">
                        <canvas id="overviewExpenseChart"></canvas>
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-8">
                    <div>
                        <h2 class="text-[18px] font-semibold text-[#1E1B18] mb-3">Menu Terlaris</h2>
                        @if($topSelling->isEmpty())
                            <p class="text-[14px] text-[#8A8279] py-4 border-y border-[#E6E1D8]">Belum ada data penjualan menu.</p>
                        @else
                            <div class="divide-y divide-[#E6E1D8] border-y border-[#E6E1D8] text-[14px]">
                                @foreach($topSelling as $ts)
                                    <div class="py-3 flex items-center justify-between gap-3">
                                        <span class="text-[#1E1B18] font-medium">{{ $ts->menu_name }}</span>
                                        <span class="text-[#5C564F] tabular-nums">{{ $ts->total_qty }} terjual</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div>
                        <h2 class="text-[18px] font-semibold text-[#1E1B18] mb-3">Stok Perlu Diperhatikan</h2>
                        @if($lowStockIngredients->isEmpty())
                            <p class="text-[14px] text-[#5C564F] py-4 border-y border-[#E6E1D8]">Seluruh bahan baku masih dalam batas aman.</p>
                        @else
                            <div class="divide-y divide-[#E6E1D8] border-y border-[#E6E1D8] text-[14px]">
                                @foreach($lowStockIngredients->take(5) as $ls)
                                    <div class="py-3 flex items-center justify-between">
                                        <span class="text-[#1E1B18] font-medium">{{ $ls->name }}</span>
                                        <span class="text-red-700 font-medium tabular-nums">{{ $ls->current_stock }} {{ $ls->unit }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: BELANJA HARIAN -->
        <section x-show="tab === 'expenses'" x-cloak class="flex-1 px-5 md:px-8 py-8 space-y-8">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-[#E6E1D8]">
                <div class="flex flex-wrap gap-8">
                    <div><div class="text-[13px] text-[#8A8279]">Hari Ini</div><div class="text-[20px] font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($todayExpense, 0, ',', '.') }}</div></div>
                    <div><div class="text-[13px] text-[#8A8279]">Minggu Ini</div><div class="text-[20px] font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($weekExpense, 0, ',', '.') }}</div></div>
                    <div><div class="text-[13px] text-[#8A8279]">Bulan Ini</div><div class="text-[20px] font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($monthExpense, 0, ',', '.') }}</div></div>
                </div>
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('owner.expenses.report') }}" target="_blank" class="btn-secondary">Cetak PDF</a>
                    <button @click="expenseModal = true" class="btn-primary">Catat Belanja</button>
                </div>
            </div>

            <div class="bg-white border border-[#E6E1D8] rounded-2xl p-5 h-60">
                <canvas id="expenseBarChart"></canvas>
            </div>

            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">No. Transaksi</th>
                            <th class="py-3.5 px-4">Pembeli &amp; Tanggal</th>
                            <th class="py-3.5 px-4">Item</th>
                            <th class="py-3.5 px-4">Total</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @forelse($expenseTransactions as $et)
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18] tabular-nums">{{ $et->transaction_number }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="font-medium text-[#1E1B18]">{{ $et->buyer_name }}</div>
                                    <div class="text-[12px] text-[#8A8279]">{{ \Carbon\Carbon::parse($et->transaction_date)->format('d M Y') }} · {{ $et->payment_method }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-[13px] text-[#5C564F]">
                                    @foreach($et->items as $it)
                                        <div>{{ $it->item_name }} ({{ $it->quantity }} {{ $it->unit }})</div>
                                    @endforeach
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($et->total_amount, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-4 text-[13px] capitalize text-[#5C564F]">{{ $et->status }}</td>
                                <td class="py-3.5 px-4 text-right">
                                    <form action="{{ route('owner.expenses.delete', $et->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus catatan belanja ini?')">
                                        @csrf
                                        <button type="submit" class="text-[13px] font-medium text-red-700 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-12 text-center text-[#8A8279]">Belum ada catatan belanja harian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 3: PENGELOLAAN STOK -->
        <section x-show="tab === 'stocks'" x-cloak class="flex-1 px-5 md:px-8 py-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-[15px] text-[#5C564F]">Pantau persediaan bahan baku dan catat pemakaian harian.</p>
                <div class="flex gap-2.5">
                    <button @click="usageModal = true" class="btn-secondary">Catat Pemakaian</button>
                    <button @click="stockModal = true" class="btn-primary">Tambah Bahan</button>
                </div>
            </div>

            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">Nama Bahan</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Stok Saat Ini</th>
                            <th class="py-3.5 px-4">Minimum</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @forelse($allIngredients as $ing)
                            @php $isLow = (float) $ing->current_stock <= (float) ($ing->minimum_stock ?? 0); @endphp
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18]">{{ $ing->name }}</td>
                                <td class="py-3.5 px-4 text-[#5C564F]">{{ $ing->category }}</td>
                                <td class="py-3.5 px-4 font-semibold tabular-nums {{ $isLow ? 'text-red-700' : 'text-[#1E1B18]' }}">{{ $ing->current_stock }} {{ $ing->unit }}</td>
                                <td class="py-3.5 px-4 text-[#8A8279] tabular-nums">{{ $ing->minimum_stock ?? 0 }} {{ $ing->unit }}</td>
                                <td class="py-3.5 px-4 text-[13px] font-medium {{ $isLow ? 'text-red-700' : 'text-[#082894]' }}">{{ $isLow ? 'Menipis' : 'Aman' }}</td>
                                <td class="py-3.5 px-4 text-right">
                                    <form action="{{ route('owner.stocks.delete', $ing->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus bahan ini?')">
                                        @csrf
                                        <button type="submit" class="text-[13px] font-medium text-red-700 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-12 text-center text-[#8A8279]">Belum ada data bahan baku.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 4: LAPORAN PENJUALAN -->
        <section x-show="tab === 'reports'" x-cloak class="flex-1 px-5 md:px-8 py-8 space-y-6">
            <!-- Bar Template Cepat Download PDF -->
            <div class="bg-white border border-[#E6E1D8] rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-[14px] font-semibold text-[#1E1B18]">Unduh Laporan Penjualan (PDF)</div>
                    <p class="text-[12px] text-[#5C564F] mt-0.5">Pilih template periode cepat atau gunakan rentang tanggal di bawah. Nama file PDF otomatis menyesuaikan periode.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a :href="salesPdfUrl('daily')" target="_blank"
                       class="px-4 py-2 rounded-full bg-[#F2EFE9] hover:bg-[#E9E4DB] border border-[#E6E1D8] text-[13px] font-medium text-[#1E1B18] transition-colors">
                        PDF Harian
                    </a>
                    <a :href="salesPdfUrl('weekly')" target="_blank"
                       class="px-4 py-2 rounded-full bg-[#F2EFE9] hover:bg-[#E9E4DB] border border-[#E6E1D8] text-[13px] font-medium text-[#1E1B18] transition-colors">
                        PDF Mingguan
                    </a>
                    <a :href="salesPdfUrl('monthly')" target="_blank"
                       class="px-4 py-2 rounded-full bg-[#F2EFE9] hover:bg-[#E9E4DB] border border-[#E6E1D8] text-[13px] font-medium text-[#1E1B18] transition-colors">
                        PDF Bulanan
                    </a>
                    <a :href="salesPdfUrl('custom')" target="_blank"
                       class="btn-primary !min-h-[38px] !py-2 !px-4 !text-[13px] inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                        Unduh PDF Rentang
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('owner.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <input type="hidden" name="tab" value="reports">
                <div><label class="block text-[12px] text-[#8A8279] mb-1">Dari Tanggal</label><input type="date" name="start_date" x-model="reportStart" class="input-warm"></div>
                <div><label class="block text-[12px] text-[#8A8279] mb-1">Sampai Tanggal</label><input type="date" name="end_date" x-model="reportEnd" class="input-warm"></div>
                <div><label class="block text-[12px] text-[#8A8279] mb-1">Metode</label>
                    <select name="payment_method" x-model="reportMethod" class="input-warm">
                        <option value="">Semua Metode</option>
                        <option value="Cash">Cash</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>
                <div><label class="block text-[12px] text-[#8A8279] mb-1">Status</label>
                    <select name="status" x-model="reportStatus" class="input-warm">
                        <option value="">Semua Status</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Sudah Dibayar">Sudah Dibayar</option>
                        <option value="Menunggu Pembayaran">Menunggu Bayar</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary w-full">Terapkan Filter</button>
            </form>

            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">No. Order</th>
                            <th class="py-3.5 px-4">Tanggal</th>
                            <th class="py-3.5 px-4">Pelanggan</th>
                            <th class="py-3.5 px-4">Metode</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @forelse($transactions as $tr)
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18] tabular-nums">{{ $tr->order_number }}</td>
                                <td class="py-3.5 px-4 text-[#5C564F] tabular-nums">{{ \Carbon\Carbon::parse($tr->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18]">{{ $tr->customer_name }}</td>
                                <td class="py-3.5 px-4 text-[#5C564F]">{{ $tr->payment_method }}</td>
                                <td class="py-3.5 px-4 text-[13px] text-[#5C564F]">{{ $tr->status }}</td>
                                <td class="py-3.5 px-4 text-right font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($tr->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-12 text-center text-[#8A8279]">Belum ada transaksi penjualan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $transactions->links() }}</div>
        </section>

        <!-- TAB 5: MANAJEMEN MENU -->
        <section x-show="tab === 'menus'" x-cloak class="flex-1 px-5 md:px-8 py-8 space-y-6">
            <div class="flex items-center justify-between">
                <p class="text-[15px] text-[#5C564F]">Total katalog aktif: <strong class="text-[#1E1B18]">{{ $menus->count() }} menu</strong></p>
                <button @click="menuModal = true" class="btn-primary">Tambah Menu</button>
            </div>

            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">Foto</th>
                            <th class="py-3.5 px-4">Nama Menu</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Harga</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @foreach($menus as $m)
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3 px-4">
                                    <img src="{{ \App\Services\MenuImageService::getImage($m->name, $m->category_id) }}" alt="{{ $m->name }}" loading="lazy" class="w-16 h-9 rounded-lg object-cover border border-[#E6E1D8]">
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-[#1E1B18]">{{ $m->name }}</div>
                                    <div class="text-[12px] text-[#8A8279] line-clamp-1 max-w-sm">{{ $m->description }}</div>
                                </td>
                                <td class="py-3 px-4 text-[#5C564F] capitalize">{{ $m->category_id }}</td>
                                <td class="py-3 px-4 font-semibold text-[#1E1B18] tabular-nums">Rp {{ number_format($m->price, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-[13px] {{ $m->is_available ? 'text-[#082894]' : 'text-[#8A8279]' }}">{{ $m->is_available ? 'Aktif' : 'Habis' }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-3">
                                    <button @click="openEditMenu(@js($m))" class="text-[13px] font-medium text-[#082894] hover:underline">Edit</button>
                                    <form action="{{ route('owner.menus.delete', $m->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus menu ini?')">
                                        @csrf
                                        <button type="submit" class="text-[13px] font-medium text-red-700 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 6: QR CODE MEJA -->
        <section x-show="tab === 'qr'" x-cloak class="flex-1 px-5 md:px-8 py-8 space-y-6">
            <div class="no-print flex items-center justify-between">
                <p class="text-[15px] text-[#5C564F]">Cetak kode QR untuk diletakkan di setiap meja pelanggan.</p>
                <button onclick="window.print()" class="btn-primary">Cetak Semua QR</button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-5">
                @foreach($tables as $t)
                    <div class="bg-white border {{ !empty($t['is_vip']) ? 'border-[#082894]' : 'border-[#E6E1D8]' }} rounded-2xl p-5 text-center">
                        <div class="text-[12px] {{ !empty($t['is_vip']) ? 'text-[#082894] font-semibold' : 'text-[#8A8279]' }}">
                            {{ !empty($t['is_vip']) ? 'Kupi Malaka · VIP' : 'Kupi Malaka' }}
                        </div>
                        <div class="text-[18px] font-semibold text-[#1E1B18] mt-0.5">{{ $t['label'] ?? ('Meja ' . $t['table_number']) }}</div>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&color=1E1B18&data={{ urlencode($t['url']) }}"
                             alt="QR {{ $t['label'] ?? ('Meja ' . $t['table_number']) }}" loading="lazy" class="w-32 h-32 mx-auto my-4">
                        <div class="text-[12px] text-[#5C564F]">Pindai untuk pesan</div>
                        <div class="text-[10px] text-[#8A8279] mt-1 truncate" title="{{ $t['url'] }}">kupimalaka.securehub25.my.id</div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- TAB 7: LOG AKTIVITAS -->
        <section x-show="tab === 'logs'" x-cloak class="flex-1 px-5 md:px-8 py-8">
            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">Waktu</th>
                            <th class="py-3.5 px-4">Pengguna</th>
                            <th class="py-3.5 px-4">Aktivitas</th>
                            <th class="py-3.5 px-4">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @forelse($activityLogs as $log)
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3.5 px-4 text-[#8A8279] tabular-nums whitespace-nowrap">{{ \Carbon\Carbon::parse($log->created_at)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18]">{{ $log->user_name }}</td>
                                <td class="py-3.5 px-4 text-[#1E1B18]">{{ $log->action }}</td>
                                <td class="py-3.5 px-4 text-[#5C564F]">{{ $log->details }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-12 text-center text-[#8A8279]">Belum ada log aktivitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- MODALS (Warm Light, Rounded 16px, Capsule Buttons) -->
    <div x-show="menuModal" x-cloak class="fixed inset-0 z-50 bg-[#1E1B18]/40 flex items-center justify-center p-4">
        <div class="bg-white border border-[#E6E1D8] rounded-2xl max-w-md w-full p-6 sm:p-8">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-[18px] font-semibold text-[#1E1B18]">Tambah Menu Baru</h3>
                <button @click="menuModal = false" class="btn-back !min-h-[32px] !px-3">Tutup</button>
            </div>
            <form action="{{ route('owner.menus.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Nama Menu</label><input type="text" name="name" required class="input-warm"></div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Kategori</label>
                    <select name="category_id" required class="input-warm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                </div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Harga (Rp)</label><input type="number" name="price" required class="input-warm tabular-nums"></div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Deskripsi</label><textarea name="description" rows="2" class="input-warm"></textarea></div>
                <button type="submit" class="btn-primary w-full">Simpan Menu</button>
            </form>
        </div>
    </div>

    <div x-show="editMenuModal" x-cloak class="fixed inset-0 z-50 bg-[#1E1B18]/40 flex items-center justify-center p-4">
        <div class="bg-white border border-[#E6E1D8] rounded-2xl max-w-md w-full p-6 sm:p-8">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-[18px] font-semibold text-[#1E1B18]">Edit Menu</h3>
                <button @click="editMenuModal = false" class="btn-back !min-h-[32px] !px-3">Tutup</button>
            </div>
            <form :action="`/owner/menus/${editMenuData.id}/update`" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Nama Menu</label><input type="text" name="name" x-model="editMenuData.name" required class="input-warm"></div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Kategori</label>
                    <select name="category_id" x-model="editMenuData.category_id" required class="input-warm">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                </div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Harga (Rp)</label><input type="number" name="price" x-model="editMenuData.price" required class="input-warm tabular-nums"></div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Deskripsi</label><textarea name="description" x-model="editMenuData.description" rows="2" class="input-warm"></textarea></div>
                <button type="submit" class="btn-primary w-full">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <div x-show="expenseModal" x-cloak class="fixed inset-0 z-50 bg-[#1E1B18]/40 flex items-center justify-center p-4">
        <div class="bg-white border border-[#E6E1D8] rounded-2xl max-w-xl w-full p-6 sm:p-8 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-[18px] font-semibold text-[#1E1B18]">Catat Belanja Harian</h3>
                <button type="button" @click="expenseModal = false" class="btn-back !min-h-[32px] !px-3">Tutup</button>
            </div>
            <form action="{{ route('owner.expenses.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Tanggal</label><input type="date" name="transaction_date" value="{{ date('Y-m-d') }}" required class="input-warm"></div>
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Pembeli</label><input type="text" name="buyer_name" value="{{ auth()->user()->name ?? 'Owner' }}" required class="input-warm"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Metode</label><select name="payment_method" class="input-warm"><option value="Tunai">Tunai</option><option value="Transfer Bank">Transfer Bank</option></select></div>
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Status</label><select name="status" class="input-warm"><option value="tersimpan">Tersimpan</option><option value="draft">Draft</option></select></div>
                </div>

                <div class="pt-4 border-t border-[#E6E1D8] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[14px] font-semibold text-[#1E1B18]">
                            Item Belanja (<span x-text="expenseItems.length" class="tabular-nums">1</span>)
                        </div>
                        <button type="button" @click="addExpenseItem()"
                                class="px-3.5 py-1.5 rounded-full border border-[#082894] text-[#082894] hover:bg-[#082894] hover:text-white text-[12px] font-medium transition-colors">
                            + Tambah Barang
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, idx) in expenseItems" :key="item.uid">
                            <div class="p-4 rounded-xl bg-[#FAF8F5] border border-[#E6E1D8] space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[12px] font-medium text-[#5C564F]" x-text="'Barang #' + (idx + 1)"></span>
                                    <button type="button" x-show="expenseItems.length > 1" @click="removeExpenseItem(idx)"
                                            class="text-[12px] font-medium text-red-700 hover:underline">
                                        Hapus
                                    </button>
                                </div>
                                <input type="text"
                                       :name="`items[${idx}][item_name]`"
                                       x-model="item.item_name"
                                       placeholder="Nama Barang (cth: Susu UHT)"
                                       required
                                       class="input-warm !bg-white">
                                <div class="grid grid-cols-3 gap-2">
                                    <select :name="`items[${idx}][category]`" x-model="item.category" class="input-warm !bg-white">
                                        @foreach($expenseCategories as $ec)
                                            <option value="{{ $ec }}">{{ $ec }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" step="0.01" min="0.01"
                                           :name="`items[${idx}][quantity]`"
                                           x-model="item.quantity"
                                           placeholder="Qty"
                                           required
                                           class="input-warm !bg-white tabular-nums">
                                    <select :name="`items[${idx}][unit]`" x-model="item.unit" class="input-warm !bg-white">
                                        @foreach($expenseUnits as $eu)
                                            <option value="{{ $eu }}">{{ $eu }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="number" min="0"
                                       :name="`items[${idx}][total_price]`"
                                       x-model="item.total_price"
                                       placeholder="Total Harga (Rp)"
                                       required
                                       class="input-warm !bg-white tabular-nums">
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addExpenseItem()"
                            class="w-full py-2.5 rounded-full border border-dashed border-[#C7C0B5] text-[13px] font-medium text-[#5C564F] hover:border-[#082894] hover:text-[#082894] transition-colors">
                        + Tambah Barang Lainnya
                    </button>
                </div>

                <div class="pt-3 border-t border-[#E6E1D8] flex items-center justify-between">
                    <span class="text-[13px] text-[#5C564F]">Total Belanja (<span x-text="expenseItems.length">1</span> barang)</span>
                    <span class="text-[18px] font-semibold text-[#1E1B18] tabular-nums" x-text="formatRp(expenseGrandTotal())">Rp 0</span>
                </div>

                <button type="submit" class="btn-primary w-full">
                    <span x-text="expenseItems.length > 1 ? `Simpan Belanja (${expenseItems.length} Barang)` : 'Simpan Belanja'"></span>
                </button>
            </form>
        </div>
    </div>

    <div x-show="stockModal" x-cloak class="fixed inset-0 z-50 bg-[#1E1B18]/40 flex items-center justify-center p-4">
        <div class="bg-white border border-[#E6E1D8] rounded-2xl max-w-md w-full p-6 sm:p-8">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-[18px] font-semibold text-[#1E1B18]">Tambah Bahan Baku</h3>
                <button @click="stockModal = false" class="btn-back !min-h-[32px] !px-3">Tutup</button>
            </div>
            <form action="{{ route('owner.stocks.store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Nama Bahan</label><input type="text" name="name" required class="input-warm"></div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Kategori</label><select name="category" class="input-warm">@foreach($expenseCategories as $ec)<option value="{{ $ec }}">{{ $ec }}</option>@endforeach</select></div>
                <div class="grid grid-cols-3 gap-2">
                    <div><label class="block text-[12px] text-[#8A8279] mb-1">Stok Awal</label><input type="number" step="0.01" name="current_stock" value="0" required class="input-warm"></div>
                    <div><label class="block text-[12px] text-[#8A8279] mb-1">Min. Stok</label><input type="number" step="0.01" name="minimum_stock" value="5" required class="input-warm"></div>
                    <div><label class="block text-[12px] text-[#8A8279] mb-1">Satuan</label><select name="unit" class="input-warm">@foreach($expenseUnits as $eu)<option value="{{ $eu }}">{{ $eu }}</option>@endforeach</select></div>
                </div>
                <button type="submit" class="btn-primary w-full">Simpan Bahan</button>
            </form>
        </div>
    </div>

    <div x-show="usageModal" x-cloak class="fixed inset-0 z-50 bg-[#1E1B18]/40 flex items-center justify-center p-4">
        <div class="bg-white border border-[#E6E1D8] rounded-2xl max-w-md w-full p-6 sm:p-8">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-[18px] font-semibold text-[#1E1B18]">Catat Pemakaian Bahan</h3>
                <button @click="usageModal = false" class="btn-back !min-h-[32px] !px-3">Tutup</button>
            </div>
            <form action="{{ route('owner.stocks.usage') }}" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Pilih Bahan</label>
                    <select name="ingredient_id" required class="input-warm">@foreach($allIngredients as $ing)<option value="{{ $ing->id }}">{{ $ing->name }} (Sisa: {{ $ing->current_stock }} {{ $ing->unit }})</option>@endforeach</select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Jumlah Dipakai</label><input type="number" step="0.01" min="0.01" name="quantity" required class="input-warm tabular-nums"></div>
                    <div><label class="block text-[13px] text-[#5C564F] mb-1">Tanggal</label><input type="date" name="usage_date" value="{{ date('Y-m-d') }}" required class="input-warm"></div>
                </div>
                <div><label class="block text-[13px] text-[#5C564F] mb-1">Catatan</label><input type="text" name="notes" placeholder="Pemakaian harian bar/dapur" required class="input-warm"></div>
                <button type="submit" class="btn-primary w-full">Catat Mutasi</button>
            </form>
        </div>
    </div>

    <script>
        function ownerPortal() {
            const p = new URLSearchParams(window.location.search).get('tab');
            const defaultCat = @json($expenseCategories[0] ?? 'Bahan Minuman');
            const defaultUnit = @json($expenseUnits[0] ?? 'pcs');
            const makeExpenseItem = () => ({
                uid: Date.now() + Math.random(),
                item_name: '',
                category: defaultCat,
                quantity: 1,
                unit: defaultUnit,
                total_price: ''
            });
            return {
                tab: ['overview','expenses','stocks','reports','menus','qr','logs'].includes(p) ? p : 'overview',
                menuModal: false, editMenuModal: false, editMenuData: {}, expenseModal: false, stockModal: false, usageModal: false,
                reportStart: @json(request('start_date', '')),
                reportEnd: @json(request('end_date', '')),
                reportMethod: @json(request('payment_method', '')),
                reportStatus: @json(request('status', '')),
                salesPdfUrl(template) {
                    const params = new URLSearchParams();
                    params.set('template', template);
                    params.set('autoprint', '1');
                    if (template === 'custom' || template === 'daily') {
                        if (this.reportStart) params.set('start_date', this.reportStart);
                    }
                    if (template === 'custom') {
                        if (this.reportEnd) params.set('end_date', this.reportEnd);
                    }
                    if (this.reportMethod) params.set('payment_method', this.reportMethod);
                    if (this.reportStatus) params.set('status', this.reportStatus);
                    return `{{ route('owner.reports.sales.pdf') }}?${params.toString()}`;
                },
                expenseItems: [makeExpenseItem()],
                addExpenseItem() { this.expenseItems.push(makeExpenseItem()); },
                removeExpenseItem(idx) {
                    if (this.expenseItems.length > 1) this.expenseItems.splice(idx, 1);
                },
                expenseGrandTotal() {
                    return this.expenseItems.reduce((sum, it) => sum + (Number(it.total_price) || 0), 0);
                },
                formatRp(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
                setTab(t) { this.tab = t; },
                tabTitle() {
                    const map = { overview:'Ringkasan Bisnis', expenses:'Belanja Harian', stocks:'Pengelolaan Stok', reports:'Laporan Penjualan', menus:'Manajemen Menu', qr:'QR Code Meja', logs:'Log Aktivitas Kasir' };
                    return map[this.tab] || 'Ringkasan Bisnis';
                },
                openEditMenu(m) { this.editMenuData = { ...m }; this.editMenuModal = true; },
                initCharts() {
                    const labels = @json($expenseChartLabels);
                    const values = @json($expenseChartValues);
                    ['overviewExpenseChart', 'expenseBarChart'].forEach(id => {
                        const el = document.getElementById(id);
                        if (!el || typeof Chart === 'undefined') return;
                        new Chart(el.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{ label: 'Belanja Harian (Rp)', data: values, backgroundColor: '#082894', borderRadius: 6, barThickness: 24 }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { grid: { display: false }, ticks: { color: '#5C564F', font: { family: 'Plus Jakarta Sans', size: 12 } } },
                                    y: { grid: { color: '#E6E1D8' }, ticks: { color: '#5C564F', font: { family: 'Plus Jakarta Sans', size: 12 } } }
                                }
                            }
                        });
                    });
                }
            }
        }
    </script>
</body>
</html>
