<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pesan Mandiri — Kupi Malaka</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}?v=2">
    <link rel="stylesheet" href="{{ asset('css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('css/malaka-v3.css') }}">
    <script src="{{ asset('js/tailwindcss.js') }}"></script>
    <script src="{{ asset('js/react.production.min.js') }}"></script>
    <script src="{{ asset('js/react-dom.production.min.js') }}"></script>
    <script src="{{ asset('js/babel.min.js') }}"></script>
    <script defer src="{{ asset('js/malaka-motion.js') }}"></script>
</head>
<body class="bg-[#FAF8F5] text-[#1E1B18] antialiased">
<div id="root"></div>

<script type="text/babel">
const { useState, useMemo, useEffect, useRef } = React;
const rp = n => "Rp " + new Intl.NumberFormat("id-ID").format(Number(n) || 0);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const DB_CATS = {!! json_encode($categoriesJson) !!};
const DB_AO = {!! json_encode($addonsJson) !!};
const DB_M = {!! json_encode($menusJson) !!};
const INIT_TABLE = {!! json_encode($tableNumber ?? '-') !!};

const CATS = (DB_CATS && DB_CATS.length > 0) ? DB_CATS : [];
const CAT_MAP = Object.fromEntries(CATS.map(c => [c.id, c]));
const AO = (DB_AO && Object.keys(DB_AO).length > 0) ? DB_AO : {};
const MENUS = (DB_M && DB_M.length > 0) ? DB_M : [];

const makeQrSvg = (seedStr) => {
    let s = 0;
    for (let i = 0; i < seedStr.length; i++) s = (s * 31 + seedStr.charCodeAt(i)) % 233280;
    const n = 25, P = [[0,0],[n-7,0],[0,n-7]]; let r = "";
    const rnd = () => (s = (s * 9301 + 49297) % 233280) / 233280;
    for (let y = 0; y < n; y++) {
        for (let x = 0; x < n; x++) {
            let d = false, near = false;
            for (const [a, b] of P) {
                const dx = x - a, dy = y - b;
                if (dx >= -1 && dx <= 7 && dy >= -1 && dy <= 7) {
                    near = true;
                    d = dx >= 0 && dx < 7 && dy >= 0 && dy < 7 && (dx % 6 === 0 || dy % 6 === 0 || (dx > 1 && dx < 5 && dy > 1 && dy < 5));
                }
            }
            if (!near) d = rnd() > 0.5;
            if (d) r += `<rect x='${x}' y='${y}' width='1' height='1'/>`;
        }
    }
    return "data:image/svg+xml;utf8," + encodeURIComponent(`<svg xmlns='http://www.w3.org/2000/svg' viewBox='-1 -1 27 27' shape-rendering='crispEdges'><rect x='-1' y='-1' width='27' height='27' fill='#fff'/><g fill='#1E1B18'>${r}</g></svg>`);
};

const ArrowLeftIcon = () => (
    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="1.5" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
    </svg>
);

const CloseIcon = () => (
    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="1.5" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12"/>
    </svg>
);

const BagIcon = () => (
    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="1.5" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/>
    </svg>
);

