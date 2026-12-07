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
    <div class="px-5 md:px-8 py-3 bg-[#F2EFE9] border-b border-[#E6E1D8] flex items-center justify-between text-[13px] text-[#5C564F]">
        <div>Antrean aktif: <strong class="text-[#1E1B18] tabular-nums" x-text="filteredOrders().length">0</strong> pesanan</div>
        <button @click="fetchQueue()" class="font-medium text-[#082894] hover:underline">Sinkronkan sekarang</button>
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
                <article class="bg-white border border-[#E6E1D8] rounded-2xl flex flex-col justify-between overflow-hidden">
                    <div>
                        <div class="p-5 border-b border-[#E6E1D8] flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[16px] font-semibold text-[#1E1B18] tabular-nums" x-text="ord.order_number"></div>
                                <div class="text-[14px] text-[#5C564F] mt-0.5" x-text="ord.customer_name"></div>
                                <div class="text-[12px] text-[#8A8279]" x-text="ord.order_type + (ord.table_number && ord.table_number !== '-' ? ' · Meja ' + ord.table_number : '')"></div>
                            </div>
                            <div class="text-right tabular-nums">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[12px] font-medium"
                                      :class="ord.wait_minutes >= 10 ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-[#F2EFE9] text-[#1E1B18]'"
                                      x-text="ord.wait_minutes + ' mnt'"></span>
                                <div class="text-[12px] text-[#8A8279] mt-1" x-text="ord.paid_time_formatted"></div>
                            </div>
                        </div>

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
                        <button @click="markReady(ord.id)" class="btn-primary flex-1 !min-h-[40px] !py-2">Siap Saji</button>
                        <button @click="reportIssue(ord.id)" class="btn-secondary !min-h-[40px] !py-2 !px-4">Kendala</button>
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
                clockText: '00:00:00',
                prevCount: 0,

                initKds() {
                    this.tickClock();
                    setInterval(() => this.tickClock(), 1000);
                    this.fetchQueue();
                    setInterval(() => this.fetchQueue(), 4000);
                },
                tickClock() { this.clockText = new Date().toLocaleTimeString('id-ID', { hour12: false }); },
                filteredOrders() {
                    if (this.station === 'makanan') return this.orders.filter(o => o.makanan_items?.length > 0);
                    if (this.station === 'minuman') return this.orders.filter(o => o.minuman_items?.length > 0);
                    return this.orders;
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
                async markReady(id) {
                    const res = await fetch(`/kitchen/orders/${id}/mark-ready`, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                    });
                    if (res.ok) this.fetchQueue();
                },
                async reportIssue(id) {
                    const msg = prompt('Tuliskan kendala atau bahan habis untuk dilaporkan ke kasir:');
                    if (!msg) return;
                    await fetch(`/kitchen/orders/${id}/report-issue`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ issue_message: msg })
                    });
                    this.fetchQueue();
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
