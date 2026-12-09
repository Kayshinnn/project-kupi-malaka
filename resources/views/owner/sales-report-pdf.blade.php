<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fileName }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #FAF8F5; color: #1E1B18; }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #FFFFFF !important; padding: 0 !important; margin: 0 !important; }
            .no-print { display: none !important; }
            .print-page { box-shadow: none !important; border: none !important; padding: 12mm !important; width: 100% !important; max-width: none !important; margin: 0 !important; border-radius: 0 !important; }
            .table-wrap { overflow: visible !important; }
            .sales-table { font-size: 10px !important; width: 100% !important; table-layout: fixed !important; }
            .sales-table th, .sales-table td { padding: 6px 5px !important; }
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }
    </style>
</head>
<body class="py-6 sm:py-10 px-3 sm:px-6 antialiased">

    <!-- TOP ACTION BAR (NO-PRINT) -->
    <div class="max-w-4xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-3 no-print bg-white p-4 rounded-2xl border border-[#E6E1D8]">
        <a href="{{ route('owner.dashboard', ['tab' => 'reports']) }}"
           class="px-4 py-2 rounded-full border border-[#E6E1D8] bg-[#F2EFE9] text-[13px] font-medium text-[#1E1B18] hover:bg-[#E9E4DB] inline-flex items-center gap-2 transition">
            &larr; Kembali ke Laporan Penjualan
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[12px] text-[#5C564F] hidden sm:inline">Nama file: <strong class="text-[#1E1B18]">{{ $fileName }}.pdf</strong></span>
            <button onclick="window.print()"
                    class="px-5 py-2.5 rounded-full bg-[#082894] hover:bg-[#061E70] text-white text-[13px] font-medium inline-flex items-center gap-2 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                Simpan / Cetak PDF
            </button>
        </div>
    </div>

    <!-- A4 DOCUMENT CONTAINER -->
    <div class="print-page max-w-4xl mx-auto bg-white p-8 sm:p-12 rounded-2xl border border-[#E6E1D8]">

        <!-- KOP RESMI KUPI MALAKA -->
        <div class="flex items-start justify-between border-b-2 border-[#1E1B18] pb-6 mb-6 gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-14 h-14 rounded-full object-contain bg-white border border-[#E6E1D8] p-1.5 shrink-0">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-[#1E1B18] uppercase">Kupi Malaka</h1>
                    <p class="text-[11px] font-semibold text-[#082894] uppercase tracking-wider">Kedai Kopi & Ruang Singgah</p>
                    <p class="text-[11px] text-[#5C564F] mt-0.5">Jl. Ahmad Yani, Bengkalis Kota, Kec. Bengkalis, Riau 28752 | Telp: 0822-8356-9192</p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <div class="inline-block px-3 py-1 bg-[#F2EFE9] text-[#082894] text-[11px] font-semibold rounded-full border border-[#E6E1D8] uppercase">
                    SIPIKA Report
                </div>
                <div class="text-[11px] text-[#8A8279] mt-1.5 tabular-nums">
                    Dicetak: {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                </div>
            </div>
        </div>

        <!-- JUDUL & PERIODE LAPORAN -->
        <div class="text-center mb-8">
            <h2 class="text-xl font-bold text-[#1E1B18] tracking-tight uppercase">{{ $templateLabel }}</h2>
            <p class="text-[13px] text-[#5C564F] mt-1">
                Periode: <strong class="text-[#082894]">{{ $periodLabel }}</strong>
                @if($paymentMethod) · Metode: <strong class="text-[#1E1B18]">{{ $paymentMethod }}</strong>@endif
                @if($status) · Status: <strong class="text-[#1E1B18]">{{ $status }}</strong>@endif
            </p>
        </div>

        <!-- RINGKASAN EKSEKUTIF -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E6E1D8]">
                <div class="text-[11px] font-medium text-[#8A8279] uppercase">Total Omzet (Lunas)</div>
                <div class="text-lg font-bold text-[#082894] mt-1 tabular-nums">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E6E1D8]">
                <div class="text-[11px] font-medium text-[#8A8279] uppercase">Transaksi Lunas</div>
                <div class="text-lg font-bold text-[#1E1B18] mt-1 tabular-nums">{{ $paidOrders }} <span class="text-xs font-normal text-[#8A8279]">/ {{ $totalOrders }}</span></div>
            </div>
            <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E6E1D8]">
                <div class="text-[11px] font-medium text-[#8A8279] uppercase">Pembayaran Tunai</div>
                <div class="text-base font-bold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($cashRevenue, 0, ',', '.') }}</div>
            </div>
            <div class="p-4 bg-[#FAF8F5] rounded-xl border border-[#E6E1D8]">
                <div class="text-[11px] font-medium text-[#8A8279] uppercase">Pembayaran QRIS</div>
                <div class="text-base font-bold text-[#1E1B18] mt-1 tabular-nums">Rp {{ number_format($qrisRevenue, 0, ',', '.') }}</div>
            </div>
        </div>

        <!-- MENU TERLARIS PERIODE INI -->
        @if($topMenus->isNotEmpty())
            <div class="mb-7 p-4 bg-[#FAF8F5] rounded-xl border border-[#E6E1D8]">
                <div class="text-[11px] font-semibold text-[#5C564F] uppercase tracking-wider mb-3">Menu Terlaris Periode Ini</div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
                    @foreach($topMenus as $tm)
                        <div class="bg-white p-2.5 rounded-lg border border-[#E6E1D8]">
                            <div class="font-semibold text-[#1E1B18] truncate" title="{{ $tm->menu_name }}">{{ $tm->menu_name }}</div>
                            <div class="text-[11px] text-[#082894] font-semibold mt-0.5 tabular-nums">{{ $tm->total_qty }} porsi</div>
                            <div class="text-[11px] text-[#8A8279] tabular-nums">Rp {{ number_format($tm->total_sales, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- TABEL RINCIAN TRANSAKSI PENJUALAN -->
        <div class="table-wrap overflow-x-auto mb-8">
            <table class="sales-table w-full table-fixed text-left text-[11px] border-collapse">
                <colgroup>
                    <col class="w-[5%]">
                    <col class="w-[16%]">
                    <col class="w-[12%]">
                    <col class="w-[14%]">
                    <col class="w-[15%]">
                    <col class="w-[9%]">
                    <col class="w-[14%]">
                    <col class="w-[15%]">
                </colgroup>
                <thead>
                    <tr class="bg-[#F2EFE9] text-[#1E1B18] border-y-2 border-[#1E1B18] font-semibold">
                        <th class="py-2.5 px-2">No</th>
                        <th class="py-2.5 px-2">Tanggal</th>
                        <th class="py-2.5 px-2">No. Order</th>
                        <th class="py-2.5 px-2">Pelanggan</th>
                        <th class="py-2.5 px-2">Layanan</th>
                        <th class="py-2.5 px-2">Metode</th>
                        <th class="py-2.5 px-2">Status</th>
                        <th class="py-2.5 px-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E6E1D8] text-[#1E1B18]">
                    @forelse($orders as $idx => $ord)
                        <tr>
                            <td class="py-2 px-2 align-top text-[#8A8279] tabular-nums">{{ $idx + 1 }}</td>
                            <td class="py-2 px-2 align-top tabular-nums text-[#5C564F] leading-snug">
                                <div>{{ \Carbon\Carbon::parse($ord->created_at)->timezone('Asia/Jakarta')->format('d/m/Y') }}</div>
                                <div class="text-[10px] text-[#8A8279]">{{ \Carbon\Carbon::parse($ord->created_at)->timezone('Asia/Jakarta')->format('H:i') }} WIB</div>
                            </td>
                            <td class="py-2 px-2 align-top font-semibold tabular-nums break-words">{{ $ord->order_number }}</td>
                            <td class="py-2 px-2 align-top font-medium break-words">{{ $ord->customer_name }}</td>
                            <td class="py-2 px-2 align-top text-[#5C564F] leading-snug break-words">
                                {{ $ord->order_type }}{{ $ord->table_number && $ord->table_number !== '-' ? ' · Meja ' . $ord->table_number : '' }}
                            </td>
                            <td class="py-2 px-2 align-top text-[#5C564F]">{{ $ord->payment_method }}</td>
                            <td class="py-2 px-2 align-top leading-snug">
                                <span class="{{ $ord->status === 'Dibatalkan' ? 'text-red-700' : ($ord->status === 'Menunggu Pembayaran' ? 'text-[#8A8279]' : 'text-[#082894] font-medium') }}">
                                    {{ $ord->status }}
                                </span>
                            </td>
                            <td class="py-2 px-2 align-top text-right whitespace-nowrap font-semibold tabular-nums">
                                Rp {{ number_format($ord->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-[#8A8279]">Tidak ada transaksi penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-[#1E1B18] font-bold bg-[#FAF8F5]">
                        <td colspan="6" class="py-3 px-2 text-right uppercase text-[10px] tracking-wider text-[#5C564F]">
                            Total Omzet Lunas (Rata-rata Rp {{ number_format($avgOrder, 0, ',', '.') }}/order):
                        </td>
                        <td colspan="2" class="py-3 px-2 text-right text-[13px] text-[#082894] tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-8 text-center text-[10px] text-[#8A8279] border-t border-[#E6E1D8] pt-3">
            Dokumen ini dihasilkan secara otomatis oleh SIPIKA (Sistem Informasi Kupi Malaka) &copy; {{ date('Y') }}
        </div>
    </div>

    <script>
        // Otomatis buka dialog Simpan PDF jika diakses dengan parameter ?autoprint=1
        if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 350);
            });
        }
    </script>
</body>
</html>
