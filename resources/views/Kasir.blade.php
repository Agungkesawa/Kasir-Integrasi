<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name', 'Kasir') }} - Kasir</title>
@verbatim
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --page:#DCE5E0; --canvas:#EEF3F0; --white:#FFFFFF; --ink:#1B2B21; --muted:#7A8C80; --line:#E3EAE5;
  --green:#1E8A33; --green-d:#177027; --mint:#CFEBD5; --mint-l:#E6F4E9; --amber:#F8C632;
  --bad:#C0392B; --ok:#1E8A33; --warn:#B7791F;
  --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
}
*{box-sizing:border-box}
html,body{margin:0;height:100%}
body{background:linear-gradient(135deg,#E6ECE8,#D5E0DA);color:var(--ink);font-family:var(--font);font-size:14px;line-height:1.45;padding:14px}
button,input,select{font:inherit;color:inherit}
button{cursor:pointer}
:focus-visible{outline:2px solid var(--green);outline-offset:2px}
.num{font-variant-numeric:tabular-nums}
.hidden{display:none!important}
svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:none}

.app{display:grid;grid-template-columns:216px minmax(0,1fr) 370px;height:calc(100vh - 28px);max-width:1500px;margin:0 auto;background:var(--white);border-radius:30px;overflow:hidden;box-shadow:0 20px 60px rgba(20,50,30,.14)}
.app.wide{grid-template-columns:216px minmax(0,1fr)}

/* sidebar */
.side{padding:22px 16px;display:flex;flex-direction:column;gap:6px;background:var(--white)}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:17px;padding:0 8px 22px}
.logo{width:40px;height:40px;border-radius:50%;background:var(--mint);display:grid;place-items:center;color:var(--green);font-weight:800;font-size:15px;border:2px solid var(--green)}
.nav{display:flex;align-items:center;gap:12px;border:0;background:none;padding:12px 14px;border-radius:12px;font-weight:600;color:var(--ink);text-align:left}
.nav:hover{background:var(--mint-l)}
.nav[aria-current="page"]{background:var(--green);color:#fff}
.side .foot{margin-top:auto;font-size:12px;color:var(--muted);padding:0 8px}

/* tengah */
.center{background:var(--canvas);padding:20px 22px;overflow:auto;display:flex;flex-direction:column;gap:16px;min-width:0}
.top{display:flex;gap:10px;align-items:center}
.search{flex:1;display:flex;align-items:center;gap:10px;background:var(--white);border-radius:14px;padding:0 14px;height:48px;box-shadow:0 1px 3px rgba(20,50,30,.06)}
.search input{border:0;outline:0;background:none;flex:1;height:100%;min-width:0}
.ibtn{height:48px;border:0;background:var(--white);border-radius:14px;padding:0 16px;display:flex;align-items:center;gap:8px;font-weight:600;box-shadow:0 1px 3px rgba(20,50,30,.06)}
.ibtn:hover{background:var(--mint-l)}
.ibtn[aria-pressed="true"]{background:var(--mint);color:var(--green-d)}
.chips{display:flex;gap:10px;overflow:auto;padding-bottom:2px}
.chip{border:0;background:var(--white);border-radius:14px;padding:12px 18px;min-width:96px;text-align:left;font-weight:700;box-shadow:0 1px 3px rgba(20,50,30,.06)}
.chip small{display:block;font-weight:500;color:var(--muted);font-size:12px}
.chip[aria-pressed="true"]{background:var(--mint)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}
.pcard{background:var(--white);border-radius:18px;padding:14px;display:flex;flex-direction:column;gap:10px;border:2px solid transparent;box-shadow:0 1px 3px rgba(20,50,30,.06)}
.pcard.on{border-color:var(--green)}
.tile{height:62px;border-radius:12px;background:var(--mint-l);color:var(--green);display:grid;place-items:center;font-weight:800;font-size:22px;letter-spacing:.5px}
.pname{font-weight:600;min-height:38px}
.pmeta{display:flex;justify-content:space-between;align-items:center}
.pprice{font-weight:800;font-size:15px}
.stock{font-size:12px;color:var(--muted)}
.stock.low{color:var(--warn);font-weight:600}
.addbtn{border:0;border-radius:10px;background:var(--mint);color:var(--ink);padding:10px;font-weight:600}
.addbtn:hover{background:#BFE3C7}
.addbtn:disabled{opacity:.45;cursor:not-allowed}
.stepper{display:flex;align-items:center;justify-content:space-between;padding:2px 4px}
.stepper button{width:30px;height:30px;border-radius:50%;border:0;background:var(--green);color:#fff;font-size:18px;line-height:1;display:grid;place-items:center}
.stepper button.minus{background:var(--white);color:var(--green);border:2px solid var(--green)}
.stepper b{min-width:24px;text-align:center}
.delbtn{border:1px solid #F0CFCB;background:#FFF5F4;color:var(--bad);border-radius:10px;padding:8px;font-weight:600}

/* pesanan terakhir */
.recent{display:flex;gap:10px;overflow:auto;margin-top:auto;padding-top:4px}
.pill{display:flex;align-items:center;gap:10px;background:var(--white);border:1px solid var(--line);border-radius:99px;padding:6px 16px 6px 6px;min-width:230px;flex:none}
.pill i{width:38px;height:38px;border-radius:50%;background:var(--amber);display:grid;place-items:center;font-style:normal;font-weight:800}
.pill small{display:block;color:var(--muted);font-size:12px}
.pill b{font-size:13px}

/* panel kanan */
.right{padding:22px 20px;display:flex;flex-direction:column;gap:14px;overflow:auto;border-left:1px solid var(--line);min-width:0}
.rhead h2{margin:0;font-size:22px;font-weight:800}
.rhead p{margin:0;color:var(--muted);font-size:13px}
.seg{display:grid;grid-template-columns:1fr 1fr;background:#EEF1EF;border-radius:12px;padding:4px;gap:4px}
.seg button{border:0;background:none;border-radius:9px;padding:10px;font-weight:600;color:var(--ink)}
.seg button[aria-pressed="true"]{background:var(--mint)}
.lines{display:flex;flex-direction:column;gap:10px;min-height:90px;flex:1;overflow:auto}
.line{border:1px solid var(--line);border-radius:14px;padding:12px 14px;display:grid;grid-template-columns:1fr auto;gap:6px 10px}
.line b{font-weight:600}
.line .lp{font-weight:800;color:var(--green)}
.line .st{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:13px}
.st button{width:24px;height:24px;border-radius:50%;border:1px solid var(--line);background:var(--white);display:grid;place-items:center;font-size:15px;line-height:1}
.empty{color:var(--muted);text-align:center;padding:26px 8px;border:1px dashed var(--line);border-radius:14px}
.sum{background:#F4F6F5;border-radius:16px;padding:16px 18px;display:flex;flex-direction:column;gap:8px}
.sum div{display:flex;justify-content:space-between;color:var(--muted)}
.sum .total{border-top:1.5px dashed #C9D3CC;padding-top:12px;margin-top:4px;color:var(--ink);font-weight:800;font-size:19px}
.paygrid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.paybtn{display:flex;flex-direction:column;align-items:center;gap:6px;border:0;background:none;font-weight:600}
.paybtn span.box{width:100%;height:64px;border-radius:14px;border:1.5px solid var(--line);background:var(--white);display:grid;place-items:center}
.paybtn svg{width:26px;height:26px}
.paybtn[aria-pressed="true"] span.box{background:var(--mint);border-color:var(--green);color:var(--green-d)}
.cashbox{display:flex;flex-direction:column;gap:8px}
.cashbox label{font-size:12px;color:var(--muted);font-weight:600;display:flex;flex-direction:column;gap:5px}
.cashbox input{border:1.5px solid var(--line);border-radius:12px;padding:11px 12px;background:var(--white);outline:0}
.cashbox input:focus{border-color:var(--green)}
.change{display:flex;justify-content:space-between;font-weight:700}
.place{border:0;background:var(--green);color:#fff;font-weight:700;font-size:16px;border-radius:14px;padding:16px}
.place:hover{background:var(--green-d)}
.place:disabled{background:#A9C9B0;cursor:not-allowed}

/* halaman data */
h1{margin:0;font-size:26px;font-weight:800}
.sub{margin:2px 0 0;color:var(--muted)}
.row{display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap}
.row label{display:flex;flex-direction:column;gap:5px;font-size:12px;color:var(--muted);font-weight:600}
.row input,.row select{border:1.5px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--white);outline:0}
.nav-badge{margin-left:auto;background:#FFF1CC;color:var(--warn);font-size:11px;font-weight:800;padding:2px 8px;border-radius:99px}
.btn{border:1.5px solid var(--line);background:var(--white);border-radius:12px;padding:10px 16px;font-weight:600}
.btn:hover{border-color:var(--green)}
.btn.primary{background:var(--green);border-color:var(--green);color:#fff}
.btn.primary:hover{background:var(--green-d)}
.table-wrap{overflow:auto;border-radius:16px;background:var(--white);box-shadow:0 1px 3px rgba(20,50,30,.06)}
table{border-collapse:collapse;width:100%}
th,td{padding:12px 16px;text-align:left;border-bottom:1px solid var(--line);white-space:nowrap}
th{background:var(--mint-l);font-weight:600;color:var(--muted);font-size:13px}
tr:last-child td{border-bottom:0}
td.r,th.r{text-align:right}
.msg{padding:30px;text-align:center;color:var(--muted)}
.card{background:var(--white);border-radius:16px;padding:20px}
.kv{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.kv div{background:var(--white);border-radius:16px;padding:16px}
.kv small{display:block;color:var(--muted);margin-bottom:4px}
.kv b{font-size:20px;font-weight:800}
.badge{display:inline-block;padding:2px 10px;border-radius:99px;font-size:12px;font-weight:700;background:#EEF1EF}
.badge.paid,.badge.settlement,.badge.processed,.badge.capture{background:var(--mint);color:var(--green-d)}
.badge.pending{background:#FFF1CC;color:var(--warn)}
.badge.failed,.badge.expired,.badge.cancel,.badge.deny{background:#FCE3E0;color:var(--bad)}

dialog{border:0;border-radius:22px;background:var(--white);color:var(--ink);padding:26px;width:min(400px,92vw);box-shadow:0 30px 80px rgba(0,0,0,.3)}
dialog::backdrop{background:rgba(10,30,18,.55)}
dialog h2{margin:0 0 4px;font-size:20px;font-weight:800}
.qr{display:grid;place-items:center;background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px;min-height:240px;margin:14px 0}
.qr img{max-width:100%;height:auto}
.state{font-weight:700;margin:6px 0}
.pill.clickable{cursor:pointer;border:1.5px solid #F0D28A;background:#FFFDF7;text-align:left;transition:border-color .15s,transform .1s}
.pill.clickable:hover{border-color:var(--green);transform:translateY(-1px)}
.qris-result{display:flex;flex-direction:column;align-items:center;text-align:center;gap:8px;padding:24px 16px;border-radius:16px;margin:14px 0;border:1.5px solid var(--line)}
.qris-result.ok{background:var(--mint-l);border-color:var(--green);color:var(--green-d)}
.qris-result.bad{background:#FCE3E0;border-color:var(--bad);color:var(--bad)}
.qris-result .ico{width:48px;height:48px;border-radius:50%;display:grid;place-items:center;font-size:24px;font-weight:800;color:#fff}
.qris-result.ok .ico{background:var(--green)}
.qris-result.bad .ico{background:var(--bad)}
.qris-result b{font-size:18px}
.qris-result small{color:var(--muted);font-size:13px}
.fgrid{display:grid;gap:12px;margin:14px 0}
.fgrid label{display:flex;flex-direction:column;gap:5px;font-size:12px;font-weight:600;color:var(--muted)}
.fgrid input{border:1.5px solid var(--line);border-radius:12px;padding:11px 12px;outline:0}
.fgrid input:focus{border-color:var(--green)}
.actions{display:flex;gap:10px;justify-content:flex-end}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:var(--ink);color:#fff;padding:12px 20px;border-radius:12px;font-weight:600;max-width:90vw;z-index:50}
.toast.err{background:var(--bad)}

@media (max-width:1100px){
  .app,.app.wide{grid-template-columns:1fr;height:auto;border-radius:22px}
  body{padding:8px}
  .side{flex-direction:row;flex-wrap:wrap;align-items:center;padding:12px}
  .brand{padding:0 8px 0 4px}.side .foot{display:none}
  .nav{padding:10px 12px}
  .center{overflow:visible}
  .right{border-left:0;border-top:1px solid var(--line);overflow:visible}
}
</style>
@endverbatim
</head>
<body>
@verbatim
<div class="app" id="app">
  <aside class="side" aria-label="Menu utama">
    <div class="brand"><div class="logo">K</div>Kasir</div>
    <button class="nav" data-view="menu" aria-current="page">
      <svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h10"/></svg>Menu
    </button>
    <button class="nav" data-view="riwayat">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>Riwayat transaksi
      <span class="nav-badge hidden" id="pendingBadge">0</span>
    </button>
    <button class="nav" data-view="buku">
      <svg viewBox="0 0 24 24"><path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M9 9h6M9 13h6"/></svg>Buku besar
    </button>
    <button class="nav" data-view="rekon">
      <svg viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h4M8 16l2 2 4-4"/></svg>Rekonsiliasi harian
    </button>
    <div class="foot">Pembayaran: tunai dan QRIS</div>
  </aside>

  <!-- MENU -->
  <section class="center" id="view-menu">
    <div class="top">
      <label class="search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input id="search" type="search" placeholder="Cari produk" aria-label="Cari produk">
      </label>
      <button class="ibtn" id="addOpen"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Produk</button>
      <button class="ibtn" id="manageBtn" aria-pressed="false"><svg viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4z"/></svg>Kelola</button>
    </div>
    <div class="chips hidden" id="chips"></div>
    <div class="grid" id="grid"></div>
  </section>

  <!-- RIWAYAT TRANSAKSI -->
  <section class="center hidden" id="view-riwayat">
    <div><h1>Riwayat transaksi</h1><p class="sub">Daftar pesanan tunai dan QRIS. Transaksi pending dapat dilanjutkan pembayarannya.</p></div>
    <div class="row">
      <label>Status
        <select id="oStatus">
          <option value="">Semua status</option>
          <option value="pending">Pending</option>
          <option value="paid">Paid</option>
          <option value="expired">Expired</option>
          <option value="failed">Failed</option>
        </select>
      </label>
      <label>Metode
        <select id="oMethod">
          <option value="">Semua metode</option>
          <option value="cash">Tunai</option>
          <option value="qris">QRIS</option>
        </select>
      </label>
      <button class="btn" id="oReload">Muat ulang</button>
    </div>
    <div id="orderTable"></div>
  </section>

  <!-- BUKU BESAR -->
  <section class="center hidden" id="view-buku">
    <div><h1>Buku besar</h1><p class="sub">Semua jurnal dari pembayaran tunai dan QRIS.</p></div>
    <div class="row">
      <label>Tanggal<input id="jDate" type="date"></label>
      <button class="btn" id="jClear">Semua tanggal</button>
      <button class="btn" id="jReload">Muat ulang</button>
    </div>
    <div id="journalTable"></div>
  </section>

  <!-- REKON -->
  <section class="center hidden" id="view-rekon">
    <div><h1>Rekonsiliasi harian</h1><p class="sub">Cocokkan penjualan hari itu dengan kas tunai dan saldo QRIS.</p></div>
    <div class="row">
      <label>Tanggal<input id="rDate" type="date"></label>
      <button class="btn" id="rShow">Lihat</button>
      <button class="btn primary" id="rGen">Buat rekonsiliasi</button>
    </div>
    <div id="reconBox"></div>
  </section>

  <!-- PANEL PESANAN -->
  <aside class="right" id="panel" aria-label="Pesanan">
    <div class="rhead"><h2>Pesanan baru</h2><p id="today"></p></div>
    <div class="seg" role="group" aria-label="Jenis pesanan">
      <button id="tDine" aria-pressed="true">Dine in</button>
      <button id="tTake" aria-pressed="false">Take away</button>
    </div>
    <div class="lines" id="lines"></div>
    <div class="sum num">
      <div><span>Subtotal</span><span id="sSub">Rp0</span></div>
      <div><span id="taxLabel">Pajak</span><span id="sTax">Rp0</span></div>
      <div class="total"><span>Total</span><span id="sTotal">Rp0</span></div>
    </div>
    <div class="paygrid" role="group" aria-label="Cara bayar">
      <button class="paybtn" id="mCash" aria-pressed="true"><span class="box">
        <svg viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 9.5v.01M17.5 14.5v.01"/></svg></span>Tunai</button>
      <button class="paybtn" id="mQris" aria-pressed="false"><span class="box">
        <svg viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2v6h-4M14 18v2"/></svg></span>QRIS</button>
    </div>
    <div class="cashbox" id="cashBox">
      <label>Uang diterima<input id="cashIn" type="number" min="0" inputmode="numeric" placeholder="0"></label>
      <div class="change num"><span>Kembalian</span><span id="change">Rp0</span></div>
    </div>
    <button class="place" id="placeBtn" disabled>Buat pesanan</button>
  </aside>
</div>

<dialog id="qrisDlg">
  <h2>Bayar dengan QRIS</h2>
  <div class="num" id="qrisTotal" style="font-weight:700"></div>
  <div id="qrisOrderCode" style="font-size:12px;color:var(--muted);margin-top:2px"></div>
  <div class="qr" id="qrBox"></div>
  <div class="qris-result hidden" id="qrisResult"></div>
  <div class="state" id="qrisState">Menunggu pembayaran…</div>
  <div class="actions" style="margin-top:12px">
    <button id="qrisCheck" type="button" class="btn">Cek status</button>
    <a id="qrisLink" class="btn hidden" target="_blank" rel="noopener" style="text-decoration:none">Buka halaman bayar</a>
    <button id="qrisClose" type="button" class="btn primary">Tutup</button>
  </div>
</dialog>

<dialog id="addDlg">
  <h2>Tambah produk</h2>
  <form id="addForm">
    <div class="fgrid">
      <label>Nama produk<input name="name" required></label>
      <label>Harga (Rp)<input name="price" type="number" min="0" required></label>
    </div>
    <div class="actions">
      <button type="button" class="btn" id="addCancel">Batal</button>
      <button type="submit" class="btn primary">Simpan produk</button>
    </div>
  </form>
</dialog>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
/* ===== Pengaturan: sesuaikan di sini kalau nama field API berbeda ===== */
const CONFIG = {
  api: '/api',
  taxRate: 0.11,
  productFields: { name: 'name', price: 'price', stock: 'stock' },
  order: { method: 'payment_method', type: 'order_type', items: 'items', productId: 'product_id', qty: 'qty', cashReceived: 'cash_received' },
  methodValues: { cash: 'cash', qris: 'qris' },
  typeValues: { dine: 'dine_in', take: 'take_away' },
  paidStatuses: ['paid', 'settlement', 'capture'],
  failedStatuses: ['expired', 'failed', 'cancel', 'deny']
};

/* ===== Util ===== */
const $ = s => document.querySelector(s);
const rp = n => new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(n)||0).replace(/\s/g,'');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const todayStr = () => { const d = new Date(); return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'); };
let toastTimer;
function toast(msg, err){
  document.querySelectorAll('.toast').forEach(t=>t.remove());
  const t = document.createElement('div'); t.className = 'toast'+(err?' err':''); t.setAttribute('role','status'); t.textContent = msg;
  document.body.appendChild(t); clearTimeout(toastTimer); toastTimer = setTimeout(()=>t.remove(), err?6000:3200);
}
async function api(path, opts = {}){
  const res = await fetch(CONFIG.api + path, {
    method: opts.method || 'GET',
    headers: { 'Accept':'application/json', 'Content-Type':'application/json' },
    body: opts.body ? JSON.stringify(opts.body) : undefined
  });
  let data = null; try { data = await res.json(); } catch(e){}
  if (!res.ok){
    let m = (data && data.message) || ('Permintaan gagal (' + res.status + ')');
    if (data && data.errors){
      const detail = Object.values(data.errors).flat().join(' ');
      if (!m.includes(detail)) m += ': ' + detail;
    }
    throw new Error(m);
  }
  return data;
}
const asList = d => Array.isArray(d) ? d : Array.isArray(d?.data) ? d.data : Array.isArray(d?.data?.data) ? d.data.data : Array.isArray(d?.items) ? d.items : [];
function walk(o, cb, path = []){ if (o && typeof o === 'object') for (const k of Object.keys(o)){ cb(k, o[k], path, o); walk(o[k], cb, path.concat(k)); } }

/* ===== Tabel generik ===== */
const LABELS = {
  id:'ID', order_code:'Kode order', order_id:'Order', payment_method:'Metode', order_type:'Jenis', subtotal:'Subtotal', tax_amount:'Pajak',
  total_amount:'Total', status:'Status', paid_at:'Dibayar', created_at:'Dibuat', updated_at:'Diubah', name:'Nama',
  price:'Harga', stock:'Stok', date:'Tanggal', description:'Keterangan', debit:'Debit', credit:'Kredit',
  account:'Akun', account_code:'Kode akun', account_name:'Nama akun', reference_type:'Jenis referensi',
  reference_id:'Referensi', entry_date:'Tanggal', recon_date:'Tanggal', business_date:'Tanggal'
};
const MONEY = /amount|total|price|harga|cash|qris|balance|saldo|debit|credit|kredit|diff|selisih|expected|actual|subtotal|tax|sales|penjualan|fee/i;
const label = k => LABELS[k] || k.replace(/_/g,' ').replace(/^./, c=>c.toUpperCase());
const isNumCol = k => MONEY.test(k) && !/_id$|^id$|code/.test(k);
function cell(k, v){
  if (v === null || v === undefined || v === '') return '–';
  if (typeof v === 'object') return esc(Array.isArray(v) ? v.map(x=>typeof x==='object'?JSON.stringify(x):x).join(', ') : JSON.stringify(v));
  if (k === 'status' || k.endsWith('_status')) return '<span class="badge '+esc(String(v).toLowerCase())+'">'+esc(v)+'</span>';
  if (isNumCol(k) && !isNaN(Number(v))) return rp(v);
  if (/_at$|^date$|_date$/.test(k) && /^\d{4}-\d{2}-\d{2}/.test(String(v))) return esc(String(v).replace('T',' ').slice(0, String(v).length>10?16:10));
  return esc(v);
}
function table(rows, empty){
  if (!rows.length) return '<div class="table-wrap"><div class="msg">'+(empty||'Belum ada data.')+'</div></div>';
  const keys = [...new Set(rows.flatMap(r => Object.keys(r)))].filter(k => !/^(deleted_at|payload)$/.test(k));
  return '<div class="table-wrap"><table><thead><tr>'+keys.map(k=>'<th class="'+(isNumCol(k)?'r':'')+'">'+esc(label(k))+'</th>').join('')+'</tr></thead><tbody>'+
    rows.map(r=>'<tr>'+keys.map(k=>'<td class="num '+(isNumCol(k)?'r':'')+'">'+cell(k, r[k])+'</td>').join('')+'</tr>').join('')+'</tbody></table></div>';
}

/* ===== Navigasi ===== */
document.querySelectorAll('.nav').forEach(b => b.addEventListener('click', () => setView(b.dataset.view)));
function setView(v){
  document.querySelectorAll('.nav').forEach(b => b.dataset.view === v ? b.setAttribute('aria-current','page') : b.removeAttribute('aria-current'));
  ['menu','riwayat','buku','rekon'].forEach(x => $('#view-'+x).classList.toggle('hidden', x !== v));
  $('#panel').classList.toggle('hidden', v !== 'menu');
  $('#app').classList.toggle('wide', v !== 'menu');
  if (v === 'menu'){ loadProducts(); loadRecent(); }
  if (v === 'riwayat') loadOrders();
  if (v === 'buku') loadJournals();
  if (v === 'rekon') loadRecon();
}

/* ===== Produk ===== */
const F = CONFIG.productFields;
let products = [], manage = false, cat = '';
const pName = p => String(p[F.name] ?? ''), pPrice = p => Number(p[F.price]) || 0, pStock = p => p[F.stock];
const pCat = p => { const c = p.category ?? p.category_name ?? p.category?.name; return c ? String(c) : ''; };
const initials = s => s.trim().split(/\s+/).slice(0,2).map(w => w[0] || '').join('').toUpperCase() || '?';

async function loadProducts(){
  try { products = asList(await api('/products')); } catch(e){ toast(e.message, true); products = []; }
  renderChips(); renderGrid(); renderCart();
}
function renderChips(){
  const cats = [...new Set(products.map(pCat).filter(Boolean))];
  $('#chips').classList.toggle('hidden', !cats.length);
  if (cat && !cats.includes(cat)) cat = '';
  $('#chips').innerHTML = cats.length ? ['', ...cats].map(c =>
    '<button class="chip" data-cat="'+esc(c)+'" aria-pressed="'+(c===cat)+'">'+esc(c || 'Semua')+'<small>'+(c ? products.filter(p=>pCat(p)===c).length : products.length)+' produk</small></button>').join('') : '';
}
$('#chips').addEventListener('click', e => { const b = e.target.closest('.chip'); if (b){ cat = b.dataset.cat; renderChips(); renderGrid(); } });

function renderGrid(){
  const q = $('#search').value.trim().toLowerCase();
  const list = products.filter(p => pName(p).toLowerCase().includes(q) && (!cat || pCat(p) === cat));
  $('#grid').innerHTML = list.length ? list.map(p => {
    const id = String(p.id), qty = cart.get(id) || 0, st = pStock(p), has = st !== undefined && st !== null, out = has && Number(st) <= 0;
    const act = manage ? '<button class="delbtn" data-del="'+id+'">Hapus produk</button>'
      : qty ? '<div class="stepper"><button class="minus" data-dec="'+id+'" aria-label="Kurangi">−</button><b class="num">'+qty+'</b><button data-inc="'+id+'" aria-label="Tambah">+</button></div>'
      : '<button class="addbtn" data-inc="'+id+'" '+(out?'disabled':'')+'>'+(out?'Stok habis':'Tambah')+'</button>';
    return '<div class="pcard'+(qty?' on':'')+'"><div class="tile">'+esc(initials(pName(p)))+'</div><div class="pname">'+esc(pName(p))+'</div>'+
      '<div class="pmeta"><span class="pprice num">'+rp(pPrice(p))+'</span>'+(has?'<span class="stock'+(Number(st)<=5?' low':'')+'">Stok '+esc(st)+'</span>':'')+'</div>'+act+'</div>';
  }).join('') : '<div class="msg" style="grid-column:1/-1">Belum ada produk. Tekan “Produk” untuk menambah.</div>';
}
$('#search').addEventListener('input', renderGrid);
$('#grid').addEventListener('click', async e => {
  const inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]'), del = e.target.closest('[data-del]');
  if (inc) addToCart(inc.dataset.inc);
  if (dec) changeQty(dec.dataset.dec, -1);
  if (del){
    const p = products.find(x => String(x.id) === del.dataset.del);
    if (!confirm('Hapus "'+(p ? pName(p) : 'produk ini')+'"?')) return;
    try { await api('/products/'+del.dataset.del, {method:'DELETE'}); cart.delete(del.dataset.del); toast('Produk dihapus'); loadProducts(); }
    catch(err){ toast(err.message, true); }
  }
});
$('#manageBtn').onclick = () => { manage = !manage; $('#manageBtn').setAttribute('aria-pressed', manage); renderGrid(); };
$('#addOpen').onclick = () => $('#addDlg').showModal();
$('#addCancel').onclick = () => $('#addDlg').close();
$('#addForm').addEventListener('submit', async e => {
  e.preventDefault();
  const f = new FormData(e.target);
  const name = f.get('name').trim();
  // SKU otomatis, contoh: "Es Gula" -> ESGU-7K2QX
  const prefix = name.split(/\s+/).slice(0,2).map(w => w.slice(0,2)).join('').toUpperCase();
  const sku = prefix + '-' + Math.random().toString(36).slice(2,7).toUpperCase().padEnd(5,'0');
  const body = { sku, [F.name]: name, [F.price]: Number(f.get('price')) };
  try { await api('/products', {method:'POST', body}); toast('Produk ditambahkan'); e.target.reset(); $('#addDlg').close(); loadProducts(); }
  catch(err){ toast(err.message, true); }
});

/* ===== Pesanan ===== */
const cart = new Map();
let method = 'cash', otype = 'dine';
function addToCart(id){
  const p = products.find(x => String(x.id) === String(id)); if (!p) return;
  const cur = cart.get(String(id)) || 0, st = pStock(p);
  if (st !== undefined && st !== null && cur + 1 > Number(st)) return toast('Stok '+pName(p)+' hanya '+st, true);
  cart.set(String(id), cur + 1); renderGrid(); renderCart();
}
function changeQty(id, d){
  const q = (cart.get(String(id)) || 0) + d;
  q > 0 ? cart.set(String(id), q) : cart.delete(String(id));
  renderGrid(); renderCart();
}
function totals(){
  let sub = 0;
  for (const [id, q] of cart){ const p = products.find(x => String(x.id) === id); if (p) sub += pPrice(p) * q; }
  const tax = Math.round(sub * CONFIG.taxRate);
  return { sub, tax, total: sub + tax };
}
function renderCart(){
  const t = totals();
  $('#lines').innerHTML = cart.size ? [...cart].map(([id, q]) => {
    const p = products.find(x => String(x.id) === id); if (!p) return '';
    return '<div class="line"><b>'+esc(pName(p))+'</b><span class="lp num">'+rp(pPrice(p)*q)+'</span>'+
      '<div class="st"><button data-dec="'+id+'" aria-label="Kurangi">−</button><span class="num">'+q+' ×  '+rp(pPrice(p))+'</span><button data-inc="'+id+'" aria-label="Tambah">+</button></div></div>';
  }).join('') : '<div class="empty">Belum ada pesanan. Pilih produk di sebelah kiri.</div>';
  $('#taxLabel').textContent = 'Pajak '+Math.round(CONFIG.taxRate*100)+'%';
  $('#sSub').textContent = rp(t.sub); $('#sTax').textContent = rp(t.tax); $('#sTotal').textContent = rp(t.total);
  updatePay();
}
$('#lines').addEventListener('click', e => {
  const inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]');
  if (inc) addToCart(inc.dataset.inc);
  if (dec) changeQty(dec.dataset.dec, -1);
});
function setType(t){ otype = t; $('#tDine').setAttribute('aria-pressed', t==='dine'); $('#tTake').setAttribute('aria-pressed', t==='take'); }
$('#tDine').onclick = () => setType('dine'); $('#tTake').onclick = () => setType('take');
function setMethod(m){
  method = m; $('#mCash').setAttribute('aria-pressed', m==='cash'); $('#mQris').setAttribute('aria-pressed', m==='qris');
  $('#cashBox').classList.toggle('hidden', m !== 'cash'); updatePay();
}
$('#mCash').onclick = () => setMethod('cash'); $('#mQris').onclick = () => setMethod('qris');
$('#cashIn').addEventListener('input', updatePay);
function updatePay(){
  const t = totals(), cash = Number($('#cashIn').value) || 0;
  $('#change').textContent = rp(Math.max(cash - t.total, 0));
  $('#placeBtn').disabled = !cart.size || (method === 'cash' && cash < t.total);
  $('#placeBtn').textContent = method === 'cash' ? 'Terima tunai' : 'Buat QRIS';
}
$('#placeBtn').addEventListener('click', async () => {
  const O = CONFIG.order, t = totals(), cash = Number($('#cashIn').value) || 0;
  const body = {
    [O.method]: CONFIG.methodValues[method],
    [O.type]: CONFIG.typeValues[otype],
    [O.items]: [...cart].map(([id, q]) => ({ [O.productId]: Number(id), [O.qty]: q }))
  };
  if (method === 'cash') body[O.cashReceived] = cash;
  $('#placeBtn').disabled = true;
  try {
    const res = await api('/orders', { method:'POST', body });
    const change = cash - t.total;
    cart.clear(); $('#cashIn').value = ''; renderCart();
    if (method === 'cash'){ toast('Tunai diterima. Kembalian '+rp(Math.max(change,0))); }
    else openQris(res, t.total);
    loadProducts(); loadRecent();
  } catch(e){ toast(e.message, true); updatePay(); }
});

/* ===== Riwayat transaksi ===== */
let orders = [];
function updatePendingBadge(list){
  const cnt = list.filter(o => String(o.status || '').toLowerCase() === 'pending').length;
  const badge = $('#pendingBadge');
  badge.textContent = cnt;
  badge.classList.toggle('hidden', cnt === 0);
}
async function loadRecent(){
  try {
    orders = asList(await api('/orders'));
    updatePendingBadge(orders);
    if (!$('#view-riwayat').classList.contains('hidden')) renderOrders();
  } catch(e){}
}
async function loadOrders(){
  $('#orderTable').innerHTML = '<div class="table-wrap"><div class="msg">Memuat…</div></div>';
  try {
    orders = asList(await api('/orders'));
    updatePendingBadge(orders);
  } catch(e){ toast(e.message, true); orders = []; }
  renderOrders();
}
function renderOrders(){
  const st = $('#oStatus').value, mt = $('#oMethod').value;
  const rows = orders.filter(o => {
    const s = String(o.status || '').toLowerCase(), m = String(o.payment_method || '').toLowerCase();
    return (!st || s === st) && (!mt || m === mt);
  });
  if (!rows.length){
    $('#orderTable').innerHTML = '<div class="table-wrap"><div class="msg">Belum ada transaksi yang sesuai filter.</div></div>';
    return;
  }
  $('#orderTable').innerHTML = '<div class="table-wrap"><table><thead><tr>'+
    '<th>Kode order</th><th>Metode</th><th class="r">Subtotal</th><th class="r">Pajak</th><th class="r">Total</th><th>Status</th><th>Dibuat</th><th>Aksi</th>'+
    '</tr></thead><tbody>'+
    rows.map(o => {
      const s = String(o.status || '').toLowerCase(), m = String(o.payment_method || '').toLowerCase();
      const action = s === 'pending' && m !== 'cash'
        ? '<button type="button" class="btn primary" style="padding:6px 12px;font-size:13px" data-order-id="'+esc(o.id)+'">Lanjutkan</button>'
        : '–';
      return '<tr>'+
        '<td class="num"><b>'+esc(o.order_code || ('#'+o.id))+'</b></td>'+
        '<td>'+esc(m.toUpperCase() || '–')+'</td>'+
        '<td class="num r">'+rp(o.subtotal)+'</td>'+
        '<td class="num r">'+rp(o.tax_amount)+'</td>'+
        '<td class="num r"><b>'+rp(o.total_amount)+'</b></td>'+
        '<td>'+cell('status', o.status)+'</td>'+
        '<td class="num">'+cell('created_at', o.created_at)+'</td>'+
        '<td>'+action+'</td>'+
        '</tr>';
    }).join('')+
    '</tbody></table></div>';
}
$('#oStatus').addEventListener('change', renderOrders);
$('#oMethod').addEventListener('change', renderOrders);
$('#oReload').addEventListener('click', loadOrders);
$('#orderTable').addEventListener('click', async e => {
  const b = e.target.closest('[data-order-id]'); if (!b) return;
  b.disabled = true;
  try {
    const res = await api('/orders/' + b.dataset.orderId + '?sync=1');
    const o = res?.data?.order || res?.order || res?.data || {};
    openQris(res, o.total_amount ?? 0, o.order_code ?? '');
  } catch(err){ toast(err.message, true); }
  finally { b.disabled = false; }
});

/* ===== QRIS ===== */
let pollTimer = null, activeQrisId = null, activeQrisTotal = 0, activeQrisCode = '';
function findOrderId(res){
  const hit = [res?.data?.order?.id, res?.order?.id, res?.data?.id, res?.id].find(v => v !== undefined && v !== null);
  if (hit !== undefined) return hit;
  let found; walk(res, (k, v) => { if (found === undefined && k === 'order_id' && v) found = v; }); return found;
}
function findOrderCode(res){
  return res?.data?.order?.order_code || res?.data?.order_code || res?.order?.order_code || res?.order_code || '';
}
function findPayment(res){
  const out = { img:null, str:null, link:null };
  walk(res, (k, v, path, parent) => {
    if (typeof v !== 'string') return;
    if (!out.img && /qr/i.test(k) && /^(https?:|data:image)/.test(v)) out.img = v;
    if (!out.img && parent && /qr/i.test(String(parent.name||'')) && /^https?:/.test(String(parent.url||''))) out.img = parent.url;
    if (!out.str && /qr_?string|qr_?content/i.test(k)) out.str = v;
    if (!out.link && /^(redirect_url|payment_url|snap_url|checkout_url)$/.test(k) && /^https?:/.test(v)) out.link = v;
  });
  return out;
}
function applyQrisStatus(s){
  const st = String(s || '').toLowerCase();
  const resBox = $('#qrisResult'), qrBox = $('#qrBox'), stateEl = $('#qrisState'), checkBtn = $('#qrisCheck'), linkBtn = $('#qrisLink'), closeBtn = $('#qrisClose');
  if (CONFIG.paidStatuses.includes(st)){
    clearInterval(pollTimer);
    qrBox.classList.add('hidden');
    linkBtn.classList.add('hidden');
    checkBtn.classList.add('hidden');
    resBox.className = 'qris-result ok';
    resBox.innerHTML = '<div class="ico">✓</div><b>Pembayaran Berhasil</b><div class="num" style="font-weight:700">'+rp(activeQrisTotal)+'</div><small>'+(activeQrisCode ? esc(activeQrisCode) + ' · ' : '')+'Status: '+esc(st)+'</small>';
    stateEl.textContent = '';
    closeBtn.textContent = 'Selesai';
    toast('Pembayaran QRIS berhasil!');
    loadRecent();
    return true;
  }
  if (CONFIG.failedStatuses.includes(st)){
    clearInterval(pollTimer);
    qrBox.classList.add('hidden');
    linkBtn.classList.add('hidden');
    checkBtn.classList.add('hidden');
    resBox.className = 'qris-result bad';
    const title = st === 'expired' ? 'QRIS Kedaluwarsa' : 'Pembayaran Gagal';
    resBox.innerHTML = '<div class="ico">✕</div><b>'+title+'</b><small>'+(activeQrisCode ? esc(activeQrisCode) + ' · ' : '')+'Status: '+esc(st)+'. Silakan buat pesanan baru.</small>';
    stateEl.textContent = '';
    closeBtn.textContent = 'Tutup';
    toast(title, true);
    loadRecent();
    return true;
  }
  return false;
}
function openQris(res, total, code){
  const pay = findPayment(res), id = findOrderId(res), box = $('#qrBox');
  const orderStatus = String(res?.data?.order?.status || res?.data?.status || res?.status || 'pending').toLowerCase();
  activeQrisId = id ?? null;
  activeQrisTotal = Number(total) || 0;
  activeQrisCode = code || findOrderCode(res);

  $('#qrisTotal').textContent = 'Total ' + rp(activeQrisTotal);
  $('#qrisOrderCode').textContent = activeQrisCode ? 'Kode: ' + activeQrisCode : '';
  $('#qrisResult').className = 'qris-result hidden';
  $('#qrisResult').innerHTML = '';
  $('#qrisState').textContent = 'Menunggu pembayaran…';
  $('#qrisState').style.color = '';
  $('#qrisClose').textContent = 'Tutup';
  $('#qrisCheck').classList.toggle('hidden', id === undefined || id === null);
  box.classList.remove('hidden');
  box.innerHTML = '';
  if (pay.img){ const i = new Image(); i.src = pay.img; i.alt = 'Kode QRIS'; box.appendChild(i); }
  else if (pay.str && window.QRCode){ new QRCode(box, { text: pay.str, width: 220, height: 220 }); }
  else box.innerHTML = '<div class="msg">Kode QR belum tersedia untuk transaksi ini.</div>';
  const a = $('#qrisLink'); a.classList.toggle('hidden', !pay.link || Boolean(pay.img || pay.str)); if (pay.link) a.href = pay.link;
  if (!$('#qrisDlg').open) $('#qrisDlg').showModal();
  if (applyQrisStatus(orderStatus)) return;
  if (id !== undefined && id !== null) startPoll(id);
}
async function checkQrisNow(id){
  if (id === undefined || id === null) return;
  const r = await api('/orders/' + id + '?sync=1');
  const o = r?.data?.order || r?.order || r?.data || r;
  return applyQrisStatus(o?.status);
}
function startPoll(id){
  clearInterval(pollTimer); let n = 0;
  pollTimer = setInterval(async () => {
    if (++n > 225){ clearInterval(pollTimer); return; }
    try { await checkQrisNow(id); } catch(e){}
  }, 4000);
}
$('#qrisCheck').onclick = async () => {
  if (!activeQrisId) return;
  const btn = $('#qrisCheck'); btn.disabled = true; btn.textContent = 'Mengecek…';
  try {
    const done = await checkQrisNow(activeQrisId);
    if (!done) toast('Pembayaran masih menunggu (pending).');
  } catch(e){ toast(e.message, true); }
  finally { btn.disabled = false; btn.textContent = 'Cek status'; }
};
$('#qrisClose').onclick = () => $('#qrisDlg').close();
$('#qrisDlg').addEventListener('close', () => { clearInterval(pollTimer); loadRecent(); });

/* ===== Buku besar ===== */
let journals = [];
async function loadJournals(){
  $('#journalTable').innerHTML = '<div class="table-wrap"><div class="msg">Memuat…</div></div>';
  try { journals = asList(await api('/journals')); } catch(e){ toast(e.message, true); journals = []; }
  renderJournals();
}
function renderJournals(){
  const d = $('#jDate').value, rows = d ? journals.filter(r => JSON.stringify(r).includes(d)) : journals;
  $('#journalTable').innerHTML = table(rows, d ? 'Tidak ada jurnal pada tanggal ini.' : 'Belum ada jurnal. Jurnal muncul setelah ada pembayaran.');
}
$('#jDate').addEventListener('change', renderJournals);
$('#jClear').onclick = () => { $('#jDate').value = ''; renderJournals(); };
$('#jReload').onclick = loadJournals;

/* ===== Rekonsiliasi ===== */
function renderRecon(data){
  let d = data?.data ?? data;
  if (Array.isArray(d)) d = d.length === 1 ? d[0] : d;
  if (!d || (Array.isArray(d) && !d.length) || (typeof d === 'object' && !Object.keys(d).length) || (typeof d === 'object' && 'summary' in d && !d.summary))
    return '<div class="card msg">Belum ada rekonsiliasi untuk tanggal ini. Tekan “Buat rekonsiliasi”.</div>';
  if (Array.isArray(d)) return table(d);
  const scalars = Object.entries(d).filter(([k, v]) => v === null || typeof v !== 'object');
  const nested = Object.entries(d).filter(([k, v]) => v && typeof v === 'object');
  let h = '<div class="kv">' + scalars.map(([k, v]) => '<div><small>'+esc(label(k))+'</small><b class="num">'+cell(k, v)+'</b></div>').join('') + '</div>';
  for (const [k, v] of nested) h += '<h3 style="margin:22px 0 8px">'+esc(label(k))+'</h3>' + (Array.isArray(v) ? table(v) : table([v]));
  return h;
}
async function loadRecon(){
  const d = $('#rDate').value || todayStr();
  $('#reconBox').innerHTML = '<div class="card msg">Memuat…</div>';
  try { $('#reconBox').innerHTML = renderRecon(await api('/reconciliations?date=' + encodeURIComponent(d))); }
  catch(e){ $('#reconBox').innerHTML = '<div class="card msg">'+esc(e.message)+'</div>'; }
}
$('#rShow').onclick = loadRecon;
$('#rGen').onclick = async () => {
  try { await api('/reconciliations/generate', { method:'POST', body:{ date: $('#rDate').value || todayStr() } }); toast('Rekonsiliasi dibuat'); loadRecon(); }
  catch(e){ toast(e.message, true); }
};

/* ===== Mulai ===== */
$('#rDate').value = todayStr();
$('#today').textContent = new Date().toLocaleDateString('id-ID', { weekday:'long', day:'numeric', month:'long', year:'numeric' });
setMethod('cash');
loadProducts(); loadRecent();
</script>
@endverbatim
</body>
</html>