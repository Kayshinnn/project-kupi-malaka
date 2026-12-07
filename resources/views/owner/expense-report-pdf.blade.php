<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fileName }}</title>
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; background-color: #f8fafc; color: #0f172a; }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .print-page { box-shadow: none !important; border: none !important; padding: 0 !important; width: 100% !important; margin: 0 !important; }
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        }
    </style>
</head>
<body class="py-6 sm:py-10 px-3 sm:px-6">

    <!-- TOP ACTION BAR (NO-PRINT) -->
    <div class="max-w-4xl mx-auto mb-6 flex items-center justify-between no-print bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <a href="{{ route('owner.dashboard', ['tab' => 'expenses']) }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm font-bold text-slate-700 hover:bg-slate-100 flex items-center gap-2 transition">
            &larr; Kembali ke Dashboard Belanja
        </a>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-xs sm:text-sm font-bold shadow-lg shadow-orange-500/30 flex items-center gap-2 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- DOCUMENT CONTAINER -->
    <div class="print-page max-w-4xl mx-auto bg-white p-8 sm:p-12 rounded-3xl border border-slate-200 shadow-md">
        
        <!-- HEADER SURAT RESMI -->
        <div class="flex items-start justify-between border-b-2 border-slate-900 pb-6 mb-6">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-orange-500 flex items-center justify-center font-black text-2xl text-white shadow-md">
                    KM
                </div>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 uppercase">Kupi Malaka</h1>
                    <p class="text-xs font-bold text-orange-600 uppercase tracking-widest">Coffee Shop, Eatery & Resto</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Jl. Ahmad Yani, Bengkalis Kota, Kec. Bengkalis, Riau 28752 | Telp: 0822-8356-9192</p>
                </div>
            </div>
            <div class="text-right">
                <div class="inline-block px-3 py-1 bg-orange-50 text-orange-700 text-xs font-black rounded-lg border border-orange-200 uppercase">
                    SIPIKA System
                </div>
                <div class="text-[11px] text-slate-400 mt-1">Dicetak: {{ date('d F Y, H:i') }} WIB</div>
            </div>
        </div>

        <!-- JUDUL & PERIODE LAPORAN -->
        <div class="text-center mb-8">
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight uppercase">Laporan Belanja Harian & Pengeluaran Bahan</h2>
            <p class="text-sm font-semibold text-slate-600 mt-1">Periode: <span class="text-orange-600 font-bold">{{ $periodLabel }}</span></p>
        </div>

        <!-- RINGKASAN EKSEKUTIF (SUMMARY CARDS) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Pengeluaran</div>
                <div class="text-lg font-black text-orange-600 mt-1">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Jumlah Transaksi</div>
                <div class="text-lg font-black text-slate-800 mt-1">{{ $totalTrx }} Transaksi</div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Rata-rata per Nota</div>
                <div class="text-lg font-black text-slate-800 mt-1">
                    Rp {{ $totalTrx > 0 ? number_format($totalExpense / $totalTrx, 0, ',', '.') : 0 }}
                </div>
            </div>
            <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Item Bahan</div>
                <div class="text-lg font-black text-slate-800 mt-1">{{ $items->count() }} Item</div>
            </div>
        </div>

        <!-- RINCIAN PER KATEGORI -->
        <div class="mb-8 p-4 bg-slate-50 rounded-2xl border border-slate-200">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5">Distribusi Pengeluaran Berdasarkan Kategori</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                @foreach($categorySummary as $catName => $catTotal)
                    <div class="bg-white p-2.5 rounded-xl border border-slate-200 flex flex-col justify-between">
                        <span class="font-bold text-slate-600 truncate">{{ $catName }}</span>
                        <span class="font-black text-slate-900 mt-1">Rp {{ number_format($catTotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- TABEL RINCIAN BELANJA (PRD FR-25) -->
        <div class="overflow-x-auto mb-8">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold">
                        <th class="py-2.5 px-3 rounded-l-lg">No</th>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">No. Transaksi</th>
                        <th class="py-2.5 px-3">Nama Bahan / Barang</th>
                        <th class="py-2.5 px-3">Kategori</th>
                        <th class="py-2.5 px-3 text-center">Jumlah</th>
                        <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Total Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-700">
                    @forelse($items as $idx => $it)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-3 font-semibold text-slate-400">{{ $idx + 1 }}</td>
                            <td class="py-2 px-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($it->transaction_date)->format('d/m/Y') }}</td>
                            <td class="py-2 px-3 whitespace-nowrap font-mono text-[11px] font-bold text-slate-600">{{ $it->transaction_number }}</td>
                            <td class="py-2 px-3 font-bold text-slate-900">{{ $it->item_name }}</td>
                            <td class="py-2 px-3 whitespace-nowrap text-[11px] text-slate-500">{{ $it->category }}</td>
                            <td class="py-2 px-3 text-center whitespace-nowrap font-semibold">{{ (float)$it->quantity }} {{ $it->unit }}</td>
                            <td class="py-2 px-3 text-right whitespace-nowrap text-slate-600">Rp {{ number_format($it->unit_price, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right whitespace-nowrap font-extrabold text-slate-900">Rp {{ number_format($it->total_price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 font-semibold">Tidak ada transaksi belanja pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-slate-900 font-black text-slate-900 bg-slate-50">
                        <td colspan="7" class="py-3 px-3 text-right uppercase tracking-wider text-xs">Total Keseluruhan Pengeluaran:</td>
                        <td class="py-3 px-3 text-right text-sm text-orange-600">Rp {{ number_format($totalExpense, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- TANDA TANGAN & PENGESAHAN -->
        <div class="mt-12 pt-6 border-t border-slate-200 grid grid-cols-2 gap-8 text-xs text-center">
            <div>
                <p class="text-slate-400 font-semibold">Dibuat & Diverifikasi Oleh,</p>
                <div class="h-20 flex items-center justify-center">
                    <span class="text-slate-300 italic text-[11px]">(Tertanda Digital)</span>
                </div>
                <p class="font-extrabold text-slate-900 underline">Pengelola / Kasir Operasional</p>
                <p class="text-slate-500 text-[11px]">Kupi Malaka Bengkalis</p>
            </div>
            <div>
                <p class="text-slate-400 font-semibold">Mengetahui & Disetujui,</p>
                <div class="h-20 flex items-center justify-center">
                    <span class="text-slate-300 italic text-[11px]">(Tertanda Digital)</span>
                </div>
                <p class="font-extrabold text-slate-900 underline">Owner Kupi Malaka</p>
                <p class="text-slate-500 text-[11px]">Pemilik Usaha</p>
            </div>
        </div>

        <div class="mt-8 text-center text-[10px] text-slate-400 border-t border-slate-100 pt-3">
            Dokumen ini dihasilkan secara otomatis oleh SIPIKA (Sistem Informasi Kupi Malaka) &copy; {{ date('Y') }}
        </div>
    </div>

</body>
</html>
