<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LandingController extends Controller
{
    /**
     * Tampilan Landing Page Publik Kupi Malaka (Berdasarkan PRD)
     */
    public function index()
    {
        // 1. Ambil Menu dari Database SIPIKA (Terintegrasi Otomatis)
        $allMenus = DB::table('menus')
            ->where('is_available', true)
            ->orderBy('name')
            ->get();

        // Foto representatif menu aesthetic
        $menuPhotos = [
            'Black Coffee' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?q=80&w=600&auto=format&fit=crop',
            'Kopi Susu Malaka' => 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?q=80&w=600&auto=format&fit=crop',
            'Kopi Aren Malaka' => 'https://images.unsplash.com/photo-1541167760496-1628856ab772?q=80&w=600&auto=format&fit=crop',
            'Cappuccino' => 'https://images.unsplash.com/photo-1534778101976-62847782c213?q=80&w=600&auto=format&fit=crop',
            'Coffee Latte' => 'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?q=80&w=600&auto=format&fit=crop',
            'Pistachio Latte' => 'https://images.unsplash.com/photo-1529892485617-25f63cd7b1e9?q=80&w=600&auto=format&fit=crop',
            'Vanilla Latte' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?q=80&w=600&auto=format&fit=crop',
            'Caramel Latte' => 'https://images.unsplash.com/photo-1582293041079-7814c2f12063?q=80&w=600&auto=format&fit=crop',
            'Butterscotch Latte' => 'https://images.unsplash.com/photo-1577968897966-3d4325b36b61?q=80&w=600&auto=format&fit=crop',
            'Caramel Macchiato' => 'https://images.unsplash.com/photo-1485808191679-5f86510681a2?q=80&w=600&auto=format&fit=crop',
            'Coklat' => 'https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?q=80&w=600&auto=format&fit=crop',
            'Matcha' => 'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?q=80&w=600&auto=format&fit=crop',
            'Red Velvet' => 'https://images.unsplash.com/photo-1579954115545-a95591f28bfc?q=80&w=600&auto=format&fit=crop',
            'Milo Es' => 'https://images.unsplash.com/photo-1556881286-fc6915169721?q=80&w=600&auto=format&fit=crop',
            'Leci Tea' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?q=80&w=600&auto=format&fit=crop',
            'Lemon Tea' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?q=80&w=600&auto=format&fit=crop',
            'Teh Malaka' => 'https://images.unsplash.com/photo-1576092768241-dec231879fc3?q=80&w=600&auto=format&fit=crop',
            'Thai Tea' => 'https://images.unsplash.com/photo-1558857563-b37df2d2d0b6?q=80&w=600&auto=format&fit=crop',
            'Jeruk Peras' => 'https://images.unsplash.com/photo-1613478223719-2ab802602423?q=80&w=600&auto=format&fit=crop',
            'Nasi Goreng Ayam Bawang' => 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?q=80&w=600&auto=format&fit=crop',
            'Nasi Goreng Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?q=80&w=600&auto=format&fit=crop',
            'Nasi Goreng Kari Ayam Bawang' => 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?q=80&w=600&auto=format&fit=crop',
            'Nasi Goreng Kari Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1541832676-9b763b0239ab?q=80&w=600&auto=format&fit=crop',
            'Mi Kuning Ayam Bawang' => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?q=80&w=600&auto=format&fit=crop',
            'Mi Kuning Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1612927601601-6638404737ce?q=80&w=600&auto=format&fit=crop',
            'Mihun Ayam Bawang' => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?q=80&w=600&auto=format&fit=crop',
            'Mihun Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1626804475297-41608ea09aeb?q=80&w=600&auto=format&fit=crop',
            'Mi Sagu Ayam Bawang' => 'https://images.unsplash.com/photo-1552611052-33e04de081de?q=80&w=600&auto=format&fit=crop',
            'Mi Sagu Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?q=80&w=600&auto=format&fit=crop',
            'Kwetiau Udang' => 'https://images.unsplash.com/photo-1555126634-323283e090fa?q=80&w=600&auto=format&fit=crop',
            'Kwetiau Ayam Bawang' => 'https://images.unsplash.com/photo-1582878826629-29b7ad1cdc43?q=80&w=600&auto=format&fit=crop',
            'Kwetiau Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?q=80&w=600&auto=format&fit=crop',
            'Nasi Ayam Sambal Matah' => 'https://images.unsplash.com/photo-1562967914-608f82629710?q=80&w=600&auto=format&fit=crop',
            'Nasi Ayam Sambalado' => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?q=80&w=600&auto=format&fit=crop',
            'Nasi Ayam Bawang Putih' => 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?q=80&w=600&auto=format&fit=crop',
            'Nasi Ayam Merah Malaysia' => 'https://images.unsplash.com/photo-1574484284002-952d92456975?q=80&w=600&auto=format&fit=crop',
            'Ayam Katsu' => 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?q=80&w=600&auto=format&fit=crop',
            'Curry Katsu' => 'https://images.unsplash.com/photo-1625944525533-473f1a3d54e7?q=80&w=600&auto=format&fit=crop',
            'Kentang Goreng' => 'https://images.unsplash.com/photo-1576107232684-1279f3908594?q=80&w=600&auto=format&fit=crop',
            'Mix Platter' => 'https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?q=80&w=600&auto=format&fit=crop',
            'Salad Sayur' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?q=80&w=600&auto=format&fit=crop',
            'Chicken Cordon Blue' => 'https://images.unsplash.com/photo-1632778149955-e80f8ceca2e8?q=80&w=600&auto=format&fit=crop',
            'Enoki Krispi' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=600&auto=format&fit=crop',
        ];

        // Kelompokkan menu ke dalam 4 Kategori Terpilih sesuai PRD 6.3:
        // Coffee, Non-Coffee, Makanan, Snack
        $categories = [
            'coffee' => [
                'name' => 'Coffee',
                'description' => 'Racikan espresso autentik dan biji kopi pilihan dengan karakter rasa kaya.',
                'items' => []
            ],
            'non-coffee' => [
                'name' => 'Non-Coffee',
                'description' => 'Pilihan minuman segar dari teh aromatik, cokelat premium, hingga matcha lembut.',
                'items' => []
            ],
            'makanan' => [
                'name' => 'Makanan',
                'description' => 'Hidangan utama khas Nusantara dan selera Melayu yang lezat mengenyangkan.',
                'items' => []
            ],
            'snack' => [
                'name' => 'Snack',
                'description' => 'Cemilan gurih dan renyah pelengkap obrolan santai dan teman ngopi.',
                'items' => []
            ],
        ];

        foreach ($allMenus as $m) {
            $catId = $m->category_id;
            $photo = $menuPhotos[$m->name] ?? 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?q=80&w=600&auto=format&fit=crop';
            $item = [
                'id' => $m->id,
                'name' => $m->name,
                'description' => $m->description ?: 'Pilihan spesial dari dapur Kupi Malaka dengan bahan berkualitas.',
                'photo' => $photo
                // Sesuai PRD 6.3 & FR-06: Harga TIDAK dimasukkan ke tampilan publik
            ];

            if ($catId === 'kopi') {
                $categories['coffee']['items'][] = $item;
            } elseif (in_array($catId, ['nonkopi', 'teh'])) {
                $categories['non-coffee']['items'][] = $item;
            } elseif (in_array($catId, ['nasi', 'kuning', 'mihun', 'sagu', 'kwetiau', 'lauk'])) {
                $categories['makanan']['items'][] = $item;
            } elseif ($catId === 'cemilan') {
                $categories['snack']['items'][] = $item;
            }
        }

        // 2. Status Buka/Tutup Real-Time (FR-09)
        // Zona Waktu Indonesia Barat (WIB)
        $now = Carbon::now('Asia/Jakarta');
        $dayOfWeek = $now->dayOfWeek; // 0 = Sunday, 6 = Saturday
        $currentTime = $now->format('H:i');

        // Jam Operasional: Setiap Hari 11:30 - 22:00 WIB
        $openTime = '11:30';
        $closeDisplay = '22:00';
        $isOpen = ($currentTime >= '11:30' && $currentTime <= '22:00');

        $operatingHours = [
            'is_open' => $isOpen,
            'status_text' => $isOpen ? 'Buka Sekarang' : 'Sedang Tutup',
            'today_hours' => "Hari Ini: {$openTime} - {$closeDisplay} WIB",
            'current_time_display' => $now->format('H:i') . ' WIB',
            'schedule' => [
                ['day' => 'Senin - Jumat', 'hours' => '11:30 - 22:00 WIB'],
                ['day' => 'Sabtu - Minggu', 'hours' => '11:30 - 22:00 WIB'],
            ]
        ];

        // 3. Galeri Foto Suasana & Produk (FR-10)
        $gallery = [
            [
                'title' => 'Sudut Cozy & Hangat',
                'category' => 'Suasana Interior',
                'url' => 'https://images.unsplash.com/photo-1554118811-1e0d58224f24?q=80&w=1200&auto=format&fit=crop',
                'desc' => 'Pencahayaan warm ambient dan sofa nyaman untuk bersantai atau kerja fokus.'
            ],
            [
                'title' => 'Espresso Bar Eksklusif',
                'category' => 'Produk Kopi',
                'url' => 'https://images.unsplash.com/photo-1442512595331-e89e73853f31?q=80&w=1200&auto=format&fit=crop',
                'desc' => 'Racikan kopi dari biji kopi Nusantara pilihan yang diekstrak presisi.'
            ],
            [
                'title' => 'Ruang Diskusi & Kerja',
                'category' => 'Fasilitas Cozy',
                'url' => 'https://images.unsplash.com/photo-1521017432531-fbd92d768814?q=80&w=1200&auto=format&fit=crop',
                'desc' => 'Meja lapang, colokan listrik memadai, dan koneksi internet cepat.'
            ],
            [
                'title' => 'Sajian Kopi Susu Malaka',
                'category' => 'Signature Drink',
                'url' => 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?q=80&w=1200&auto=format&fit=crop',
                'desc' => 'Perpaduan sempurna antara espresso mantap, susu lembut, dan gula aren pilihan.'
            ],
            [
                'title' => 'Tempat Kumpul Sahabat & Keluarga',
                'category' => 'Komunal & Hangat',
                'url' => 'https://images.unsplash.com/photo-1511920170033-f8396924c348?q=80&w=1200&auto=format&fit=crop',
                'desc' => 'Area komunal terbuka untuk temu kangen, rapat tim, atau santai sore hari.'
            ]
        ];

        return view('landing', compact('categories', 'operatingHours', 'gallery'));
    }
}