function App() {
    const [screen, setScreen] = useState(() => {
        const p = new URLSearchParams(window.location.search).get('preview');
        return p ? 'menu' : 'welcome';
    });
    const [orderType, setOrderType] = useState('Dine In');
    const [tableNumber, setTableNumber] = useState(INIT_TABLE && INIT_TABLE !== '-' ? INIT_TABLE : '01');
    const [activeCat, setActiveCat] = useState(CATS[0]?.id || 'all');
    const [search, setSearch] = useState('');
    const [selectedItem, setSelectedItem] = useState(null);
    const [cartOpen, setCartOpen] = useState(false);
    const [cart, setCart] = useState([]);

    const [detailQty, setDetailQty] = useState(1);
    const [detailAddons, setDetailAddons] = useState({});

    const [customerName, setCustomerName] = useState('');
    const [paymentMethod, setPaymentMethod] = useState('QRIS');
    const [submitting, setSubmitting] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');
    const [activeOrder, setActiveOrder] = useState(null);
    const [qrisUrl, setQrisUrl] = useState(null);
    const [qrLoading, setQrLoading] = useState(false);
    const [qrError, setQrError] = useState('');
    const cartBtnRef = useRef(null);
    const [cartBump, setCartBump] = useState(false);

    const triggerFlyToCart = (qty) => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        // Selalu mulai dari tengah viewport (statis) menuju tombol Keranjang di kanan atas
        // agar jarak tempuh dan kecepatan selalu seragam meski halaman sedang di-scroll jauh
        requestAnimationFrame(() => {
            const target = cartBtnRef.current;
            if (!target) return;

            const targetRect = target.getBoundingClientRect();
            const startX = window.innerWidth / 2 - 20;
            const startY = window.innerHeight / 2 - 20;
            const endX = targetRect.left + targetRect.width / 2 - 20;
            const endY = targetRect.top + targetRect.height / 2 - 20;
            const dx = endX - startX;
            const dy = endY - startY;

            const flyer = document.createElement('div');
            flyer.setAttribute('aria-hidden', 'true');
            flyer.textContent = `+${qty || 1}`;
            flyer.style.cssText = `
                position: fixed;
                left: ${startX}px;
                top: ${startY}px;
                width: 40px;
                height: 40px;
                border-radius: 9999px;
                background: #082894;
                color: #FFFFFF;
                border: 2px solid #FFFFFF;
                font-size: 14px;
                font-weight: 700;
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 9999;
                pointer-events: none;
                box-shadow: 0 4px 12px rgba(8, 40, 148, 0.28);
            `;
            document.body.appendChild(flyer);

            const anim = flyer.animate(
                [
                    { transform: 'translate3d(0px, 0px, 0) scale(1.15)', opacity: 1, offset: 0 },
                    { transform: `translate3d(${dx * 0.45}px, ${dy * 0.5 - 36}px, 0) scale(1)`, opacity: 1, offset: 0.45 },
                    { transform: `translate3d(${dx * 0.92}px, ${dy * 0.92}px, 0) scale(0.75)`, opacity: 1, offset: 0.88 },
                    { transform: `translate3d(${dx}px, ${dy}px, 0) scale(0.45)`, opacity: 0, offset: 1 }
                ],
                {
                    duration: 950,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                    fill: 'forwards'
                }
            );

            anim.onfinish = () => {
                flyer.remove();
                setCartBump(true);
                setTimeout(() => setCartBump(false), 220);
            };
        });
    };

    const filteredMenus = useMemo(() => {
        return MENUS.filter(m => {
            const matchSearch = !search.trim() || m.n.toLowerCase().includes(search.toLowerCase());
            const matchCat = search.trim() ? true : (activeCat === 'all' || m.cat === activeCat);
            return matchSearch && matchCat;
        });
    }, [activeCat, search]);

    const cartCount = useMemo(() => cart.reduce((s, c) => s + c.qty, 0), [cart]);
    const cartTotal = useMemo(() => cart.reduce((s, c) => s + c.subtotal, 0), [cart]);

    useEffect(() => {
        if (screen !== 'payment' || !activeOrder?.id) return;
        const t = setInterval(async () => {
            try {
                const res = await fetch(`/customer/orders/${activeOrder.id}/status`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.paid || data.status === 'Sudah Dibayar' || data.status === 'Selesai') {
                    setActiveOrder(prev => ({ ...prev, status: data.status || 'Sudah Dibayar' }));
                    setScreen('receipt');
                }
            } catch (_) {}
        }, 3500);
        return () => clearInterval(t);
    }, [screen, activeOrder?.id]);

    const openDetail = (item) => {
        setSelectedItem(item);
        setDetailQty(1);
        setDetailAddons({});
    };

    const detailAddonList = useMemo(() => {
        if (!selectedItem) return [];
        const type = CAT_MAP[selectedItem.cat]?.a || 'nasi';
        const raw = AO[type] || [];
        return raw.filter(a => !(selectedItem.x || []).includes(a.n));
    }, [selectedItem]);

    const detailUnitPrice = useMemo(() => {
        if (!selectedItem) return 0;
        const extra = detailAddonList.reduce((s, a) => s + (detailAddons[a.n] ? a.p * detailAddons[a.n] : 0), 0);
        return selectedItem.p + extra;
    }, [selectedItem, detailAddonList, detailAddons]);

    const addToCart = () => {
        if (!selectedItem) return;
        const addedQty = detailQty;
        const picked = detailAddonList.filter(a => detailAddons[a.n] > 0).map(a => ({ name: a.n, price: a.p, qty: detailAddons[a.n] }));
        const key = selectedItem.id + '|' + picked.map(p => `${p.name}:${p.qty}`).join(',');
        setCart(prev => {
            const idx = prev.findIndex(i => i.key === key);
            if (idx >= 0) {
                const copy = [...prev];
                copy[idx].qty += detailQty;
                copy[idx].subtotal = copy[idx].unit * copy[idx].qty;
                return copy;
            }
            return [...prev, {
                key,
                id: selectedItem.id,
                name: selectedItem.n,
                img: selectedItem.img,
                price: selectedItem.p,
                unit: detailUnitPrice,
                qty: detailQty,
                subtotal: detailUnitPrice * detailQty,
                addons: picked
            }];
        });
        setSelectedItem(null);
        triggerFlyToCart(addedQty);
    };

    const updateCartQty = (idx, delta) => {
        setCart(prev => prev.map((it, i) => {
            if (i !== idx) return it;
            const nq = it.qty + delta;
            return nq <= 0 ? null : { ...it, qty: nq, subtotal: it.unit * nq };
        }).filter(Boolean));
    };

    const submitOrder = async (e) => {
        e.preventDefault();
        if (!customerName.trim()) { setErrorMsg('Mohon masukkan nama Anda terlebih dahulu.'); return; }
        if (cart.length === 0) { setErrorMsg('Keranjang masih kosong.'); return; }
        setSubmitting(true); setErrorMsg('');
        try {
            const res = await fetch('/customer/orders', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    customer_name: customerName.trim(),
                    order_type: orderType,
                    table_number: orderType === 'Dine In' ? tableNumber : '-',
                    payment_method: paymentMethod,
                    total_amount: cartTotal,
                    items: cart.map(c => ({
                        name: c.name, price: c.price, unit: c.unit, qty: c.qty, subtotal: c.subtotal, addons: c.addons
                    }))
                })
            });
            const data = await res.json();
            if (!res.ok || !data.success) { setErrorMsg(data.message || 'Gagal membuat pesanan.'); return; }
            const ord = {
                id: data.order_id,
                order_number: data.order_number,
                customer_name: customerName.trim(),
                order_type: orderType,
                table_number: orderType === 'Dine In' ? tableNumber : '-',
                payment_method: paymentMethod,
                total_amount: cartTotal,
                items: [...cart],
                status: 'Menunggu Pembayaran'
            };
            setActiveOrder(ord);
            setQrisUrl(data.qr_code_url || null);
            setQrError(data.qr_error || '');
            setCartOpen(false);
            setScreen('payment');

            if (paymentMethod === 'QRIS' && !data.qr_code_url) {
                setQrLoading(true);
                try {
                    const qRes = await fetch(`/payment/qris/${data.order_id}`, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                    });
                    const qData = await qRes.json();
                    if (qData.qr_code_url) {
                        setQrisUrl(qData.qr_code_url);
                        setQrError('');
                    } else if (qData.error) {
                        setQrError(qData.error);
                    }
                } catch (_) {
                    setQrError('Gagal menghubungi server QRIS Midtrans.');
                } finally {
                    setQrLoading(false);
                }
            }
        } catch (_) {
            setErrorMsg('Koneksi terganggu. Silakan coba lagi.');
        } finally {
            setSubmitting(false);
        }
    };

    const simulatePaid = async () => {
        if (!activeOrder?.id) return;
        setSubmitting(true);
        try {
            const res = await fetch(`/customer/orders/${activeOrder.id}/simulate-payment`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                setActiveOrder(prev => ({ ...prev, status: 'Sudah Dibayar' }));
                setScreen('receipt');
            }
        } finally {
            setSubmitting(false);
        }
    };

    const switchToCash = async () => {
        if (!activeOrder?.id) return;
        setSubmitting(true);
        try {
            const res = await fetch(`/customer/orders/${activeOrder.id}/switch-to-cash`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
            });
            if (res.ok) setActiveOrder(prev => ({ ...prev, payment_method: 'Cash' }));
        } finally {
            setSubmitting(false);
        }
    };

    /* SCREEN 1: MOBILE-FIRST MINIMAL WELCOME (Dine In & Take Away ONLY) */
    if (screen === 'welcome') {
        return (
            <div className="min-h-screen bg-[#FAF8F5] flex flex-col">
                <header className="border-b border-[#E6E1D8]">
                    <div className="max-w-[1160px] mx-auto px-5 md:px-8 h-[68px] flex items-center justify-center sm:justify-start">
                        <div className="flex items-center gap-3">
                            <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" className="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1"/>
                            <span className="text-[16px] font-semibold text-[#1E1B18]">Kupi Malaka</span>
                        </div>
                    </div>
                </header>

                <main className="flex-1 flex items-center justify-center px-5 pb-24 pt-6">
                    <div className="max-w-[360px] w-full space-y-6 text-center">
                        <div className="space-y-1.5">
                            <h1 className="text-[26px] font-semibold text-[#1E1B18] tracking-[-0.02em]">
                                Pesan Menu
                            </h1>
                            <p className="text-[14px] text-[#5C564F]">
                                {INIT_TABLE && INIT_TABLE !== '-' ? `Meja ${INIT_TABLE} · Pilih tipe pesanan Anda` : 'Pilih tipe pesanan Anda'}
                            </p>
                        </div>

                        <div className="flex flex-col gap-3.5 pt-2">
                            <button
                                onClick={() => { setOrderType('Dine In'); setScreen('menu'); }}
                                className="btn-primary w-full !min-h-[56px] !text-[16px] !font-semibold">
                                Dine In
                            </button>
                            <button
                                onClick={() => { setOrderType('Take Away'); setScreen('menu'); }}
                                className="btn-secondary w-full !min-h-[56px] !text-[16px] !font-semibold !bg-white">
                                Take Away
                            </button>
                        </div>
                    </div>
                </main>
            </div>
        );
    }

    /* SCREEN 3: PAYMENT */
    if (screen === 'payment' && activeOrder) {
        return (
            <div className="min-h-screen bg-[#FAF8F5] flex flex-col">
                <header className="border-b border-[#E6E1D8] bg-[#FAF8F5]">
                    <div className="max-w-[1160px] mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" className="w-9 h-9 rounded-full object-contain bg-white border border-[#E6E1D8] p-1"/>
                            <span className="text-[16px] font-semibold text-[#1E1B18]">Kupi Malaka</span>
                        </div>
                        <span className="text-[14px] font-semibold text-[#082894] tabular-nums">{activeOrder.order_number}</span>
                    </div>
                </header>

                <main className="flex-1 max-w-[520px] w-full mx-auto px-5 py-10">
                    <div className="bg-white border border-[#E6E1D8] rounded-2xl p-6 sm:p-8 space-y-6">
                        <div className="pb-5 border-b border-[#E6E1D8] flex items-start justify-between gap-4">
                            <div>
                                <p className="text-[13px] font-medium text-[#8A8279]">Menunggu Pembayaran</p>
                                <h1 className="text-[24px] font-semibold text-[#1E1B18] mt-1">
                                    {activeOrder.payment_method === 'QRIS' ? 'Pindai QRIS' : 'Bayar di Kasir'}
                                </h1>
                            </div>
                            <div className="text-right">
                                <div className="text-[13px] text-[#8A8279]">Total</div>
                                <div className="text-[20px] font-semibold text-[#1E1B18] tabular-nums">{rp(activeOrder.total_amount)}</div>
                            </div>
                        </div>

                        {activeOrder.payment_method === 'QRIS' ? (
                            <div className="text-center space-y-5">
                                {qrError && (
                                    <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-[13px] text-left">
                                        {qrError}
                                    </div>
                                )}

                                <div className="inline-block p-4 rounded-2xl border border-[#E6E1D8] bg-[#FAF8F5]">
                                    {qrLoading ? (
                                        <div className="w-56 h-56 flex items-center justify-center text-[13px] text-[#5C564F]">
                                            Memuat QRIS Midtrans...
                                        </div>
                                    ) : (
                                        <img
                                            src={qrisUrl || makeQrSvg(activeOrder.order_number)}
                                            alt="Kode QRIS Midtrans Kupi Malaka"
                                            className="w-56 h-56 mx-auto bg-white rounded-xl object-contain"
                                        />
                                    )}
                                    <div className="mt-2.5 text-[12px] font-medium text-[#5C564F]">
                                        {qrisUrl ? 'QRIS Midtrans Aktif · Kupi Malaka' : 'QRIS Mode Cadangan'}
                                    </div>
                                </div>

                                <p className="text-[14px] text-[#5C564F]">
                                    Simpan gambar QRIS atau pindai langsung menggunakan DANA, GoPay, OVO, ShopeePay, atau m-Banking. Status terverifikasi otomatis.
                                </p>

                                <div className="flex flex-col gap-3">
                                    {qrisUrl && (
                                        <a href={`/payment/qris/${activeOrder.id}/download`} className="btn-primary w-full">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="1.5" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                                            </svg>
                                            Simpan QRIS (PNG)
                                        </a>
                                    )}
                                    <button onClick={simulatePaid} disabled={submitting} className={qrisUrl ? 'btn-secondary w-full !bg-white' : 'btn-primary w-full'}>
                                        {submitting ? 'Memverifikasi...' : 'Konfirmasi Pembayaran (Simulasi)'}
                                    </button>
                                    <button onClick={switchToCash} disabled={submitting} className="btn-secondary w-full">
                                        Ganti ke Tunai di Kasir
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <div className="text-center space-y-5">
                                <div className="py-8 px-6 rounded-2xl bg-[#F2EFE9] border border-[#E6E1D8]">
                                    <div className="text-[13px] font-medium text-[#5C564F]">Nomor Pesanan Anda</div>
                                    <div className="text-[32px] font-semibold text-[#082894] mt-1 tabular-nums">{activeOrder.order_number}</div>
                                    <div className="text-[14px] text-[#5C564F] mt-2">
                                        {activeOrder.customer_name} · {activeOrder.order_type}{activeOrder.order_type === 'Dine In' ? ` · Meja ${activeOrder.table_number}` : ''}
                                    </div>
                                </div>
                                <p className="text-[14px] text-[#5C564F]">
                                    Tunjukkan nomor pesanan di atas kepada kasir untuk menyelesaikan pembayaran tunai.
                                </p>
                                <button onClick={simulatePaid} disabled={submitting} className="btn-primary w-full">
                                    Simulasi Lunas di Kasir
                                </button>
                            </div>
                        )}
                    </div>
                </main>
            </div>
        );
    }

    /* SCREEN 4: DIGITAL RECEIPT */
    if (screen === 'receipt' && activeOrder) {
        return (
            <div className="min-h-screen bg-[#FAF8F5] flex items-center justify-center px-5 py-12">
                <div className="max-w-[460px] w-full bg-white border border-[#E6E1D8] rounded-2xl p-6 sm:p-8 space-y-6">
                    <div className="pb-5 border-b border-[#E6E1D8] space-y-2">
                        <div className="flex items-center gap-2.5">
                            <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" className="w-8 h-8 rounded-full object-contain bg-white border border-[#E6E1D8] p-0.5"/>
                            <span className="text-[14px] font-semibold text-[#1E1B18]">Kupi Malaka</span>
                        </div>
                        <p className="text-[13px] font-medium text-[#082894] pt-1">Pembayaran Berhasil</p>
                        <h1 className="text-[26px] font-semibold text-[#1E1B18]">Terima Kasih, {activeOrder.customer_name}</h1>
                        <p className="text-[14px] text-[#5C564F] tabular-nums">{activeOrder.order_number} · {activeOrder.order_type}{activeOrder.order_type === 'Dine In' ? ` · Meja ${activeOrder.table_number}` : ''}</p>
                    </div>

                    <div className="divide-y divide-[#E6E1D8] text-[14px]">
                        {activeOrder.items.map((it, i) => (
                            <div key={i} className="py-3 flex justify-between gap-4">
                                <div>
                                    <span className="font-medium text-[#1E1B18]">{it.qty}× {it.name}</span>
                                    {it.addons?.length > 0 && (
                                        <div className="text-[13px] text-[#8A8279]">+ {it.addons.map(a => a.name).join(', ')}</div>
                                    )}
                                </div>
                                <span className="font-medium text-[#1E1B18] tabular-nums shrink-0">{rp(it.subtotal)}</span>
                            </div>
                        ))}
                    </div>

                    <div className="pt-4 border-t border-[#E6E1D8] flex items-baseline justify-between">
                        <span className="text-[14px] text-[#5C564F]">Total Dibayar</span>
                        <span className="text-[22px] font-semibold text-[#1E1B18] tabular-nums">{rp(activeOrder.total_amount)}</span>
                    </div>

                    <p className="text-[14px] text-[#5C564F]">Pesanan Anda sedang diproses di dapur dan bar kami.</p>

                    <button onClick={() => { setCart([]); setActiveOrder(null); setQrisUrl(null); setScreen('menu'); }} className="btn-primary w-full">
                        Buat Pesanan Baru
                    </button>
                </div>
            </div>
        );
    }

    /* SCREEN 2: MENU CATALOG */
    return (
        <div className="min-h-screen flex flex-col bg-[#FAF8F5]">
            <header className="sticky top-0 z-30 bg-[#FAF8F5]/95 backdrop-blur-sm border-b border-[#E6E1D8]">
                <div className="max-w-[1160px] mx-auto px-5 md:px-8 h-[72px] flex items-center justify-between gap-4">
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="flex items-center gap-2.5 shrink-0">
                            <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" className="w-8 h-8 rounded-full object-contain bg-white border border-[#E6E1D8] p-0.5"/>
                            <span className="hidden sm:inline text-[15px] font-semibold text-[#1E1B18]">Kupi Malaka</span>
                        </div>
                        <button onClick={() => setScreen('welcome')} className="btn-back !min-h-[34px] !py-1.5 !px-3.5 !text-[12px] truncate">
                            {orderType}{orderType === 'Dine In' ? ` · Meja ${tableNumber}` : ''}
                        </button>
                    </div>

                    <div className="flex items-center gap-3">
                        <input
                            type="text"
                            value={search}
                            onChange={e => setSearch(e.target.value)}
                            placeholder="Cari menu..."
                            className="hidden md:block w-56 min-h-[40px] px-4 rounded-full bg-white border border-[#E6E1D8] text-[14px] focus:outline-none focus:border-[#082894]"
                        />
                        <button
                            ref={cartBtnRef}
                            onClick={() => setCartOpen(true)}
                            style={cartBump ? { transform: 'scale(1.06)', transition: 'transform 180ms cubic-bezier(0.22, 1, 0.36, 1)' } : undefined}
                            className="btn-primary !min-h-[40px] !py-2 !px-5">
                            <BagIcon/>
                            <span>Keranjang</span>
                            {cartCount > 0 && <span className="ml-1 px-2 py-0.5 rounded-full bg-white text-[#082894] text-[12px] font-semibold tabular-nums">{cartCount}</span>}
                        </button>
                    </div>
                </div>

                {/* Capsule Category Bar */}
                <div className="border-t border-[#E6E1D8] bg-[#FAF8F5]">
                    <div className="max-w-[1160px] mx-auto px-5 md:px-8 py-3 flex items-center gap-2 overflow-x-auto no-scrollbar">
                        <button onClick={() => { setSearch(''); setActiveCat('all'); }}
                                className={`px-4 py-2 rounded-full text-[13px] font-medium border whitespace-nowrap transition-colors ${activeCat === 'all' && !search ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'}`}>
                            Semua Menu
                        </button>
                        {CATS.map(c => (
                            <button key={c.id} onClick={() => { setSearch(''); setActiveCat(c.id); }}
                                    className={`px-4 py-2 rounded-full text-[13px] font-medium border whitespace-nowrap transition-colors ${activeCat === c.id && !search ? 'bg-[#082894] text-white border-[#082894]' : 'bg-[#F2EFE9] text-[#5C564F] border-[#E6E1D8]'}`}>
                                {c.name}
                            </button>
                        ))}
                    </div>
                </div>
            </header>

            <main className="flex-1 max-w-[1160px] w-full mx-auto px-5 md:px-8 py-10 pb-28">
                <div className="md:hidden mb-6">
                    <input type="text" value={search} onChange={e => setSearch(e.target.value)} placeholder="Cari menu..." className="input-warm !rounded-full"/>
                </div>

                <div className="flex items-baseline justify-between mb-8">
                    <h1 className="text-[26px] md:text-[32px] font-semibold text-[#1E1B18] tracking-[-0.02em]">
                        {search.trim() ? `Hasil: "${search}"` : (activeCat === 'all' ? 'Seluruh Menu' : CAT_MAP[activeCat]?.name)}
                    </h1>
                    <span className="text-[13px] text-[#8A8279] tabular-nums">{filteredMenus.length} menu</span>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    {filteredMenus.map(item => (
                        <article key={item.id} onClick={() => openDetail(item)} className="catalog-card cursor-pointer flex flex-col">
                            <div className="aspect-video w-full overflow-hidden bg-[#F2EFE9]">
                                <img src={item.img} alt={item.n} loading="lazy" className="w-full h-full object-cover"/>
                            </div>
                            <div className="p-5 flex-1 flex flex-col justify-between gap-4">
                                <div>
                                    <h3 className="text-[18px] font-semibold text-[#1E1B18] leading-[1.35]">{item.n}</h3>
                                    <p className="text-[14px] text-[#5C564F] mt-1.5 line-clamp-2 leading-[1.6]">{item.d}</p>
                                </div>
                                <div className="flex items-center justify-between pt-3 border-t border-[#E6E1D8]">
                                    <span className="text-[16px] font-semibold text-[#1E1B18] tabular-nums">{rp(item.p)}</span>
                                    <span className="text-[13px] font-medium text-[#082894]">Tambah</span>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            </main>

            {/* Sticky Bottom Cart Summary Bar */}
            {cartCount > 0 && !cartOpen && !selectedItem && (
                <div className="fixed bottom-0 inset-x-0 z-30 bg-[#FFFFFF] border-t border-[#E6E1D8]">
                    <div className="max-w-[1160px] mx-auto px-5 md:px-8 py-3.5 flex items-center justify-between gap-4">
                        <div>
                            <div className="text-[13px] text-[#5C564F]">{cartCount} item dipilih</div>
                            <div className="text-[18px] font-semibold text-[#1E1B18] tabular-nums">{rp(cartTotal)}</div>
                        </div>
                        <button onClick={() => setCartOpen(true)} className="btn-primary">Lanjut Pembayaran</button>
                    </div>
                </div>
            )}

            {/* DETAIL & ADD-ONS DRAWER */}
            {selectedItem && (
                <div className="fixed inset-0 z-50 flex justify-end bg-[#1E1B18]/40 backdrop-blur-xs">
                    <div className="w-full max-w-md bg-[#FAF8F5] h-full flex flex-col border-l border-[#E6E1D8]">
                        <div className="px-6 h-16 bg-white border-b border-[#E6E1D8] flex items-center justify-between shrink-0">
                            <span className="text-[15px] font-semibold text-[#1E1B18]">Detail Menu</span>
                            <button onClick={() => setSelectedItem(null)} className="w-9 h-9 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] flex items-center justify-center"><CloseIcon/></button>
                        </div>

                        <div className="flex-1 overflow-y-auto p-6 space-y-6">
                            <div className="rounded-2xl overflow-hidden border border-[#E6E1D8] bg-white aspect-video">
                                <img src={selectedItem.img} alt={selectedItem.n} className="w-full h-full object-cover"/>
                            </div>
                            <div>
                                <h2 className="text-[22px] font-semibold text-[#1E1B18]">{selectedItem.n}</h2>
                                <div className="text-[16px] font-semibold text-[#082894] mt-1 tabular-nums">{rp(selectedItem.p)}</div>
                                <p className="text-[14px] text-[#5C564F] mt-2 leading-[1.6]">{selectedItem.d}</p>
                            </div>

                            {detailAddonList.length > 0 && (
                                <div className="pt-4 border-t border-[#E6E1D8]">
                                    <div className="text-[13px] font-medium text-[#5C564F] mb-3">Tambahan (Opsional)</div>
                                    <div className="divide-y divide-[#E6E1D8] border-y border-[#E6E1D8]">
                                        {detailAddonList.map(a => {
                                            const qty = detailAddons[a.n] || 0;
                                            return (
                                                <div key={a.n} className="py-3 flex items-center justify-between gap-4">
                                                    <div>
                                                        <div className="text-[14px] font-medium text-[#1E1B18]">{a.n}</div>
                                                        <div className="text-[13px] text-[#8A8279] tabular-nums">+{rp(a.p)}</div>
                                                    </div>
                                                    <div className="flex items-center gap-2.5">
                                                        <button type="button" onClick={() => setDetailAddons(p => ({ ...p, [a.n]: Math.max(0, (p[a.n]||0) - 1) }))} className="w-8 h-8 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] font-medium">−</button>
                                                        <span className="w-5 text-center text-[14px] font-semibold tabular-nums">{qty}</span>
                                                        <button type="button" onClick={() => setDetailAddons(p => ({ ...p, [a.n]: (p[a.n]||0) + 1 }))} className="w-8 h-8 rounded-full bg-[#082894] text-white font-medium">+</button>
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}

                            <div className="pt-2 flex items-center justify-between">
                                <span className="text-[14px] font-medium text-[#1E1B18]">Jumlah Pesanan</span>
                                <div className="flex items-center gap-3">
                                    <button type="button" onClick={() => setDetailQty(q => Math.max(1, q - 1))} className="w-9 h-9 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] font-medium">−</button>
                                    <span className="w-6 text-center text-[15px] font-semibold tabular-nums">{detailQty}</span>
                                    <button type="button" onClick={() => setDetailQty(q => q + 1)} className="w-9 h-9 rounded-full bg-[#082894] text-white font-medium">+</button>
                                </div>
                            </div>
                        </div>

                        <div className="sticky bottom-0 p-5 bg-white border-t border-[#E6E1D8] shrink-0">
                            <button onClick={(e) => addToCart(e)} className="btn-primary w-full justify-between px-6">
                                <span>Tambah ke Keranjang</span>
                                <span className="tabular-nums">{rp(detailUnitPrice * detailQty)}</span>
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* CART & CHECKOUT DRAWER */}
            {cartOpen && (
                <div className="fixed inset-0 z-50 flex justify-end bg-[#1E1B18]/40 backdrop-blur-xs">
                    <div className="w-full max-w-md bg-[#FAF8F5] h-full flex flex-col border-l border-[#E6E1D8]">
                        <div className="px-6 h-16 bg-white border-b border-[#E6E1D8] flex items-center justify-between shrink-0">
                            <span className="text-[15px] font-semibold text-[#1E1B18]">Keranjang ({cartCount})</span>
                            <button onClick={() => setCartOpen(false)} className="w-9 h-9 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] flex items-center justify-center"><CloseIcon/></button>
                        </div>

                        {cart.length === 0 ? (
                            <div className="flex-1 flex flex-col items-center justify-center p-10 text-center">
                                <p className="text-[18px] font-semibold text-[#1E1B18]">Keranjang masih kosong</p>
                                <p className="text-[14px] text-[#5C564F] mt-1">Silakan pilih menu terlebih dahulu.</p>
                            </div>
                        ) : (
                            <form onSubmit={submitOrder} className="flex-1 flex flex-col min-h-0">
                                <div className="flex-1 overflow-y-auto p-6 space-y-6">
                                    {errorMsg && <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-[13px] font-medium">{errorMsg}</div>}

                                    <div className="divide-y divide-[#E6E1D8] border-b border-[#E6E1D8]">
                                        {cart.map((it, idx) => (
                                            <div key={it.key} className="py-3.5 flex items-start justify-between gap-4">
                                                <div className="min-w-0">
                                                    <div className="text-[14px] font-semibold text-[#1E1B18]">{it.name}</div>
                                                    {it.addons?.length > 0 && <div className="text-[12px] text-[#8A8279]">+ {it.addons.map(a => a.name).join(', ')}</div>}
                                                    <div className="text-[13px] font-medium text-[#5C564F] mt-1 tabular-nums">{rp(it.subtotal)}</div>
                                                </div>
                                                <div className="flex items-center gap-2 shrink-0">
                                                    <button type="button" onClick={() => updateCartQty(idx, -1)} className="w-7 h-7 rounded-full bg-[#F2EFE9] border border-[#E6E1D8] text-[13px]">−</button>
                                                    <span className="w-5 text-center text-[13px] font-semibold tabular-nums">{it.qty}</span>
                                                    <button type="button" onClick={() => updateCartQty(idx, 1)} className="w-7 h-7 rounded-full bg-[#082894] text-white text-[13px]">+</button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>

                                    <div className="space-y-4">
                                        <div>
                                            <label className="block text-[13px] font-medium text-[#5C564F] mb-1.5">Nama Pemesan</label>
                                            <input type="text" required value={customerName} onChange={e => setCustomerName(e.target.value)} placeholder="Masukkan nama Anda" className="input-warm"/>
                                        </div>

                                        {orderType === 'Dine In' && (
                                            <div>
                                                <div className="flex items-center justify-between mb-1.5">
                                                    <label className="block text-[13px] font-medium text-[#5C564F]">Nomor Meja</label>
                                                    <span className="text-[12px] text-[#8A8279]">Otomatis dari QR meja</span>
                                                </div>
                                                <div className="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl bg-[#F2EFE9] border border-[#E6E1D8] text-[#1E1B18] text-[15px] font-semibold tabular-nums flex items-center justify-between select-none">
                                                    <span>{tableNumber}</span>
                                                    <svg className="w-4 h-4 text-[#8A8279]" fill="none" stroke="currentColor" strokeWidth="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                                    </svg>
                                                </div>
                                            </div>
                                        )}

                                        <div>
                                            <label className="block text-[13px] font-medium text-[#5C564F] mb-2">Metode Pembayaran</label>
                                            <div className="grid grid-cols-2 gap-2.5">
                                                <button type="button" onClick={() => setPaymentMethod('QRIS')} className={`min-h-[44px] rounded-full border text-[14px] font-medium transition-colors ${paymentMethod === 'QRIS' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-white text-[#5C564F] border-[#E6E1D8]'}`}>QRIS</button>
                                                <button type="button" onClick={() => setPaymentMethod('Cash')} className={`min-h-[44px] rounded-full border text-[14px] font-medium transition-colors ${paymentMethod === 'Cash' ? 'bg-[#082894] text-white border-[#082894]' : 'bg-white text-[#5C564F] border-[#E6E1D8]'}`}>Tunai (Kasir)</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div className="p-6 bg-white border-t border-[#E6E1D8] space-y-4 shrink-0">
                                    <div className="flex items-baseline justify-between">
                                        <span className="text-[14px] text-[#5C564F]">Total Pembayaran</span>
                                        <span className="text-[20px] font-semibold text-[#1E1B18] tabular-nums">{rp(cartTotal)}</span>
                                    </div>
                                    <button type="submit" disabled={submitting} className="btn-primary w-full">
                                        {submitting ? 'Memproses...' : 'Buat Pesanan Sekarang'}
                                    </button>
                                </div>
                            </form>
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App/>);
</script>
</body>
</html>
