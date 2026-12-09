<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Terminal Kasir — Kupi Malaka</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        @media print { .no-print { display: none !important; } .print-only { display: block !important; } }
        .print-only { display: none; }
    </style>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-[#1E1B18] antialiased flex flex-col lg:flex-row" x-data="adminTerminal()" x-init="initAdmin()">

    <!-- Warm Light Sidebar (Consistent Theme — PRD Section 2 #3) -->
    <aside class="no-print lg:w-64 lg:min-h-screen bg-[#F2EFE9] border-b lg:border-b-0 lg:border-r border-[#E6E1D8] flex flex-col justify-between shrink-0">
        <div>
            <div class="h-[72px] px-6 flex items-center gap-3 border-b border-[#E6E1D8]">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1 shrink-0">
                <div class="leading-tight min-w-0">
                    <span class="block text-[15px] font-semibold text-[#1E1B18] truncate">Kupi Malaka</span>
                    <span class="block text-[12px] text-[#5C564F]">Terminal Kasir</span>
                </div>
            </div>

            <nav class="p-4 flex lg:flex-col gap-2 overflow-x-auto no-scrollbar">
                <button @click="activeTab = 'transactions'"
                        :class="activeTab === 'transactions' ? 'bg-[#082894] text-white' : 'text-[#5C564F] hover:bg-[#E9E4DB] hover:text-[#1E1B18]'"
                        class="flex items-center justify-between px-4 py-2.5 min-h-[44px] rounded-full text-[14px] font-medium whitespace-nowrap transition-colors">
                    <span>Pesanan Berjalan</span>
                    <span class="ml-2 px-2 py-0.5 rounded-full text-[12px] tabular-nums"
                          :class="activeTab === 'transactions' ? 'bg-white text-[#082894]' : 'bg-white text-[#1E1B18]'">
                        {{ $todayOrders->where('status', 'Menunggu Pembayaran')->count() }}
                    </span>
                </button>
                <button @click="activeTab = 'pos'"
                        :class="activeTab === 'pos' ? 'bg-[#082894] text-white' : 'text-[#5C564F] hover:bg-[#E9E4DB] hover:text-[#1E1B18]'"
                        class="flex items-center justify-between px-4 py-2.5 min-h-[44px] rounded-full text-[14px] font-medium whitespace-nowrap transition-colors">
                    <span>Kasir Manual (POS)</span>
                </button>
                <button @click="activeTab = 'inventory'"
                        :class="activeTab === 'inventory' ? 'bg-[#082894] text-white' : 'text-[#5C564F] hover:bg-[#E9E4DB] hover:text-[#1E1B18]'"
                        class="flex items-center justify-between px-4 py-2.5 min-h-[44px] rounded-full text-[14px] font-medium whitespace-nowrap transition-colors">
                    <span>Ketersediaan Menu</span>
                    <span class="ml-2 text-[12px] opacity-75 tabular-nums">{{ $menus->count() }}</span>
                </button>
            </nav>
        </div>

        <div class="hidden lg:block p-6 border-t border-[#E6E1D8] space-y-4">
            <div>
                <div class="text-[12px] text-[#8A8279]">Operator aktif</div>
                <div class="text-[14px] font-semibold text-[#1E1B18]">{{ auth()->check() ? auth()->user()->name : 'Admin Kasir' }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondary w-full !bg-white">Keluar</button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="no-print flex-1 flex flex-col min-w-0">
        <header class="h-[72px] px-5 md:px-8 border-b border-[#E6E1D8] bg-[#FAF8F5] flex items-center justify-between gap-4 shrink-0">
            <div>
                <h1 class="text-[20px] md:text-[24px] font-semibold text-[#1E1B18] leading-tight"
                    x-text="activeTab === 'transactions' ? 'Pesanan Berjalan' : (activeTab === 'pos' ? 'Pemesanan Manual (POS)' : 'Ketersediaan Menu')"></h1>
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
            <div class="px-5 md:px-8 py-3 bg-[#F2EFE9] border-b border-[#E6E1D8] text-[14px] font-medium text-[#1E1B18] flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-[#5C564F]">Tutup</button>
            </div>
        @endif
        @if(session('error'))
            <div class="px-5 md:px-8 py-3 bg-red-50 border-b border-red-200 text-[14px] font-medium text-red-800 flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button onclick="this.parentElement.remove()" class="text-red-700">Tutup</button>
            </div>
        @endif

        <!-- TAB 1: PESANAN BERJALAN -->
        <main x-show="activeTab === 'transactions'" class="flex-1 px-5 md:px-8 py-8 space-y-8">
            <!-- Open Hairline KPI Row (Anti "Serba Kotak") -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 pb-8 border-b border-[#E6E1D8]">
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Menunggu Bayar</div>
                    <div class="text-[28px] font-semibold text-[#082894] mt-1 tabular-nums">{{ $todayOrders->where('status', 'Menunggu Pembayaran')->count() }}</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Sudah Dibayar</div>
                    <div class="text-[28px] font-semibold text-[#1E1B18] mt-1 tabular-nums">{{ $todayOrders->where('status', 'Sudah Dibayar')->count() }}</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Selesai Hari Ini</div>
                    <div class="text-[28px] font-semibold text-[#1E1B18] mt-1 tabular-nums">{{ $todayOrders->where('status', 'Selesai')->count() }}</div>
                </div>
                <div class="pt-4 border-t border-[#E6E1D8]">
                    <div class="text-[13px] text-[#8A8279]">Total Omzet Hari Ini</div>
                    <div class="text-[24px] font-semibold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($todayOrders->where('status', '!=', 'Dibatalkan')->sum('total_amount'), 0, ',', '.') }}</div>
                </div>
            </div>

            @php
                $readyFromKitchen = $todayOrders->filter(fn($o) => $o->status === 'Sudah Dibayar' && ($o->kitchen_status ?? '') === 'Siap Disajikan');
            @endphp

            @if($readyFromKitchen->isNotEmpty())
                <div class="bg-white border-2 border-[#082894] rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="text-[14px] font-semibold text-[#082894]">
                            Pesanan Siap Disajikan dari Dapur ({{ $readyFromKitchen->count() }})
                        </div>
                        <div class="text-[13px] text-[#5C564F]">
                            @foreach($readyFromKitchen as $rk)
                                <span class="inline-block mr-3 font-medium text-[#1E1B18]">
                                    {{ $rk->order_number }} ({{ $rk->customer_name }}{{ $rk->table_number && $rk->table_number !== '-' ? ' · Meja ' . $rk->table_number : '' }})
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <button @click="statusFilter = 'Sudah Dibayar'" class="btn-primary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">Lihat Pesanan</button>
                </div>
            @endif

            <!-- Status Filter Pills -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                    @foreach(['all' => 'Semua', 'Menunggu Pembayaran' => 'Menunggu Bayar', 'Sudah Dibayar' => 'Sudah Dibayar', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'] as $stKey => $stLabel)
                        <button @click="statusFilter = '{{ $stKey }}'"
                                :class="statusFilter === '{{ $stKey }}' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'"
                                class="px-4 py-2 rounded-full border text-[13px] font-medium whitespace-nowrap transition-colors">
                            {{ $stLabel }}
                        </button>
                    @endforeach
                </div>
                <button @click="window.location.reload()" class="btn-secondary !min-h-[38px] !py-2 !px-4 !text-[13px]">Muat Ulang</button>
            </div>

            <!-- Orders Table -->
            @if($todayOrders->isEmpty())
                <div class="py-16 text-center border-y border-[#E6E1D8] space-y-4">
                    <p class="text-[18px] font-semibold text-[#1E1B18]">Belum ada pesanan hari ini</p>
                    <p class="text-[14px] text-[#5C564F]">Pesanan baru dari pelanggan atau kasir POS akan tampil otomatis di sini.</p>
                    <button @click="activeTab = 'pos'" class="btn-primary">Buat Pesanan Manual</button>
                </div>
            @else
                <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                    <table class="w-full text-left border-collapse text-[14px]">
                        <thead>
                            <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                                <th class="py-3.5 px-4">No. Pesanan</th>
                                <th class="py-3.5 px-4">Pelanggan</th>
                                <th class="py-3.5 px-4">Item</th>
                                <th class="py-3.5 px-4">Total</th>
                                <th class="py-3.5 px-4">Status & Dapur</th>
                                <th class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E1D8]">
                            @foreach($todayOrders as $ord)
                                @php
                                    $isKitchenReady = $ord->status === 'Sudah Dibayar' && ($ord->kitchen_status ?? '') === 'Siap Disajikan';
                                @endphp
                                <tr x-show="statusFilter === 'all' || statusFilter === '{{ $ord->status }}'"
                                    class="{{ $isKitchenReady ? 'bg-[#082894]/[0.04] hover:bg-[#082894]/[0.07]' : 'hover:bg-[#FAF8F5]' }}">
                                    <td class="py-4 px-4 align-top tabular-nums">
                                        <div class="font-semibold text-[#1E1B18]">{{ $ord->order_number }}</div>
                                        <div class="text-[12px] text-[#8A8279]">{{ \Carbon\Carbon::parse($ord->created_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB · {{ $ord->payment_method }}</div>
                                    </td>
                                    <td class="py-4 px-4 align-top">
                                        <div class="font-medium text-[#1E1B18]">{{ $ord->customer_name }}</div>
                                        <div class="text-[12px] text-[#8A8279]">{{ $ord->order_type }}{{ $ord->table_number && $ord->table_number !== '-' ? ' · Meja ' . $ord->table_number : '' }}</div>
                                    </td>
                                    <td class="py-4 px-4 align-top max-w-xs text-[13px] text-[#5C564F]">
                                        @foreach($ord->items as $it)
                                            <div><strong class="text-[#1E1B18]">{{ $it->quantity }}×</strong> {{ $it->menu_name }}</div>
                                        @endforeach
                                    </td>
                                    <td class="py-4 px-4 align-top font-semibold text-[#1E1B18] tabular-nums whitespace-nowrap">Rp {{ number_format($ord->total_amount, 0, ',', '.') }}</td>
                                    <td class="py-4 px-4 align-top text-[13px] font-medium space-y-1.5">
                                        <div class="{{ $ord->status === 'Menunggu Pembayaran' ? 'text-[#082894]' : ($ord->status === 'Dibatalkan' ? 'text-red-700' : 'text-[#5C564F]') }}">
                                            {{ $ord->status }}
                                        </div>
                                        @if($ord->status === 'Sudah Dibayar')
                                            @if($isKitchenReady)
                                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#082894] text-white">
                                                    Dapur: Siap Disajikan
                                                </span>
                                            @else
                                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F2EFE9] text-[#5C564F]">
                                                    Dapur: Sedang Disiapkan
                                                </span>
                                            @endif
                                        @endif
                                        @if(!empty($ord->kitchen_alert))
                                            <div class="text-[12px] text-red-700 bg-red-50 border border-red-200 rounded-lg px-2.5 py-1">
                                                Kendala Dapur: {{ $ord->kitchen_alert }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 align-top text-right whitespace-nowrap space-x-2">
                                        @if($ord->status === 'Menunggu Pembayaran')
                                            <form action="{{ route('admin.orders.confirm-payment', $ord->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="btn-primary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">Konfirmasi Bayar</button>
                                            </form>
                                            <form action="{{ route('admin.orders.cancel', $ord->id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan pesanan ini?')">
                                                @csrf
                                                <button type="submit" class="btn-secondary !min-h-[36px] !py-1.5 !px-3.5 !text-[13px]">Batal</button>
                                            </form>
                                        @elseif($ord->status === 'Sudah Dibayar')
                                            <form action="{{ route('admin.orders.complete', $ord->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="btn-primary !min-h-[36px] !py-1.5 !px-4 !text-[13px]">{{ $isKitchenReady ? 'Antar & Selesai' : 'Selesai' }}</button>
                                            </form>
                                        @endif
                                        <button type="button" @click="printReceipt(@js($ord))" class="btn-secondary !min-h-[36px] !py-1.5 !px-3.5 !text-[13px]">Struk</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </main>

        <!-- TAB 2: KASIR MANUAL (POS) -->
        <main x-show="activeTab === 'pos'" x-cloak class="flex-1 grid grid-cols-1 xl:grid-cols-12 min-h-0">
            <div class="xl:col-span-8 p-5 md:p-8 xl:border-r border-[#E6E1D8] overflow-y-auto space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                        <button @click="posCat = 'all'" :class="posCat === 'all' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="px-4 py-2 rounded-full border text-[13px] font-medium whitespace-nowrap">Semua</button>
                        @foreach($categories as $c)
                            <button @click="posCat = '{{ $c->id }}'" :class="posCat === '{{ $c->id }}' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="px-4 py-2 rounded-full border text-[13px] font-medium whitespace-nowrap">{{ $c->name }}</button>
                        @endforeach
                    </div>
                    <input type="text" x-model="posSearch" placeholder="Cari menu..." class="input-warm !w-full sm:!w-52 !rounded-full !min-h-[40px]">
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 gap-5">
                    @foreach($menus->where('is_available', true) as $m)
                        <button type="button"
                                x-show="(posCat === 'all' || posCat === '{{ $m->category_id }}') && (!posSearch || '{{ strtolower(addslashes($m->name)) }}'.includes(posSearch.toLowerCase()))"
                                @click="addPosItem({ id: {{ $m->id }}, name: @js($m->name), price: {{ (int)$m->price }} })"
                                class="catalog-card text-left flex flex-col">
                            <div class="aspect-video w-full overflow-hidden bg-[#F2EFE9]">
                                <img src="{{ $m->image_url }}" alt="{{ $m->name }}" loading="lazy" class="w-full h-full object-cover">
                            </div>
                            <div class="p-4">
                                <div class="text-[14px] font-semibold text-[#1E1B18] line-clamp-1">{{ $m->name }}</div>
                                <div class="text-[14px] font-medium text-[#082894] mt-1 tabular-nums">Rp {{ number_format($m->price, 0, ',', '.') }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="xl:col-span-4 bg-white p-6 md:p-8 flex flex-col justify-between">
                <div class="space-y-5">
                    <div class="flex items-center justify-between pb-4 border-b border-[#E6E1D8]">
                        <h2 class="text-[17px] font-semibold text-[#1E1B18]">Pesanan Kasir</h2>
                        <button type="button" @click="posCart = []" x-show="posCart.length > 0" class="text-[13px] text-[#8A8279] hover:text-red-700">Bersihkan</button>
                    </div>

                    <div class="space-y-3">
                        <input type="text" x-model="posCustomer" placeholder="Nama Pelanggan" class="input-warm">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="posType = 'Dine In'" :class="posType === 'Dine In' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="min-h-[42px] rounded-full border text-[13px] font-medium">Dine In</button>
                            <button type="button" @click="posType = 'Take Away'" :class="posType === 'Take Away' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="min-h-[42px] rounded-full border text-[13px] font-medium">Take Away</button>
                        </div>
                        <div x-show="posType === 'Dine In'">
                            <input type="text" x-model="posTable" placeholder="Nomor Meja (cth: 04)" class="input-warm tabular-nums">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="posPay = 'Cash'" :class="posPay === 'Cash' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="min-h-[42px] rounded-full border text-[13px] font-medium">Tunai</button>
                            <button type="button" @click="posPay = 'QRIS'" :class="posPay === 'QRIS' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="min-h-[42px] rounded-full border text-[13px] font-medium">QRIS</button>
                        </div>
                    </div>

                    <div class="border-t border-[#E6E1D8] pt-4 space-y-3 max-h-64 overflow-y-auto">
                        <template x-if="posCart.length === 0">
                            <p class="text-[14px] text-[#8A8279] py-6 text-center">Pilih menu di sebelah kiri.</p>
                        </template>
                        <template x-for="(it, idx) in posCart" :key="it.id">
                            <div class="flex items-center justify-between gap-3 text-[14px] pb-3 border-b border-[#E6E1D8]">
                                <div class="min-w-0">
                                    <div class="font-medium text-[#1E1B18] truncate" x-text="it.name"></div>
                                    <div class="text-[13px] text-[#5C564F] tabular-nums" x-text="formatRp(it.price * it.qty)"></div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="updatePosQty(idx, -1)" class="w-7 h-7 rounded-full bg-[#F2EFE9] border border-[#E6E1D8]">−</button>
                                    <span class="w-5 text-center font-semibold tabular-nums" x-text="it.qty"></span>
                                    <button type="button" @click="updatePosQty(idx, 1)" class="w-7 h-7 rounded-full bg-[#082894] text-white">+</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-5 border-t border-[#E6E1D8] mt-6 space-y-4">
                    <div class="flex items-baseline justify-between">
                        <span class="text-[14px] text-[#5C564F]">Total</span>
                        <span class="text-[22px] font-semibold text-[#1E1B18] tabular-nums" x-text="formatRp(posTotal())"></span>
                    </div>
                    <button type="button" @click="submitPosOrder()" :disabled="posSubmitting || posCart.length === 0" class="btn-primary w-full">
                        <span x-text="posSubmitting ? 'Menyimpan...' : 'Buat Pesanan'"></span>
                    </button>
                </div>
            </div>
        </main>

        <!-- TAB 3: KETERSEDIAAN MENU -->
        <main x-show="activeTab === 'inventory'" x-cloak class="flex-1 p-5 md:p-8">
            <div class="overflow-x-auto bg-white border border-[#E6E1D8] rounded-2xl">
                <table class="w-full text-left border-collapse text-[14px]">
                    <thead>
                        <tr class="border-b border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#5C564F]">
                            <th class="py-3.5 px-4">Menu</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Harga</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E1D8]">
                        @foreach($menus as $m)
                            <tr class="hover:bg-[#FAF8F5]">
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18]">{{ $m->name }}</td>
                                <td class="py-3.5 px-4 text-[#5C564F] capitalize">{{ $m->category_id }}</td>
                                <td class="py-3.5 px-4 font-medium text-[#1E1B18] tabular-nums">Rp {{ number_format($m->price, 0, ',', '.') }}</td>
                                <td class="py-3.5 px-4 text-[13px] font-medium {{ $m->is_available ? 'text-[#082894]' : 'text-[#8A8279]' }}">
                                    {{ $m->is_available ? 'Tersedia' : 'Habis' }}
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <form action="{{ route('admin.menus.toggle-availability', $m->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="{{ $m->is_available ? 'btn-secondary' : 'btn-primary' }} !min-h-[36px] !py-1.5 !px-4 !text-[13px]">
                                            {{ $m->is_available ? 'Tandai Habis' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Print Receipt -->
    <div class="print-only p-6 text-xs max-w-[300px] mx-auto" x-show="receiptData">
        <div class="text-center border-b border-dashed border-black pb-3 mb-3">
            <div class="font-bold text-sm">KUPI MALAKA</div>
            <div>Jl. Ahmad Yani, Bengkalis</div>
            <div class="mt-1" x-text="receiptData?.order_number"></div>
        </div>
        <div class="mb-3">
            <div>Pelanggan: <span x-text="receiptData?.customer_name"></span></div>
            <div>Layanan: <span x-text="receiptData?.order_type"></span></div>
        </div>
        <div class="border-y border-dashed border-black py-2 space-y-1">
            <template x-for="it in (receiptData?.items || [])" :key="it.id">
                <div class="flex justify-between">
                    <span x-text="`${it.quantity}x ${it.menu_name}`"></span>
                    <span x-text="formatRp(it.subtotal)"></span>
                </div>
            </template>
        </div>
        <div class="flex justify-between font-bold text-sm pt-2">
            <span>TOTAL</span>
            <span x-text="formatRp(receiptData?.total_amount || 0)"></span>
        </div>
    </div>

    <script>
        function adminTerminal() {
            const tabParam = new URLSearchParams(window.location.search).get('tab');
            return {
                activeTab: ['transactions', 'pos', 'inventory'].includes(tabParam) ? tabParam : 'transactions',
                statusFilter: 'all',
                posCat: 'all',
                posSearch: '',
                posCustomer: '',
                posType: 'Dine In',
                posTable: '01',
                posPay: 'Cash',
                posCart: [],
                posSubmitting: false,
                receiptData: null,
                kitchenSignature: null,

                initAdmin() {
                    this.pollKitchenUpdates();
                    setInterval(() => this.pollKitchenUpdates(), 8000);
                },
                async pollKitchenUpdates() {
                    if (this.activeTab !== 'transactions') return;
                    try {
                        const res = await fetch("{{ route('kitchen.queue') }}", { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        const sig = (data.orders || []).map(o => `${o.id}:${o.kitchen_status}:${o.kitchen_alert || ''}`).join('|');
                        if (this.kitchenSignature !== null && sig !== this.kitchenSignature) {
                            window.location.reload();
                            return;
                        }
                        this.kitchenSignature = sig;
                    } catch (_) {}
                },
                formatRp(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
                addPosItem(item) {
                    const ex = this.posCart.find(c => c.id === item.id);
                    if (ex) ex.qty++; else this.posCart.push({ ...item, qty: 1 });
                },
                updatePosQty(idx, delta) {
                    this.posCart[idx].qty += delta;
                    if (this.posCart[idx].qty <= 0) this.posCart.splice(idx, 1);
                },
                posTotal() { return this.posCart.reduce((s, i) => s + i.price * i.qty, 0); },
                async submitPosOrder() {
                    if (!this.posCustomer.trim()) { alert('Harap isi nama pelanggan.'); return; }
                    if (this.posCart.length === 0) return;
                    this.posSubmitting = true;
                    try {
                        const res = await fetch("{{ route('admin.orders.create') }}", {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                            body: JSON.stringify({
                                customer_name: this.posCustomer.trim(),
                                order_type: this.posType,
                                table_number: this.posType === 'Dine In' ? this.posTable : '-',
                                payment_method: this.posPay,
                                items: this.posCart.map(i => ({ name: i.name, price: i.price, qty: i.qty, subtotal: i.price * i.qty, addons: [] }))
                            })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) { window.location.href = "{{ route('admin.dashboard') }}"; }
                        else alert(data.message || 'Gagal membuat pesanan.');
                    } finally { this.posSubmitting = false; }
                },
                printReceipt(ord) { this.receiptData = ord; this.$nextTick(() => window.print()); }
            }
        }
    </script>
</body>
</html>
