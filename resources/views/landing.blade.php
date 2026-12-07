<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Kupi Malaka — Kedai Kopi &amp; Ruang Nyaman di Bengkalis</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <meta name="description" content="Kupi Malaka adalah kedai kopi di Bengkalis, Riau dengan sajian kopi autentik, hidangan hangat, dan ruang nyaman untuk berkumpul serta bekerja.">
    <meta name="author" content="Kupi Malaka">

    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="bg-[#FAF8F5] text-[#1E1B18] antialiased" x-data="{ activeCategory: 'coffee', mobileOpen: false }">

    <!-- ====================================================================== -->
    <!-- HEADER NAVIGASI (Warm Light, 1px Hairline, Capsule CTA)                -->
    <!-- ====================================================================== -->
    <header class="sticky top-0 z-50 bg-[#FAF8F5]/95 backdrop-blur-sm border-b border-[#E6E1D8]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between gap-4">
            <a href="#beranda" class="flex items-center gap-3 shrink-0">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" class="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1">
                <span class="text-[16px] font-semibold tracking-[-0.01em] text-[#1E1B18]">Kupi Malaka</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[14px] font-medium text-[#5C564F]">
                <a href="#tentang" class="hover:text-[#1E1B18] transition-colors">Tentang</a>
                <a href="#menu" class="hover:text-[#1E1B18] transition-colors">Menu</a>
                <a href="#lokasi" class="hover:text-[#1E1B18] transition-colors">Lokasi</a>
                <a href="#galeri" class="hover:text-[#1E1B18] transition-colors">Galeri</a>
                <a href="#kontak" class="hover:text-[#1E1B18] transition-colors">Kontak</a>
            </nav>

            <div class="hidden md:flex items-center gap-3">
                <a href="{{ route('login') }}" class="btn-primary !py-2.5 !px-5 !min-h-[40px] !text-[13px]">
                    Login SIPIKA
                </a>
            </div>

            <button @click="mobileOpen = !mobileOpen" class="md:hidden w-11 h-11 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] flex items-center justify-center text-[#1E1B18]" aria-label="Buka menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                    <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileOpen" x-cloak class="md:hidden bg-[#FAF8F5] border-t border-[#E6E1D8] px-5 py-6 space-y-4">
            <div class="flex flex-col space-y-3 text-[15px] font-medium text-[#1E1B18]">
                <a href="#tentang" @click="mobileOpen = false" class="py-1">Tentang</a>
                <a href="#menu" @click="mobileOpen = false" class="py-1">Menu</a>
                <a href="#lokasi" @click="mobileOpen = false" class="py-1">Lokasi</a>
                <a href="#galeri" @click="mobileOpen = false" class="py-1">Galeri</a>
                <a href="#kontak" @click="mobileOpen = false" class="py-1">Kontak</a>
            </div>
            <div class="pt-4 border-t border-[#E6E1D8] flex flex-col gap-3">
                <a href="{{ route('login') }}" class="btn-primary w-full">Login SIPIKA</a>
            </div>
        </div>
    </header>

    <!-- ====================================================================== -->
    <!-- 1. HERO SECTION (Warm Light, Quiet Status, Clean Photo)                -->
    <!-- ====================================================================== -->
    <section id="beranda" class="section-ornamented relative py-14 md:py-24 border-b border-[#E6E1D8]">
        <!-- Ornamen Tepi Kanan Layar Hero (Desktop Lebar) -->
        <div class="ornament-svg hidden xl:block absolute bottom-8 -right-6 z-0 w-[136px] !opacity-50 -scale-x-100" aria-hidden="true">
            {!! file_get_contents(public_path('assets/svg/ornament-coffee-steam.svg')) !!}
        </div>

        <div class="relative z-10 max-w-[1160px] mx-auto px-5 md:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center">
            <div class="lg:col-span-6 space-y-6" data-stagger>
                <!-- Calm Typographic Status Indicator (PRD Section 4D — No dark pill, no blink) -->
                <div data-hero-reveal class="inline-flex items-center gap-2 text-[13px] font-medium text-[#5C564F]">
                    <span class="w-1.5 h-1.5 rounded-full {{ $operatingHours['is_open'] ? 'bg-[#082894]' : 'bg-[#8A8279]' }}"></span>
                    <span>{{ $operatingHours['status_text'] }} · {{ $operatingHours['today_hours'] }}</span>
                </div>

                <h1 data-hero-reveal class="text-[34px] md:text-[52px] font-semibold text-[#1E1B18] leading-[1.12] tracking-[-0.025em]">
                    Ruang hangat untuk menikmati kopi, berbincang, dan bekerja.
                </h1>

                <p data-hero-reveal class="text-[15px] md:text-[16px] text-[#5C564F] leading-[1.65] max-w-[65ch]">
                    Kupi Malaka menyajikan racikan kopi dari biji pilihan dan hidangan rumahan Nusantara di jantung Bengkalis. Singgah sejenak atau duduk lebih lama dengan nyaman.
                </p>

                <div data-hero-reveal class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="#menu" class="btn-primary">Lihat Menu</a>
                    <a href="#lokasi" class="btn-secondary">Lokasi &amp; Jadwal</a>
                </div>

                <!-- Open Hairline Info Row (Anti "Serba Kotak" — PRD Section 4C) -->
                <div data-hero-reveal class="pt-8 mt-6 border-t border-[#E6E1D8] grid grid-cols-2 sm:grid-cols-3 gap-6">
                    <div>
                        <div class="text-[13px] font-medium text-[#8A8279]">Jam Buka</div>
                        <div class="text-[14px] font-semibold text-[#1E1B18] mt-1 tabular-nums">11.30 – 22.00 WIB</div>
                    </div>
                    <div>
                        <div class="text-[13px] font-medium text-[#8A8279]">Alamat</div>
                        <div class="text-[14px] font-semibold text-[#1E1B18] mt-1">Jl. Ahmad Yani, Bengkalis</div>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <div class="text-[13px] font-medium text-[#8A8279]">Kualitas</div>
                        <div class="text-[14px] font-semibold text-[#1E1B18] mt-1">Biji Kopi &amp; Bahan Pilihan</div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6" data-hero-reveal style="transition-delay: 140ms;">
                <div class="relative">
                    <!-- Ornamen Monoline 1: Sudut Kiri Atas Foto Hero (Ranting Kopi) -->
                    <div class="ornament-svg absolute -top-7 -left-6 z-10 w-[68px] md:w-[104px]" aria-hidden="true">
                        {!! file_get_contents(public_path('assets/svg/ornament-coffee-branch.svg')) !!}
                    </div>

                    <div class="rounded-2xl overflow-hidden border border-[#E6E1D8] bg-[#FFFFFF]">
                        <img src="{{ asset('images/menus/kopi-susu-malaka.jpg') }}" alt="Racikan Kopi Susu Malaka" class="w-full aspect-[4/3] object-cover">
                    </div>

                    <!-- Ornamen Monoline 2: Sudut Kanan Bawah Foto Hero (Biji Kopi) -->
                    <div class="ornament-svg absolute -bottom-7 -right-6 z-10 w-[60px] md:w-[92px]" aria-hidden="true">
                        {!! file_get_contents(public_path('assets/svg/ornament-coffee-beans.svg')) !!}
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- 2. TENTANG KUPI MALAKA (Open Grid Highlights — Zero Boxes)             -->
    <!-- ====================================================================== -->
    <section id="tentang" class="section-ornamented py-14 md:py-24 border-b border-[#E6E1D8]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8 space-y-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <div class="lg:col-span-5" data-reveal>
                    <div class="relative">
                        <div class="rounded-2xl overflow-hidden border border-[#E6E1D8] bg-white">
                            <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?q=80&w=1000&auto=format&fit=crop" alt="Suasana ruang duduk Kupi Malaka" loading="lazy" class="w-full aspect-[4/3] object-cover">
                        </div>
                        <!-- Ornamen Monoline 3: Sudut Kiri Bawah Foto Tentang (Daun & Aroma Kopi) -->
                        <div class="ornament-svg absolute -bottom-7 -left-6 z-10 w-[64px] md:w-[96px]" aria-hidden="true">
                            {!! file_get_contents(public_path('assets/svg/ornament-coffee-steam.svg')) !!}
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-7 space-y-5" data-stagger>
                    <p data-reveal class="text-[13px] font-medium text-[#8A8279]">Tentang Kupi Malaka</p>
                    <h2 data-reveal class="text-[26px] md:text-[36px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">
                        Kehangatan tradisi kedai kopi Melayu dalam ruang yang tenang.
                    </h2>
                    <p data-reveal class="text-[15px] md:text-[16px] text-[#5C564F] leading-[1.65] max-w-[65ch]">
                        Berawal dari kecintaan pada cita rasa kopi Nusantara, Kupi Malaka hadir sebagai ruang ketiga antara rumah dan tempat kerja. Setiap sajian diracik segar dengan bahan terpilih agar setiap kunjungan terasa akrab dan menyenangkan.
                    </p>
                </div>
            </div>

            <!-- 4 Keunggulan: Open 4-Column Grid with 1px Top Hairline (PRD Section 6) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pt-2" data-stagger>
                <div data-reveal class="pt-5 border-t border-[#E6E1D8]">
                    <h3 class="text-[17px] font-semibold text-[#1E1B18]">Kopi &amp; Bahan Pilihan</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1.5 leading-[1.6]">Biji kopi segar dan racikan dapur yang konsisten di setiap sajian.</p>
                </div>
                <div data-reveal class="pt-5 border-t border-[#E6E1D8]">
                    <h3 class="text-[17px] font-semibold text-[#1E1B18]">Ruang Nyaman Ber-AC</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1.5 leading-[1.6]">Pencahayaan lembut dan tata duduk lapang untuk santai maupun diskusi.</p>
                </div>
                <div data-reveal class="pt-5 border-t border-[#E6E1D8]">
                    <h3 class="text-[17px] font-semibold text-[#1E1B18]">Wi-Fi &amp; Stopkontak</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1.5 leading-[1.6]">Koneksi internet stabil dan colokan listrik tersedia di area meja kerja.</p>
                </div>
                <div data-reveal class="pt-5 border-t border-[#E6E1D8]">
                    <h3 class="text-[17px] font-semibold text-[#1E1B18]">Layanan Terintegrasi</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1.5 leading-[1.6]">Pemesanan cepat langsung dari meja yang terhubung ke bar dan dapur.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- 3. KATALOG MENU (Clean White Cards, No Repeated Footer Labels)         -->
    <!-- ====================================================================== -->
    <section id="menu" class="section-ornamented relative py-14 md:py-24 border-b border-[#E6E1D8]">
        <!-- Ornamen Tepi Kanan Layar Menu (Desktop Lebar) -->
        <div class="ornament-svg hidden xl:block absolute top-14 -right-6 z-0 w-[136px] !opacity-50" aria-hidden="true">
            {!! file_get_contents(public_path('assets/svg/ornament-coffee-beans.svg')) !!}
        </div>

        <div class="relative z-10 max-w-[1160px] mx-auto px-5 md:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6" data-reveal>
                <div class="space-y-2">
                    <p class="text-[13px] font-medium text-[#8A8279]">Katalog Menu</p>
                    <h2 class="text-[26px] md:text-[36px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">
                        Pilihan Kopi, Minuman &amp; Hidangan
                    </h2>
                </div>

                <!-- Capsule Category Filter Tabs -->
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                    @foreach(['coffee' => 'Coffee', 'non-coffee' => 'Non-Coffee', 'makanan' => 'Makanan', 'snack' => 'Snack'] as $k => $label)
                        <button
                            @click="activeCategory = '{{ $k }}'"
                            :class="activeCategory === '{{ $k }}' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8] hover:text-[#1E1B18]'"
                            class="px-5 py-2.5 min-h-[44px] rounded-full border text-[14px] font-medium whitespace-nowrap transition-colors">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-10">
                @foreach($categories as $key => $cat)
                    <div x-show="activeCategory === '{{ $key }}'" x-cloak>
                        <p class="text-[15px] text-[#5C564F] mb-8 max-w-[65ch]">{{ $cat['description'] }}</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            @forelse($cat['items'] as $item)
                                <!-- PRD Section 4C: Clean Card — Photo + Title + Description ONLY, No Repeated Footer -->
                                <article class="catalog-card flex flex-col">
                                    <div class="aspect-video w-full overflow-hidden bg-[#F2EFE9]">
                                        <img src="{{ \App\Services\MenuImageService::getImage($item['name'], $key) }}"
                                             alt="{{ $item['name'] }}"
                                             loading="lazy"
                                             class="w-full h-full object-cover">
                                    </div>
                                    <div class="p-5 flex-1">
                                        <h3 class="text-[18px] font-semibold text-[#1E1B18] leading-[1.35]">
                                            {{ $item['name'] }}
                                        </h3>
                                        <p class="text-[14px] text-[#5C564F] mt-2 leading-[1.6] line-clamp-2">
                                            {{ $item['description'] }}
                                        </p>
                                    </div>
                                </article>
                            @empty
                                <p class="col-span-full text-[15px] text-[#8A8279] py-8">Menu pada kategori ini sedang disiapkan.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- 4. LOKASI & JAM KUNJUNGAN (Open Hairline Layout + Map)                 -->
    <!-- ====================================================================== -->
    <section id="lokasi" class="section-ornamented relative py-14 md:py-24 border-b border-[#E6E1D8]">
        <!-- Ornamen Tepi Kiri Layar Lokasi (Desktop Lebar) -->
        <div class="ornament-svg hidden xl:block absolute bottom-12 -left-6 z-0 w-[136px] !opacity-50" aria-hidden="true">
            {!! file_get_contents(public_path('assets/svg/ornament-coffee-branch.svg')) !!}
        </div>

        <div class="relative z-10 max-w-[1160px] mx-auto px-5 md:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            <div class="lg:col-span-5 space-y-8" data-reveal>
                <div class="space-y-3">
                    <p class="text-[13px] font-medium text-[#8A8279]">Kunjungan</p>
                    <h2 class="text-[26px] md:text-[36px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">
                        Lokasi &amp; Jam Buka
                    </h2>
                    <p class="text-[15px] text-[#5C564F] leading-[1.65]">
                        Jl. Ahmad Yani, Bengkalis Kota, Kec. Bengkalis, Kabupaten Bengkalis, Riau 28752. Dekat Kantor Pemadam Kebakaran (Bomba) dan pusat kota.
                    </p>
                </div>

                <!-- Hairline Schedule List -->
                <div class="border-t border-[#E6E1D8] divide-y divide-[#E6E1D8]">
                    @foreach($operatingHours['schedule'] as $sched)
                        <div class="py-3 flex items-center justify-between text-[14px]">
                            <span class="text-[#5C564F]">{{ $sched['day'] }}</span>
                            <span class="font-medium text-[#1E1B18] tabular-nums">{{ $sched['hours'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="https://maps.app.goo.gl/yrxcYpmrqtAbT4YR7" target="_blank" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        Buka Google Maps
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7" data-reveal style="transition-delay: 140ms;">
                <div class="rounded-2xl overflow-hidden border border-[#E6E1D8] bg-white h-[400px] md:h-[460px]">
                    <iframe
                        title="Peta Lokasi Kupi Malaka Bengkalis"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1994.25!2d102.1096007!3d1.4691445!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31d15f0032066ffb%3A0xff1e4ebaabc9f8af!2sKUPI%20MALAKA!5e0!3m2!1sid!2sid!4v1711000000000!5m2!1sid!2sid"
                        class="w-full h-full border-0"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- 5. GALERI SUASANA (Clean Photo Grid)                                   -->
    <!-- ====================================================================== -->
    <section id="galeri" class="py-14 md:py-24 border-b border-[#E6E1D8]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8">
            <div class="space-y-2 mb-10">
                <p class="text-[13px] font-medium text-[#8A8279]">Galeri</p>
                <h2 class="text-[26px] md:text-[36px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">
                    Potret Suasana &amp; Sajian
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" data-stagger>
                @foreach($gallery as $g)
                    <div data-reveal class="rounded-2xl overflow-hidden border border-[#E6E1D8] bg-[#F2EFE9] aspect-[4/3]">
                        <img src="{{ $g['url'] }}" alt="{{ $g['title'] }}" loading="lazy" class="w-full h-full object-cover">
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- 6. KONTAK & RESERVASI (Zero Boxes, Zero Emojis, Design-System Buttons) -->
    <!-- ====================================================================== -->
    <section id="kontak" class="py-14 md:py-24 border-b border-[#E6E1D8]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8 space-y-12">
            <div class="max-w-[65ch] space-y-4" data-reveal>
                <p class="text-[13px] font-medium text-[#8A8279]">Hubungi Kami</p>
                <h2 class="text-[26px] md:text-[36px] font-semibold text-[#1E1B18] leading-[1.2] tracking-[-0.02em]">
                    Reservasi meja, pertanyaan, atau rencana kerja sama.
                </h2>
                <p class="text-[15px] md:text-[16px] text-[#5C564F] leading-[1.65]">
                    Tim Kupi Malaka siap membantu Anda setiap hari pada jam operasional kedai melalui WhatsApp maupun Instagram.
                </p>

                <!-- PRD Section 4A #5: Primary Solid Capsule for WhatsApp, Secondary Neutral Capsule for Instagram -->
                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="https://wa.me/6285113506690?text=Halo%20Kupi%20Malaka" target="_blank" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                        Hubungi WhatsApp
                    </a>
                    <a href="https://instagram.com/kupimalaka" target="_blank" class="btn-secondary">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="0.75" fill="currentColor"/></svg>
                        Instagram @kupimalaka
                    </a>
                </div>
            </div>

            <!-- Open Hairline Contact Topics (PRD Section 4C — No Enclosed Boxes, No Emojis) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8" data-stagger>
                <a data-reveal href="https://wa.me/6285113506690?text=Halo%20Kupi%20Malaka,%20saya%20ingin%20bertanya%20informasi%20umum" target="_blank" class="pt-5 border-t border-[#E6E1D8] group block">
                    <h3 class="text-[16px] font-semibold text-[#1E1B18] group-hover:text-[#082894] transition-colors">Informasi Umum</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1">Tanyakan ketersediaan menu dan fasilitas ruang duduk.</p>
                </a>
                <a data-reveal href="https://wa.me/6285113506690?text=Halo%20Kupi%20Malaka,%20saya%20ingin%20reservasi%20meja/acara" target="_blank" class="pt-5 border-t border-[#E6E1D8] group block">
                    <h3 class="text-[16px] font-semibold text-[#1E1B18] group-hover:text-[#082894] transition-colors">Reservasi Meja</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1">Pesan tempat lebih awal untuk pertemuan atau acara kecil.</p>
                </a>
                <a data-reveal href="https://wa.me/6285113506690?text=Halo%20Kupi%20Malaka,%20saya%20ingin%20mengajukan%20kerja%20sama" target="_blank" class="pt-5 border-t border-[#E6E1D8] group block">
                    <h3 class="text-[16px] font-semibold text-[#1E1B18] group-hover:text-[#082894] transition-colors">Kemitraan</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1">Diskusikan peluang kolaborasi komunitas maupun acara.</p>
                </a>
                <a data-reveal href="https://wa.me/6285113506690?text=Halo%20Kupi%20Malaka,%20saya%20ingin%20memberikan%20saran/masukan" target="_blank" class="pt-5 border-t border-[#E6E1D8] group block">
                    <h3 class="text-[16px] font-semibold text-[#1E1B18] group-hover:text-[#082894] transition-colors">Saran &amp; Masukan</h3>
                    <p class="text-[14px] text-[#5C564F] mt-1">Bantu kami terus menjaga kualitas rasa dan pelayanan.</p>
                </a>
            </div>
        </div>
    </section>

    <!-- ====================================================================== -->
    <!-- FOOTER (Warm Light Consistent — PRD Section 2 #3)                      -->
    <!-- ====================================================================== -->
    <footer class="bg-[#F2EFE9] py-14 text-[14px] text-[#5C564F]">
        <div class="max-w-[1160px] mx-auto px-5 md:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-[#E6E1D8]">
                <div class="space-y-3">
                    <h4 class="text-[15px] font-semibold text-[#1E1B18]">Kupi Malaka</h4>
                    <p class="text-[14px] leading-[1.6]">Kedai kopi dan sajian Nusantara di Bengkalis, Riau. Buka setiap hari pukul 11.30 – 22.00 WIB.</p>
                </div>
                <div class="space-y-3">
                    <h4 class="text-[15px] font-semibold text-[#1E1B18]">Navigasi</h4>
                    <ul class="space-y-2">
                        <li><a href="#tentang" class="hover:text-[#1E1B18] transition-colors">Tentang Kami</a></li>
                        <li><a href="#menu" class="hover:text-[#1E1B18] transition-colors">Katalog Menu</a></li>
                        <li><a href="#lokasi" class="hover:text-[#1E1B18] transition-colors">Lokasi &amp; Jadwal</a></li>
                        <li><a href="#galeri" class="hover:text-[#1E1B18] transition-colors">Galeri</a></li>
                    </ul>
                </div>
                <div class="space-y-3">
                    <h4 class="text-[15px] font-semibold text-[#1E1B18]">Kontak</h4>
                    <a href="https://wa.me/6285113506690" target="_blank" class="block font-medium text-[#1E1B18] hover:text-[#082894] tabular-nums">+62 851-1350-6690</a>
                    <p class="text-[13px] text-[#8A8279]">Jl. Ahmad Yani, Bengkalis Kota, Riau.</p>
                </div>
                <div class="space-y-3">
                    <h4 class="text-[15px] font-semibold text-[#1E1B18]">Media Sosial</h4>
                    <a href="https://instagram.com/kupimalaka" target="_blank" class="block font-medium text-[#1E1B18] hover:text-[#082894]">@kupimalaka</a>
                    <p class="text-[13px] text-[#8A8279]">Kabar menu terbaru dan kegiatan kedai.</p>
                </div>
            </div>
            <div class="pt-8 text-[13px] text-[#8A8279] flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} Kupi Malaka. Seluruh hak cipta dilindungi.</span>
                <span>Terintegrasi dengan SIPIKA</span>
            </div>
        </div>
    </footer>

</body>
</html>
