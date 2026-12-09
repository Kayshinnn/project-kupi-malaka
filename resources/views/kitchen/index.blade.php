<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kitchen Display System — Kupi Malaka</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="min-h-screen bg-[#FAF8F5] text-[#1E1B18] flex flex-col select-none antialiased" x-data="kdsBoard()" x-init="initKds()">

    <!-- Warm Light Top Bar (Consistent Theme — PRD Section 2 #3) -->
    <header class="bg-[#FAF8F5] border-b border-[#E6E1D8] px-5 md:px-8 h-[72px] flex items-center justify-between gap-4 shrink-0">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1">
            <div class="leading-tight">
                <h1 class="text-[16px] font-semibold text-[#1E1B18]">Kitchen Display System</h1>
                <div class="text-[13px] text-[#5C564F] flex items-center gap-2 tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isOnline ? 'bg-[#082894]' : 'bg-red-600'"></span>
                    <span x-text="isOnline ? 'Terhubung' : 'Terputus'"></span>
                    <span>·</span>
                    <span x-text="clockText">00:00:00</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <div class="hidden md:flex items-center gap-1.5">
                <button @click="station = 'all'" :class="station === 'all' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="px-4 py-2 rounded-full border text-[13px] font-medium">Semua</button>
                <button @click="station = 'makanan'" :class="station === 'makanan' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="px-4 py-2 rounded-full border text-[13px] font-medium">Dapur</button>
                <button @click="station = 'minuman'" :class="station === 'minuman' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'" class="px-4 py-2 rounded-full border text-[13px] font-medium">Bar Kopi</button>
            </div>
            <button @click="soundOn = !soundOn" class="btn-back" x-text="soundOn ? 'Suara Aktif' : 'Suara Bisu'"></button>
            <form method="POST" action="{{ route('logout') }}" class="inline m-0">
                @csrf
                <button type="submit" class="btn-back">Keluar</button>
            </form>
        </div>
    </header>

    <!-- Queue Info Bar -->
    <div class="px-5 md:px-8 py-3 bg-[#F2EFE9] border-b border-[#E6E1D8] flex flex-wrap items-center justify-between gap-2 text-[13px] text-[#5C564F]">
        <div class="flex items-center gap-3">
            <span>Antrean aktif: <strong class="text-[#1E1B18] tabular-nums" x-text="filteredOrders().length">0</strong> pesanan</span>
            <span class="text-[#E6E1D8]">|</span>
            <span>Siap disajikan: <strong class="text-[#082894] tabular-nums" x-text="readyCount()">0</strong></span>
        </div>
        <button @click="fetchQueue()" class="font-medium text-[#082894] hover:underline">Sinkronkan sekarang</button>
    </div>

    <!-- Toast Feedback -->
    <div x-show="toastMessage" x-cloak
         class="fixed bottom-5 right-5 z-50 max-w-sm bg-[#1E1B18] text-white px-5 py-3.5 rounded-2xl text-[13px] font-medium flex items-center justify-between gap-4 border border-[#3A3530]">
        <span x-text="toastMessage"></span>
        <button @click="toastMessage = ''" class="text-[#A8A29A] hover:text-white text-[12px]">Tutup</button>
    </div>

    <main class="flex-1 p-5 md:p-8 max-w-[1360px] w-full mx-auto">
        <template x-if="filteredOrders().length === 0">
            <div class="py-24 text-center border-y border-[#E6E1D8]">
                <h2 class="text-[22px] font-semibold text-[#1E1B18]">Antrean Dapur Kosong</h2>
                <p class="text-[15px] text-[#5C564F] mt-1">Pesanan baru yang sudah dibayar akan otomatis tampil di layar ini.</p>
            </div>
        </template>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6" x-show="filteredOrders().length > 0">
            <template x-for="ord in filteredOrders()" :key="ord.id">
                <article class="bg-white rounded-2xl flex flex-col justify-between overflow-hidden transition-colors"
                         :class="ord.kitchen_status === 'Siap Disajikan' ? 'border-2 border-[#082894]' : 'border border-[#E6E1D8]'">
                    <div>
                        <template x-if="ord.kitchen_status === 'Siap Disajikan'">
                            <div class="px-5 py-2 bg-[#082894] text-white text-[12px] font-medium flex items-center justify-between">
                                <span>Siap Disajikan</span>
                                <span class="opacity-85">Menunggu Kasir</span>
                            </div>
                        </template>

                        <div class="p-5 border-b border-[#E6E1D8] flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[16px] font-semibold text-[#1E1B18] tabular-nums" x-text="ord.order_number"></div>
                                <div class="text-[14px] text-[#5C564F] mt-0.5" x-text="ord.customer_name"></div>
                                <div class="text-[12px] text-[#8A8279]" x-text="ord.order_type + (ord.table_number && ord.table_number !== '-' ? ' · Meja ' + ord.table_number : '')"></div>
                            </div>
                            <div class="text-right tabular-nums shrink-0">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-medium whitespace-nowrap"
                                      :class="Math.floor(ord.wait_minutes) >= 10 && ord.kitchen_status !== 'Siap Disajikan' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-[#F2EFE9] text-[#1E1B18]'"
                                      x-text="Math.floor(ord.wait_minutes || 0) + ' mnt'"></span>
                                <div class="text-[12px] text-[#8A8279] mt-1 whitespace-nowrap" x-text="ord.paid_time_formatted"></div>
                            </div>
                        </div>

                        <template x-if="ord.kitchen_alert">
                            <div class="mx-5 mt-4 px-3.5 py-2.5 rounded-xl bg-red-50 border border-red-200 text-[12px] text-red-800">
                                <span class="font-semibold">Kendala:</span> <span x-text="ord.kitchen_alert"></span>
                            </div>
                        </template>

                        <div class="p-5 space-y-4 text-[14px]">
                            <template x-if="(station === 'all' || station === 'makanan') && ord.makanan_items.length > 0">
                                <div>
                                    <div class="text-[12px] font-medium text-[#8A8279] mb-2">Makanan</div>
                                    <div class="space-y-2">
                                        <template x-for="it in ord.makanan_items" :key="it.id">
                                            <div class="flex items-start gap-2">
                                                <span class="font-semibold text-[#082894] tabular-nums" x-text="it.quantity + '×'"></span>
                                                <div>
                                                    <div class="font-medium text-[#1E1B18]" x-text="it.name"></div>
                                                    <template x-if="it.addons && it.addons.length">
                                                        <div class="text-[12px] text-[#8A8279]" x-text="'+ ' + it.addons.map(a => a.name || a.n).join(', ')"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <template x-if="(station === 'all' || station === 'minuman') && ord.minuman_items.length > 0">
                                <div class="pt-3 border-t border-[#E6E1D8]">
                                    <div class="text-[12px] font-medium text-[#8A8279] mb-2">Minuman</div>
                                    <div class="space-y-2">
                                        <template x-for="it in ord.minuman_items" :key="it.id">
                                            <div class="flex items-start gap-2">
                                                <span class="font-semibold text-[#082894] tabular-nums" x-text="it.quantity + '×'"></span>
                                                <div>
                                                    <div class="font-medium text-[#1E1B18]" x-text="it.name"></div>
                                                    <template x-if="it.addons && it.addons.length">
                                                        <div class="text-[12px] text-[#8A8279]" x-text="'+ ' + it.addons.map(a => a.name || a.n).join(', ')"></div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="p-4 border-t border-[#E6E1D8] bg-[#FAF8F5] flex gap-2">
                        <button @click="markReady(ord)"
                                :disabled="busyId === ord.id"
                                :class="ord.kitchen_status === 'Siap Disajikan' ? 'btn-secondary' : 'btn-primary'"
                                class="flex-1 !min-h-[40px] !py-2">
                            <span x-text="busyId === ord.id ? 'Memproses...' : (ord.kitchen_status === 'Siap Disajikan' ? 'Batalkan Siap Saji' : 'Siap Saji')"></span>
                        </button>
                        <button @click="reportIssue(ord)" class="btn-secondary !min-h-[40px] !py-2 !px-4">Kendala</button>
                    </div>
                </article>
            </template>
        </div>
    </main>

    <script>
        function kdsBoard() {
            return {
                orders: [],
                station: 'all',
                soundOn: true,
                isOnline: true,
                clockText: '00:00:00 WIB',
                prevCount: 0,
                busyId: null,
                toastMessage: '',
                toastTimer: null,

                initKds() {
                    this.tickClock();
                    setInterval(() => this.tickClock(), 1000);
                    this.fetchQueue();
                    setInterval(() => this.fetchQueue(), 4000);
                },
                tickClock() {
                    this.clockText = new Date().toLocaleTimeString('id-ID', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    }) + ' WIB';
                },
                showToast(msg) {
                    this.toastMessage = msg;
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toastMessage = ''; }, 4000);
                },
                filteredOrders() {
                    if (this.station === 'makanan') return this.orders.filter(o => o.makanan_items?.length > 0);
                    if (this.station === 'minuman') return this.orders.filter(o => o.minuman_items?.length > 0);
                    return this.orders;
                },
                readyCount() {
                    return this.filteredOrders().filter(o => o.kitchen_status === 'Siap Disajikan').length;
                },
                async fetchQueue() {
                    try {
                        const res = await fetch("{{ route('kitchen.queue') }}", { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error();
                        const data = await res.json();
                        this.orders = data.orders || [];
                        this.isOnline = true;
                        if (this.orders.length > this.prevCount && this.soundOn && this.prevCount > 0) this.playChime();
                        this.prevCount = this.orders.length;
                    } catch (_) { this.isOnline = false; }
                },
                async markReady(ord) {
                    this.busyId = ord.id;
                    try {
                        const res = await fetch(`/kitchen/orders/${ord.id}/mark-ready`, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            ord.kitchen_status = data.kitchen_status;
                            if (data.kitchen_status === 'Siap Disajikan') {
                                this.showToast(`Pesanan ${ord.order_number} ditandai Siap Disajikan — notifikasi terkirim ke Kasir.`);
                            } else {
                                this.showToast(`Pesanan ${ord.order_number} dikembalikan ke status diproses.`);
                            }
                            await this.fetchQueue();
                        } else {
                            this.showToast(data.message || 'Gagal memperbarui status pesanan.');
                        }
                    } catch (_) {
                        this.showToast('Koneksi gagal saat mengirim status ke Kasir.');
                    } finally {
                        this.busyId = null;
                    }
                },
                async reportIssue(ord) {
                    const msg = prompt('Tuliskan kendala atau bahan habis untuk dilaporkan ke kasir:');
                    if (!msg) return;
                    const res = await fetch(`/kitchen/orders/${ord.id}/report-issue`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ issue_message: msg })
                    });
                    if (res.ok) {
                        this.showToast(`Kendala pada ${ord.order_number} berhasil dilaporkan ke Kasir.`);
                        this.fetchQueue();
                    }
                },
                playChime() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        const osc = ctx.createOscillator();
                        osc.type = 'sine'; osc.frequency.setValueAtTime(880, ctx.currentTime);
                        osc.connect(ctx.destination); osc.start(); osc.stop(ctx.currentTime + 0.18);
                    } catch (_) {}
                }
            }
        }
    </script>
</body>
</html>
