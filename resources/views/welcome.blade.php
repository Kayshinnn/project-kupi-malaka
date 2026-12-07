<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Kupi Malaka - Menu Pelanggan</title>
<link rel="stylesheet" href="{{ asset('css/font.css') }}">
<script src="{{ asset('js/tailwindcss.js') }}"></script>
<script src="{{ asset('js/react.production.min.js') }}"></script>
<script src="{{ asset('js/react-dom.production.min.js') }}"></script>
<script src="{{ asset('js/babel.min.js') }}"></script>
<style>
:root{box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px);color-scheme:light}
html{height:100%;scroll-padding-top:env(safe-area-inset-top,0px)}
body{margin:0;height:100%;background:#fff;color:#0f172a;font-family:"Plus Jakarta Sans",ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
#root{height:100%}
button{cursor:pointer}button:disabled{cursor:not-allowed}
button:focus-visible,input:focus-visible{outline:3px solid #f97316;outline-offset:2px}
</style>
</head>
<body>

<div id="root"></div>

<script type="text/babel">
const {useState, useMemo, useEffect, useRef} = React;
const rp = n => "Rp " + new Intl.NumberFormat("id-ID").format(n);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

/* placeholder foto SVG */
const ph = (t, w=400, h=300) => {
    const L = []; let cur = "";
    for (const x of t.split(" ")) {
        if (cur && (cur + " " + x).length > 16) { L.push(cur); cur = x; }
        else cur = (cur ? cur + " " : "") + x;
    }
    L.push(cur);
    const fs = w / 16, y0 = h / 2 - (L.length - 1) * fs * 0.65;
    const tx = L.map((l, i) => `<tspan x='50%' y='${y0 + i * fs * 1.3}'>${l}</tspan>`).join("");
    return "data:image/svg+xml;utf8," + encodeURIComponent(`<svg xmlns='http://www.w3.org/2000/svg' width='${w}' height='${h}'><rect width='100%' height='100%' fill='#e2e8f0'/><text fill='#1e293b' font-family='sans-serif' font-size='${fs}' text-anchor='middle' dominant-baseline='middle'>${tx}</text></svg>`);
};

/* QR Mockup */
const qr = seed => {
    const n = 25, P = [[0,0],[n-7,0],[0,n-7]]; let s = seed, r = "";
    const rnd = () => (s = (s * 9301 + 49297) % 233280) / 233280;
    for (let y = 0; y < n; y++) {
        for (let x = 0; x < n; x++) {
            let d = false, near = false;
            for (const [a, b] of P) {
                const dx = x - a, dy = y - b;
                if (dx >= -1 && dx <= 7 && dy >= -1 && dy <= 7) {
                    near = true;
                    d = dx >= 0 && dx < 7 && dy >= 0 && dy < 7 && (dx % 6 == 0 || dy % 6 == 0 || (dx > 1 && dx < 5 && dy > 1 && dy < 5));
                }
            }
            if (!near) d = rnd() > .5;
            if (d) r += `<rect x='${x}' y='${y}' width='1' height='1'/>`;
        }
    }
    return "data:image/svg+xml;utf8," + encodeURIComponent(`<svg xmlns='http://www.w3.org/2000/svg' viewBox='-1 -1 27 27' shape-rendering='crispEdges'><rect x='-1' y='-1' width='27' height='27' fill='#fff'/><g fill='#0f172a'>${r}</g></svg>`);
};

/* Data Kategori dari Database / Fallback */
const DB_CATS = {!! json_encode($categoriesJson) !!};
const DEFAULT_CATS = [
    {id:"nasi",   name:"Nasi Goreng", g:"Makanan", a:"nasi"},
    {id:"kuning", name:"Mi Kuning",   g:"Makanan", a:"mi"},
    {id:"mihun",  name:"Mihun",       g:"Makanan", a:"mi"},
    {id:"sagu",   name:"Mi Sagu",     g:"Makanan", a:"mi"},
    {id:"kwetiau",name:"Kwetiau",     g:"Makanan", a:"mi"},
    {id:"lauk",   name:"Nasi Lauk",   g:"Makanan", a:"lauk"},
    {id:"kopi",   name:"Coffee",      g:"Minuman", a:"kopi"},
    {id:"nonkopi",name:"Non Coffee",  g:"Minuman", a:"nonkopi"},
    {id:"teh",    name:"Teh",         g:"Minuman", a:"teh"},
    {id:"cemilan",name:"Cemilan",     g:"Lainnya", a:"cemilan"}
];
const CATS = (DB_CATS && DB_CATS.length > 0) ? DB_CATS : DEFAULT_CATS;
const CAT = Object.fromEntries(CATS.map(c => [c.id, c]));

/* Data Add-on dari Database / Fallback */
const DB_AO = {!! json_encode($addonsJson) !!};
const DEFAULT_AO = {
    nasi:[{n:"Telur",p:3000},{n:"Kerupuk",p:3000},{n:"Sambal Extra",p:2000},{n:"Air Mineral",p:7000}],
    mi:[{n:"Telur",p:3000},{n:"Nasi",p:5000},{n:"Sambal Extra",p:2000},{n:"Air Mineral",p:7000}],
    lauk:[{n:"Telur",p:3000},{n:"Nasi Tambah",p:5000},{n:"Sambal Extra",p:2000},{n:"Air Mineral",p:7000}],
    kopi:[{n:"Extra Shot",p:5000},{n:"Oat Milk",p:6000},{n:"Whipped Cream",p:4000}],
    nonkopi:[{n:"Whipped Cream",p:4000},{n:"Oat Milk",p:6000},{n:"Boba",p:5000}],
    teh:[{n:"Boba",p:5000},{n:"Nata de Coco",p:4000}],
    cemilan:[{n:"Saus Sambal",p:2000},{n:"Mayones",p:2000},{n:"Air Mineral",p:7000}]
};
const AO = (DB_AO && Object.keys(DB_AO).length > 0) ? DB_AO : DEFAULT_AO;

/* Data Menu dari Database / Fallback */
const DB_M = {!! json_encode($menusJson) !!};
const DEFAULT_M = [
    ["nasi","Nasi Goreng Ayam Bawang",23,"Nasi goreng bumbu bawang dengan telur, udang, dan ayam."],
    ["nasi","Nasi Goreng Ayam Merah Malaysia",25,"Nasi goreng dengan telur, udang, dan ayam bumbu merah khas Malaysia."],
    ["nasi","Nasi Goreng Kari Ayam Bawang",25,"Nasi goreng bumbu kari dan bawang dengan telur, udang, dan ayam."],
    ["nasi","Nasi Goreng Kari Ayam Merah Malaysia",28,"Nasi goreng bumbu kari dengan telur, udang, dan ayam bumbu merah Malaysia."],
    ["kuning","Mi Kuning Ayam Bawang",23,"Mi kuning bumbu bawang dengan telur, udang, dan ayam."],
    ["kuning","Mi Kuning Ayam Merah Malaysia",25,"Mi kuning dengan telur, udang, dan ayam bumbu merah khas Malaysia."],
    ["mihun","Mihun Ayam Bawang",23,"Mihun bumbu bawang dengan telur, udang, dan ayam."],
    ["mihun","Mihun Ayam Merah Malaysia",25,"Mihun dengan telur, udang, dan ayam bumbu merah khas Malaysia."],
    ["sagu","Mi Sagu Ayam Bawang",23,"Mi sagu bumbu bawang dengan telur, udang, dan ayam."],
    ["sagu","Mi Sagu Ayam Merah Malaysia",25,"Mi sagu dengan telur, udang, dan ayam bumbu merah khas Malaysia."],
    ["kwetiau","Kwetiau Udang",23,"Kwetiau goreng dengan telur dan udang."],
    ["kwetiau","Kwetiau Ayam Bawang",27,"Kwetiau bumbu bawang dengan telur, udang, dan ayam."],
    ["kwetiau","Kwetiau Ayam Merah Malaysia",30,"Kwetiau dengan telur, udang, dan ayam bumbu merah khas Malaysia."],
    ["lauk","Nasi Ayam Sambal Matah",28,"Nasi, telur, dan ayam dengan sambal matah segar."],
    ["lauk","Nasi Ayam Sambalado",28,"Nasi, telur, dan ayam dengan sambalado pedas."],
    ["lauk","Nasi Ayam Bawang Putih",30,"Nasi dan ayam bumbu bawang putih."],
    ["lauk","Nasi Ayam Merah Malaysia",32,"Nasi dan ayam bumbu merah khas Malaysia."],
    ["lauk","Ayam Katsu",35,"Ayam katsu berbalut tepung renyah, disajikan dengan nasi."],
    ["lauk","Curry Katsu",35,"Ayam katsu dengan siraman saus kari, disajikan dengan nasi."],
    ["kopi","Black Coffee",16,"Kopi hitam tanpa susu.",["Oat Milk","Whipped Cream"]],
    ["kopi","Kopi Susu Malaka",16,"Espresso dan susu, racikan khas Kupi Malaka."],
    ["kopi","Kopi Aren Malaka",17,"Kopi susu dengan gula aren."],
    ["kopi","Cappuccino",18,"Espresso dengan susu dan busa susu yang tebal."],
    ["kopi","Coffee Latte",18,"Espresso dengan susu yang lembut."],
    ["kopi","Pistachio Latte",20,"Latte dengan sirup pistachio."],
    ["kopi","Vanilla Latte",20,"Latte dengan sirup vanila."],
    ["kopi","Caramel Latte",20,"Latte dengan sirup karamel."],
    ["kopi","Butterscotch Latte",21,"Latte dengan sirup butterscotch yang manis dan gurih."],
    ["kopi","Caramel Macchiato",22,"Espresso, susu, dan saus karamel."],
    ["nonkopi","Coklat",18,"Minuman coklat dengan susu."],
    ["nonkopi","Matcha",20,"Matcha dengan susu."],
    ["nonkopi","Red Velvet",18,"Minuman red velvet yang manis dan lembut."],
    ["nonkopi","Milo Es",15,"Milo dingin dengan es batu."],
    ["teh","Leci Tea",15,"Teh dengan rasa leci."],
    ["teh","Lemon Tea",15,"Teh dengan perasan lemon."],
    ["teh","Teh Malaka",15,"Teh racikan khas Kupi Malaka."],
    ["teh","Thai Tea",18,"Teh Thailand dengan susu, manis dan creamy."],
    ["teh","Jeruk Peras",18,"Perasan jeruk segar."],
    ["cemilan","Kentang Goreng",18,"Kentang goreng renyah."],
    ["cemilan","Mix Platter",22,"Aneka cemilan goreng untuk dinikmati bersama."],
    ["cemilan","Salad Sayur",20,"Sayuran segar dengan saus."],
    ["cemilan","Chicken Cordon Blue",20,"Ayam isi keju dan daging, digoreng renyah."],
    ["cemilan","Enoki Krispi",18,"Jamur enoki goreng tepung yang renyah."]
].map(([cat,n,k,d,x],i)=>({id:i,cat,n,p:k*1000,d,x:x||[]}));

const M = (DB_M && DB_M.length > 0) ? DB_M : DEFAULT_M;

const Ico = {
    trash: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="w-5 h-5"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 11v6M14 11v6"/></svg>,
    basket: <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="w-8 h-8"><path d="M3 10h18l-2 10H5L3 10zM8 10l3-6M16 10l-3-6"/></svg>,
    check: <svg viewBox="0 0 24 24" fill="none" stroke="#fff" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" className="w-16 h-16"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
};

const Step = ({v, set, min=0}) => (
    <div className="inline-flex items-center gap-3">
        <button 
            type="button"
            aria-label="Kurangi" 
            onClick={() => set(Math.max(min, v-1))} 
            disabled={v <= min}
            className="w-9 h-9 rounded-full bg-slate-900 text-white hover:bg-orange-500 flex items-center justify-center font-bold shadow-sm active:scale-95 transition-all cursor-pointer disabled:opacity-30 disabled:hover:bg-slate-900 disabled:cursor-not-allowed"
        >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" d="M20 12H4"/>
            </svg>
        </button>
        <span className="w-6 text-center font-bold text-slate-900">{v}</span>
        <button 
            type="button"
            aria-label="Tambah" 
            onClick={() => set(v+1)} 
            className="w-9 h-9 rounded-full bg-slate-900 text-white hover:bg-orange-500 flex items-center justify-center font-bold shadow-sm active:scale-95 transition-all cursor-pointer"
        >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
        </button>
    </div>
);

const Shell = ({cat, go, children, count, toCart, sk}) => (
    <div className="h-full flex flex-col bg-slate-50">
        <header className="h-14 shrink-0 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 z-10">
            <div className="text-base sm:text-lg font-extrabold tracking-tight text-slate-900 flex items-center gap-2">
                <img src="{{ asset('images/logo-km.jpg') }}" alt="Kupi Malaka" className="w-7 h-7 rounded-lg object-cover bg-white p-0.5 shadow-sm"/>
                <span>Kupi Malaka</span>
            </div>
            <div className="text-xs font-bold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full border border-orange-200">
                Menu Pelanggan
            </div>
        </header>

        {/* MOBILE HORIZONTAL CATEGORY SCROLLER (md:hidden) */}
        <div className="md:hidden shrink-0 bg-slate-900 border-b border-slate-800 overflow-x-auto py-2.5 px-3 flex gap-2">
            {CATS.map((c) => (
                <button
                    key={c.id}
                    onClick={() => go(c.id)}
                    className={"px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-all " + 
                        (c.id === cat 
                            ? "bg-orange-500 text-white shadow-md shadow-orange-500/30" 
                            : "bg-slate-800 text-slate-300 hover:text-white")}
                >
                    {c.name}
                </button>
            ))}
        </div>

        <div className="flex flex-1 min-h-0 overflow-hidden">
            {/* DESKTOP ASIDE (hidden on mobile, visible md:block) */}
            <aside className="hidden md:block w-56 lg:w-64 shrink-0 bg-slate-900 overflow-y-auto pb-24 border-r border-slate-800">
                {CATS.map((c, i) => (
                    <React.Fragment key={c.id}>
                        {(i === 0 || CATS[i-1].g !== c.g) && (
                            <p className="px-4 lg:px-6 pt-5 pb-2 text-[10px] lg:text-xs font-bold uppercase tracking-widest text-slate-500">{c.g}</p>
                        )}
                        <button onClick={() => go(c.id)} className={"block w-full text-left px-4 lg:px-6 py-3.5 lg:py-4 text-xs lg:text-sm font-semibold border-l-4 transition-colors " + (c.id === cat ? "bg-slate-800 border-orange-500 text-orange-400 font-bold" : "border-transparent text-slate-300 hover:bg-slate-800")}>
                            {c.name}
                        </button>
                    </React.Fragment>
                ))}
            </aside>

            {/* MAIN CONTENT: FULL WIDTH ON MOBILE */}
            <main key={sk} className="flex-1 w-full overflow-y-auto pb-24">{children}</main>
        </div>

        {/* FLOATING BASKET BUTTON */}
        <button onClick={toCart} aria-label="Keranjang" className="fixed right-4 bottom-5 sm:right-6 sm:bottom-6 w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-orange-500 text-white shadow-2xl shadow-orange-500/40 flex items-center justify-center hover:bg-orange-600 hover:scale-105 active:scale-95 transition-all z-30">
            {Ico.basket}
            {count > 0 && <span className="absolute -top-1 -right-1 min-w-[22px] h-5.5 px-1 rounded-full bg-slate-900 text-white text-xs font-black flex items-center justify-center border-2 border-white shadow">{count}</span>}
        </button>
    </div>
);

function Detail({item, onAdd, onBack}) {
    const [q, setQ] = useState(1);
    const [ad, setAd] = useState({});
    const addonType = CAT[item.cat]?.a || "nasi";
    const rawList = AO[addonType] || [];
    const list = rawList.filter(a => !(item.x || []).includes(a.n));
    const addons = list.filter(a => ad[a.n]).map(a => ({...a, q: ad[a.n]}));
    const unit = item.p + addons.reduce((s, a) => s + a.p * a.q, 0);

    return (
        <div className="min-h-full flex flex-col bg-white">
            {/* Top Bar with Back */}
            <div className="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-slate-100 px-4 py-3 flex items-center justify-between">
                <button onClick={onBack} className="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-700 hover:bg-slate-100 flex items-center gap-1.5 transition">
                    <span>&larr;</span> Kembali ke Menu
                </button>
                <div className="text-xs font-bold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full border border-orange-200">
                    Kupi Malaka
                </div>
            </div>

            <div className="p-4 sm:p-6 md:p-8 flex-1 max-w-2xl mx-auto w-full pb-28">
                <div className="w-full aspect-[16/10] sm:aspect-video rounded-2xl sm:rounded-3xl overflow-hidden shadow-sm border border-slate-100">
                    <img src={ph(item.n, 800, 450)} alt={item.n} className="w-full h-full object-cover"/>
                </div>
                
                <div className="mt-5">
                    <div className="flex items-start justify-between gap-3">
                        <h2 className="text-xl sm:text-2xl md:text-3xl font-black text-slate-900 tracking-tight leading-tight">{item.n}</h2>
                        <span className="text-lg sm:text-xl font-black text-orange-600 whitespace-nowrap">{rp(item.p)}</span>
                    </div>
                    <p className="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">{item.d || 'Menu lezat pilihan Kupi Malaka.'}</p>
                </div>

                {list.length > 0 && (
                    <div className="mt-6 sm:mt-8">
                        <div className="flex items-center justify-between mb-3">
                            <h3 className="text-sm sm:text-base font-extrabold text-slate-900">Pilih Add-on</h3>
                            <span className="text-xs text-slate-400">Opsional</span>
                        </div>
                        <div className="grid gap-2.5 sm:grid-cols-2">
                            {list.map(a => (
                                <div key={a.n} className={"flex items-center justify-between gap-2 p-3 rounded-2xl border-2 transition-all " + (ad[a.n] ? "border-orange-500 bg-orange-50/50 shadow-sm" : "border-slate-200 hover:border-slate-300")}>
                                    <div className="min-w-0 flex-1">
                                        <p className="font-bold text-xs sm:text-sm text-slate-900 truncate">{a.n}</p>
                                        <p className="text-[11px] sm:text-xs text-orange-600 font-bold">+{rp(a.p)}</p>
                                    </div>
                                    <Step v={ad[a.n] || 0} set={v => setAd({...ad, [a.n]: v})}/>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                <div className="mt-6 sm:mt-8 p-4 bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 className="text-xs sm:text-sm font-extrabold text-slate-900">Jumlah Pesanan</h3>
                        <p className="text-[11px] text-slate-500">Tentukan porsi menu ini</p>
                    </div>
                    <Step v={q} set={setQ} min={1}/>
                </div>
            </div>

            {/* FIXED BOTTOM ACTION BAR */}
            <div className="fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur border-t border-slate-200 p-3 sm:p-4 z-30 shadow-2xl">
                <div className="max-w-2xl mx-auto flex items-center justify-between gap-3">
                    <div>
                        <p className="text-[10px] sm:text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Harga</p>
                        <p className="text-lg sm:text-2xl font-black text-orange-600 leading-tight">{rp(unit * q)}</p>
                    </div>
                    <button 
                        onClick={() => onAdd({id: Date.now(), item, q, addons, unit})} 
                        className="flex-1 sm:flex-none px-6 sm:px-8 py-3 rounded-full bg-orange-500 text-white font-extrabold text-xs sm:text-sm hover:bg-orange-600 active:scale-95 shadow-lg shadow-orange-500/30 transition text-center"
                    >
                        + Tambah ke Pesanan
                    </button>
                </div>
            </div>
        </div>
    );
}

function App() {
    const [v, setV] = useState("landing");
    const [type, setType] = useState("Dine In");
    const [cat, setCat] = useState("nasi");
    const [sel, setSel] = useState(null);
    const [cart, setCart] = useState([]);
    const [name, setName] = useState("");
    const [pay, setPay] = useState("QRIS");
    const [oid, setOid] = useState("");
    const [orderDbId, setOrderDbId] = useState(null);
    const [paid, setPaid] = useState(false);
    const [loading, setLoading] = useState(false);
    const [qrCodeUrl, setQrCodeUrl] = useState("");
    const [qrLoading, setQrLoading] = useState(false);
    const [qrError, setQrError] = useState("");
    const [paymentStatus, setPaymentStatus] = useState("");
    const pollRef = useRef(null);

    const meja = useMemo(() => new URLSearchParams(location.search).get("meja") || "{{ $tableNumber ?? '-' }}", []);
    const count = cart.reduce((s, c) => s + c.q, 0);
    const total = cart.reduce((s, c) => s + c.unit * c.q, 0);

    const go = id => { setCat(id); setV("menu"); };
    const setQty = (id, q) => setCart(cart.map(c => c.id === id ? {...c, q} : c));
    const reset = () => { setCart([]); setName(""); setPaid(false); setPay("QRIS"); setOid(""); setOrderDbId(null); setQrCodeUrl(""); setQrError(""); setPaymentStatus(""); if(pollRef.current) clearInterval(pollRef.current); setV("landing"); };
    const start = t => { setType(t); setV("menu"); };

    // SUBMIT ORDER KE LARAVEL BACKEND (DATABASE kupi_malaka_fix)
    const handleOrderNow = async () => {
        if (!name.trim() || cart.length === 0 || loading) return;
        setLoading(true);

        try {
            const payload = {
                customer_name: name.trim(),
                order_type: type,
                table_number: type === "Dine In" ? meja : "-",
                payment_method: pay,
                total_amount: total,
                items: cart.map(c => ({
                    name: c.item.n,
                    price: c.item.p,
                    qty: c.q,
                    unit: c.unit,
                    subtotal: c.unit * c.q,
                    addons: c.addons.map(a => ({ n: a.n, p: a.p, q: a.q }))
                }))
            };

            const response = await fetch("{{ route('customer.orders.create') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                },
                body: JSON.stringify(payload)
            });

            const resData = await response.json();

            if (resData.success) {
                setOid(resData.order_number);
                setOrderDbId(resData.order_id);
                setPaid(false);
                // If QRIS and QR code already returned from backend
                if (resData.qr_code_url) {
                    setQrCodeUrl(resData.qr_code_url);
                } else if (resData.qr_error) {
                    setQrError(resData.qr_error);
                } else if (pay === "QRIS" && resData.order_id) {
                    // Generate QRIS separately
                    setQrLoading(true);
                    setQrError("");
                    try {
                        const qrRes = await fetch(`/payment/qris/${resData.order_id}`, {
                            method: "POST",
                            headers: { "Content-Type": "application/json", "Accept": "application/json" }
                        });
                        const qrData = await qrRes.json();
                        if (qrData.success && qrData.qr_code_url) {
                            setQrCodeUrl(qrData.qr_code_url);
                        } else {
                            setQrError(qrData.error || "Gagal memuat QRIS.");
                        }
                    } catch(e) {
                        setQrError("Gagal menghubungi Midtrans.");
                    } finally {
                        setQrLoading(false);
                    }
                }
                setV("pay");
            } else {
                alert(resData.message || "Gagal membuat pesanan.");
            }
        } catch (err) {
            console.error("Error submitting order:", err);
            // Fallback simulasi jika offline/error
            const fallbackNum = "#KM-" + Math.floor(1000 + Math.random() * 9000);
            setOid(fallbackNum);
            setV("pay");
        } finally {
            setLoading(false);
        }
    };

    // SIMULASI PEMBAYARAN QRIS KE LARAVEL BACKEND
    const handleSimulatePayment = async () => {
        if (loading) return;
        setLoading(true);

        try {
            const targetId = orderDbId || oid;
            await fetch(`/customer/orders/${targetId}/simulate-payment`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                }
            });
            setPaid(true);
        } catch (err) {
            console.error("Error confirming payment:", err);
            setPaid(true);
        } finally {
            setLoading(false);
        }
    };

    // ALIKAN KE PEMBAYARAN TUNAI (CASH)
    const handleSwitchToCash = async () => {
        if (loading) return;
        setLoading(true);
        try {
            const targetId = orderDbId || oid;
            if (targetId) {
                await fetch(`/customer/orders/${targetId}/switch-to-cash`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrfToken
                    }
                });
            }
        } catch (err) {
            console.error("Error switching to cash:", err);
        } finally {
            setLoading(false);
            setPay("Cash");
            setQrError("");
            if (pollRef.current) clearInterval(pollRef.current);
        }
    };

    // POLLING STATUS PEMBAYARAN QRIS (cek setiap 5 detik)
    const startPolling = (dbId) => {
        if (pollRef.current) clearInterval(pollRef.current);
        pollRef.current = setInterval(async () => {
            try {
                const res = await fetch(`/customer/orders/${dbId}/status`, {
                    headers: { "Accept": "application/json" }
                });
                const data = await res.json();
                setPaymentStatus(data.status || "");
                if (data.paid) {
                    clearInterval(pollRef.current);
                    setPaid(true);
                }
            } catch(e) {}
        }, 5000);
    };

    useEffect(() => {
        if (v === "pay" && pay === "QRIS" && orderDbId && !paid) {
            startPolling(orderDbId);
        }
        return () => { if(pollRef.current) clearInterval(pollRef.current); };
    }, [v, orderDbId, paid]);

    if (v === "landing") return (
        <div className="relative h-full flex items-center justify-center text-white overflow-hidden bg-slate-900">
            <div className="absolute inset-0 bg-cover bg-center" style={ { backgroundImage: "linear-gradient(135deg,#0f172a 0%,#1e293b 55%,#9a3412 130%)" } }/>
            <div className="absolute inset-0 bg-black/50"/>
            <div className="relative z-10 w-full max-w-md px-6 text-center">
                <div className="w-16 h-16 rounded-2xl bg-orange-500 mx-auto flex items-center justify-center font-black text-3xl shadow-xl shadow-orange-500/40 mb-4">
                    KM
                </div>
                <h1 className="text-4xl md:text-6xl font-extrabold tracking-tight">Kupi Malaka</h1>
                <div className="mx-auto mt-4 h-1.5 w-16 rounded bg-orange-500"/>
                <p className="mt-5 text-slate-200">
                    {meja && meja !== '-' ? `Selamat Datang di Meja ${meja}!` : 'Pilih cara menikmati pesanan Anda.'}
                </p>
                <div className="mt-8 flex flex-col gap-4">
                    <button onClick={() => start("Dine In")} className="py-4 rounded-full bg-orange-500 hover:bg-orange-400 text-lg font-bold shadow-lg shadow-orange-500/30 transition">
                        Dine In (Makan di Tempat)
                    </button>
                    <button onClick={() => start("Take Away")} className="py-4 rounded-full border-2 border-white/80 hover:bg-white hover:text-slate-900 text-lg font-bold transition">
                        Take Away (Bungkus)
                    </button>
                </div>
            </div>
        </div>
    );

    if (v === "menu") return (
        <Shell cat={cat} go={go} count={count} toCart={() => setV("cart")} sk={"m-" + cat}>
            <div className="p-3 sm:p-5 md:p-8 grid gap-3 sm:gap-4 md:gap-6 grid-cols-1 sm:grid-cols-2 xl:grid-cols-2">
                {M.filter(m => m.cat === cat).map(m => (
                    <button key={m.id} onClick={() => { setSel(m); setV("detail"); }} className="text-left rounded-2xl sm:rounded-3xl border border-slate-200 overflow-hidden bg-white hover:border-orange-500 hover:shadow-xl transition group flex flex-col justify-between">
                        <div className="w-full aspect-[16/10] sm:aspect-[4/3] bg-slate-100 overflow-hidden">
                            <img src={ph(m.n)} alt={m.n} className="w-full h-full object-cover group-hover:scale-105 transition duration-300"/>
                        </div>
                        <div className="p-3 sm:p-4 flex items-center justify-between gap-2">
                            <span className="font-bold text-sm sm:text-base md:text-lg leading-snug text-slate-900 line-clamp-2">{m.n}</span>
                            <span className="font-black text-orange-600 whitespace-nowrap text-sm sm:text-base">{rp(m.p)}</span>
                        </div>
                    </button>
                ))}
            </div>
        </Shell>
    );

    if (v === "detail") return (
        <Detail key={sel.id} item={sel} onBack={() => setV("menu")} onAdd={e => { setCart([...cart, e]); setCat(sel.cat); setV("menu"); }}/>
    );

    if (v === "cart") {
        const ok = cart.length > 0 && name.trim().length > 0;
        return (
            <div className="h-full flex flex-col bg-white">
                <header className="shrink-0 flex items-center gap-4 px-4 py-3 border-b border-slate-200">
                    <button onClick={() => setV("menu")} className="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium hover:bg-slate-100">
                        &larr; Kembali
                    </button>
                    <h1 className="flex-1 text-center text-xl md:text-2xl font-extrabold pr-20">Detail Pesanan</h1>
                </header>
                <div className="flex flex-1 min-h-0 flex-col md:flex-row overflow-y-auto md:overflow-hidden">
                    <section className="md:w-3/5 md:overflow-y-auto divide-y divide-slate-200">
                        {cart.length === 0 && <p className="p-8 text-slate-500 text-center">Keranjang masih kosong. Pilih menu dulu untuk mulai memesan.</p>}
                        {cart.map((c, i) => (
                            <div key={c.id} className="p-4 md:p-5 flex items-center gap-4 flex-wrap">
                                <div className="w-28">
                                    <p className="font-bold text-slate-700">Pesanan {i+1}</p>
                                    <div className="mt-2"><Step v={c.q} set={q => setQty(c.id, q)} min={1}/></div>
                                </div>
                                <div className="flex-1 min-w-[140px]">
                                    <p className="font-semibold text-slate-900">{c.item.n}</p>
                                    <p className="text-sm text-slate-500">{c.addons.length ? c.addons.map(a => a.q + "x " + a.n).join(", ") : "Tanpa add-on"}</p>
                                </div>
                                <p className="font-bold text-orange-600">{rp(c.unit * c.q)}</p>
                                <button aria-label="Hapus" onClick={() => setCart(cart.filter(x => x.id !== c.id))} className="p-2 rounded-full text-slate-400 hover:text-red-600 hover:bg-red-50">
                                    {Ico.trash}
                                </button>
                            </div>
                        ))}
                    </section>
                    <aside className="md:w-2/5 md:overflow-y-auto border-t md:border-t-0 md:border-l border-slate-200 bg-slate-50 p-5 flex flex-col gap-5">
                        <div className="flex gap-3">
                            <div className="flex-1 rounded-xl bg-white border border-slate-200 p-3">
                                <p className="text-xs text-slate-500">Nomor Meja</p>
                                <p className="font-bold text-slate-800">{type === "Dine In" ? meja : "-"}</p>
                            </div>
                            <div className="flex-1 rounded-xl bg-white border border-slate-200 p-3">
                                <p className="text-xs text-slate-500">Tipe Pesanan</p>
                                <p className="font-bold text-slate-800">{type}</p>
                            </div>
                        </div>
                        <label className="block">
                            <span className="text-sm font-semibold text-slate-700">Nama Pemesan</span>
                            <input value={name} onChange={e => setName(e.target.value)} placeholder="Tulis nama Anda" className="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 focus:border-orange-500"/>
                        </label>
                        <div>
                            <p className="text-sm font-semibold text-slate-700 mb-2">Metode Pembayaran</p>
                            <div className="grid grid-cols-2 gap-3">
                                {["QRIS", "Cash"].map(m => (
                                    <button key={m} onClick={() => setPay(m)} className={"py-3 rounded-xl font-bold border-2 transition " + (pay === m ? "bg-slate-900 border-slate-900 text-white" : "bg-white border-slate-300 hover:border-slate-900 text-slate-700")}>
                                        {m}
                                    </button>
                                ))}
                            </div>
                        </div>
                        <div className="flex items-center justify-between border-t border-slate-200 pt-5">
                            <span className="font-semibold text-slate-700">Total Harga</span>
                            <span className="text-2xl font-extrabold text-orange-600">{rp(total)}</span>
                        </div>
                        <button disabled={!ok || loading} onClick={handleOrderNow} className="w-full py-4 rounded-full bg-orange-500 text-white text-lg font-bold shadow-lg shadow-orange-500/30 hover:bg-orange-600 disabled:bg-slate-300 disabled:shadow-none transition flex items-center justify-center gap-2">
                            {loading ? "Memproses Pesanan..." : "Order Now"}
                        </button>
                        {!ok && <p className="text-xs text-slate-500 text-center -mt-2">{cart.length ? "Isi nama pemesan untuk melanjutkan." : "Tambahkan menu ke keranjang."}</p>}
                    </aside>
                </div>
            </div>
        );
    }

    /* pay view */
    const Card = ({children}) => (
        <div className="min-h-full flex items-center justify-center bg-slate-100 p-4">
            <div className="w-full max-w-sm bg-white rounded-3xl shadow-xl p-6 text-center">
                {children}
            </div>
        </div>
    );
    const Home = () => (
        <div className="space-y-2 mt-6">
            <button onClick={reset} className="w-full py-3.5 rounded-full bg-slate-900 text-white font-bold hover:bg-slate-800 transition">
                Pesan Menu Lain (Home)
            </button>
        </div>
    );

    if (paid) return (
        <Card>
            <h1 className="text-2xl md:text-3xl font-extrabold text-slate-900">Pembayaran Berhasil</h1>
            <div className="mx-auto mt-5 w-24 h-24 rounded-full bg-green-500 flex items-center justify-center shadow-lg shadow-green-500/30">
                {Ico.check}
            </div>
            <p className="mt-4 text-xs font-bold text-orange-600 uppercase tracking-widest">{oid}</p>
            <p className="mt-3 font-semibold text-slate-700">Pesanan Anda berhasil dikirim ke sistem kasir dan sedang diproses. Harap tunggu hingga pesanan diantar.</p>
            <Home/>
        </Card>
    );

    if (pay === "QRIS") return (
        <Card>
            {/* Header QRIS */}
            <div className="text-center mb-3">
                <span className="inline-block bg-orange-100 text-orange-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-widest">Pembayaran QRIS</span>
                <h1 className="mt-2 text-xl font-extrabold text-slate-900">Scan QR Code untuk Membayar</h1>
                <p className="text-slate-500 text-sm mt-1">{oid} · <span className="font-bold text-orange-600">{rp(total)}</span></p>
            </div>

            {/* QR Code Area */}
            <div className="relative bg-white border-2 border-orange-200 rounded-2xl p-3 flex items-center justify-center min-h-[220px] shadow-inner">
                {qrLoading ? (
                    <div className="flex flex-col items-center gap-3 text-slate-500">
                        <div className="w-10 h-10 border-4 border-orange-400 border-t-transparent rounded-full animate-spin"/>
                        <p className="text-sm font-medium">Memuat QR Code Midtrans...</p>
                    </div>
                ) : qrError ? (
                    <div className="flex flex-col items-center gap-2 text-red-500 text-sm text-center px-4 py-2">
                        <svg xmlns="http://www.w3.org/2000/svg" className="w-10 h-10 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <p className="font-bold text-slate-800">Layanan QRIS Belum Aktif</p>
                        <p className="text-xs text-slate-600 leading-relaxed">{qrError}</p>
                        <button
                            onClick={handleSwitchToCash}
                            disabled={loading}
                            className="mt-3 px-5 py-2.5 rounded-full bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs shadow-md shadow-orange-500/20 transition flex items-center justify-center gap-1.5"
                        >
                            <span>Bayar Tunai di Kasir (Cash) &rarr;</span>
                        </button>
                    </div>
                ) : qrCodeUrl ? (
                    <img
                        src={qrCodeUrl}
                        alt="QRIS Midtrans"
                        className="w-full max-w-[200px] rounded-xl"
                        onError={() => setQrError("QR Code tidak bisa dimuat. Coba refresh halaman.")}
                    />
                ) : (
                    <div className="flex flex-col items-center gap-3 text-slate-400 text-sm text-center">
                        <div className="w-10 h-10 border-4 border-slate-200 border-t-orange-400 rounded-full animate-spin"/>
                        <p>Menghubungkan ke Midtrans...</p>
                    </div>
                )}
            </div>

            {/* Status polling */}
            {!paid && orderDbId && (
                <div className="mt-3 flex items-center gap-2 text-xs text-slate-500 justify-center">
                    <div className="w-2 h-2 bg-orange-400 rounded-full animate-pulse"/>
                    <span>Menunggu konfirmasi pembayaran... {paymentStatus && `(${paymentStatus})`}</span>
                </div>
            )}

            {/* Info */}
            <div className="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-xl text-left">
                <p className="text-xs font-bold text-blue-800 mb-1">Cara Bayar QRIS:</p>
                <p className="text-xs text-blue-700">1. Buka aplikasi e-wallet / bank Anda (GoPay, OVO, Dana, dll.)</p>
                <p className="text-xs text-blue-700">2. Pilih menu Scan QR / QRIS</p>
                <p className="text-xs text-blue-700">3. Scan QR code di atas dan konfirmasi pembayaran</p>
                <p className="text-xs text-blue-700">4. Status akan otomatis terupdate setelah pembayaran berhasil</p>
            </div>

            <button
                onClick={handleSwitchToCash}
                disabled={loading}
                className="mt-3 w-full py-2.5 rounded-full border-2 border-slate-300 text-sm font-semibold hover:border-slate-900 text-slate-700 transition"
            >
                Ganti Metode Pembayaran (Cash di Kasir)
            </button>

            <Home/>
        </Card>
    );

    return (
        <Card>
            <p className="text-xs font-bold text-slate-400 uppercase tracking-wider">ID Pembayaran Kasir</p>
            <p className="mt-1 text-3xl md:text-4xl font-extrabold tracking-tight text-orange-600">{oid}</p>
            <div className="my-5 p-4 bg-orange-50 border border-orange-200 rounded-2xl text-left">
                <p className="text-sm font-bold text-slate-800">Harap bayar di meja kasir:</p>
                <p className="text-xs text-slate-600 mt-1">1. Tunjukkan ID Pembayaran <strong className="text-orange-600">{oid}</strong> ke kasir.</p>
                <p className="text-xs text-slate-600 mt-1">2. Lakukan pembayaran tunai sebesar <strong className="text-slate-900">{rp(total)}</strong>.</p>
                <p className="text-xs text-slate-600 mt-1">3. Kasir akan mengonfirmasi pesanan Anda.</p>
            </div>
            <Home/>
        </Card>
    );
}

ReactDOM.createRoot(document.getElementById("root")).render(<App/>);
</script>
</body>
</html>
