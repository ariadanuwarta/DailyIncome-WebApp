<?php require __DIR__ . '/auth.php'; require_login_page(); header('Cache-Control: no-store'); $bulanIni = date('Y-m'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f172a">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="DailyIncome">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="manifest.json" crossorigin="use-credentials">
<link rel="icon" type="image/png" href="icons/favicon-64.png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<title>DailyIncome</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body class="text-slate-200">
<div class="bg-orb o1"></div><div class="bg-orb o2"></div>

<aside class="sidebar glass">
  <div class="brand"><img class="logo-img" src="assets/logo-d.png" alt="" width="44" height="42"><div class="brand-text"><b>DailyIncome</b><small>BOS Service</small></div></div>
  <nav>
    <a href="#dashboard" data-view="dashboard"><span>◧</span><em>Dashboard</em></a>
    <a href="#transaksi" data-view="transaksi"><span>☰</span><em>Transaksi</em></a>
    <a href="#pengeluaran" data-view="pengeluaran"><span>⊖</span><em>Pengeluaran</em></a>
    <a href="#laporan" data-view="laporan"><span>◔</span><em>Laporan</em></a>
    <a href="#pengaturan" data-view="pengaturan"><span>⚙</span><em>Pengaturan</em></a>
    <a href="logout.php" id="logout"><span>⎋</span><em>Keluar</em></a>
  </nav>
</aside>

<main>
<!-- DASHBOARD -->
<section id="v-dashboard" class="view">
  <header class="mb-6"><h1 class="text-2xl md:text-3xl font-bold">Ringkasan <span id="bulanLabel"></span></h1><p class="text-slate-400 text-sm">Pemasukan, pengeluaran, dan laba bersih bulan ini.</p></header>

  <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 md:gap-4 mb-3 md:mb-4">
    <div class="glass stat"><p>Total Omzet</p><h3 class="mono" id="sOmzet">Rp 0</h3></div>
    <div class="glass stat"><p>Modal Barang</p><h3 class="mono" id="sModal">Rp 0</h3></div>
    <div class="glass stat"><p>Pengeluaran</p><h3 class="mono" id="sEx">Rp 0</h3></div>
    <div class="glass stat main"><p>Laba Bersih</p><h3 class="mono" id="sLaba">Rp 0</h3><small id="sMargin" class="mono text-slate-400"></small></div>
  </div>
  <div class="grid grid-cols-3 gap-3 md:gap-4 mb-6">
    <div class="glass stat sm"><p>Transaksi</p><h3 class="mono" id="sCount">0</h3></div>
    <div class="glass stat sm"><p>Rata-rata Omzet Harian</p><h3 class="mono" id="sAvg">Rp 0</h3></div>
    <div class="glass stat sm"><p>Hari Paling Cuan</p><h3 class="mono" id="sBest">-</h3><small id="sBestVal" class="mono text-slate-400"></small></div>
  </div>

  <div class="grid lg:grid-cols-5 gap-4">
    <form id="form" class="glass p-5 lg:col-span-2 space-y-4" autocomplete="off">
      <h2 class="font-semibold text-lg">Catat pemasukan</h2>
      <label>Tanggal<input type="date" id="fTanggal" class="field" required></label>
      <label>Tindakan<input list="dlTindakan" id="fTindakan" class="field" placeholder="mis. Ganti LCD iPhone 11" required><datalist id="dlTindakan"></datalist></label>
      <label>Kategori
        <select id="fKategori" class="field">
          <option value="Service">Service</option><option value="Sparepart">Jual Sparepart</option><option value="Jual HP">Jual HP</option>
        </select></label>
      <div class="grid grid-cols-2 gap-3">
        <label>Pemasukan<input type="text" inputmode="numeric" id="fUang" class="field mono money" placeholder="Rp 0" required></label>
        <label>Modal <span class="text-slate-500">(opsional)</span><input type="text" inputmode="numeric" id="fModal" class="field mono money" placeholder="Rp 0"></label>
      </div>
      <p id="fUntung" class="untung hidden"></p>
      <label>Catatan <span class="text-slate-500">(opsional)</span><input type="text" id="fCatatan" class="field" maxlength="255"></label>
      <button class="btn-grad" id="btnSave"><span class="lbl">Simpan transaksi</span><span class="spin"></span></button>
    </form>

    <div class="lg:col-span-3 grid gap-4">
      <div class="glass p-5"><h2 class="font-semibold mb-3">Pemasukan &amp; pengeluaran 7 hari terakhir</h2><div class="h-56"><canvas id="cBar"></canvas></div></div>
      <div class="glass p-5"><h2 class="font-semibold mb-3">Komposisi kategori bulan ini</h2><div class="h-56"><canvas id="cDonut"></canvas></div></div>
    </div>
  </div>
</section>

<!-- TRANSAKSI -->
<section id="v-transaksi" class="view hidden">
  <header class="mb-6"><h1 class="text-2xl md:text-3xl font-bold">Transaksi</h1></header>
  <div class="glass p-4 md:p-5">
    <div class="flex flex-col md:flex-row gap-3 mb-4">
      <input id="tSearch" class="field md:flex-1" placeholder="Cari tindakan atau catatan…">
      <select id="tKat" class="field md:w-48"><option value="">Semua kategori</option><option>Service</option><option>Sparepart</option><option>Jual HP</option></select>
      <button id="tSort" class="btn-ghost">Terbaru ↓</button>
    </div>
    <div class="overflow-x-auto"><table class="tbl wide"><thead><tr><th>Tgl</th><th>Tindakan</th><th>Kategori</th><th class="text-right">Pemasukan</th><th class="text-right">Modal</th><th class="text-right">Untung</th><th></th></tr></thead><tbody id="tBody"></tbody></table></div>
    <div id="pager" class="flex flex-wrap items-center justify-between gap-3 mt-4 text-sm text-slate-400"></div>
  </div>
</section>

<!-- PENGELUARAN -->
<section id="v-pengeluaran" class="view hidden">
  <header class="mb-6"><h1 class="text-2xl md:text-3xl font-bold">Pengeluaran</h1><p class="text-slate-400 text-sm">Listrik, sewa, gaji, dan belanja stok sparepart.</p></header>
  <div class="grid lg:grid-cols-5 gap-4">
    <form id="exForm" class="glass p-5 lg:col-span-2 space-y-4 self-start" autocomplete="off">
      <h2 class="font-semibold text-lg">Catat pengeluaran</h2>
      <label>Tanggal<input type="date" id="eTanggal" class="field" required></label>
      <label>Kategori
        <select id="eKategori" class="field">
          <option>Beli Sparepart</option><option>Listrik</option><option>Sewa</option><option>Gaji</option><option>Lainnya</option>
        </select></label>
      <label>Keterangan<input type="text" id="eKet" class="field" maxlength="255" placeholder="mis. Stok LCD iPhone 11 x3" required></label>
      <label>Jumlah<input type="text" inputmode="numeric" id="eJumlah" class="field mono money" placeholder="Rp 0" required></label>
      <p class="hint">Jika transaksi sudah diisi <b>Modal</b>, jangan catat belanja sparepart yang sama di sini, supaya tidak terhitung dua kali. Pakai “Beli Sparepart” hanya untuk stok yang belum terjual.</p>
      <button class="btn-grad" id="btnEx"><span class="lbl">Simpan pengeluaran</span><span class="spin"></span></button>
    </form>
    <div class="glass p-4 md:p-5 lg:col-span-3">
      <div class="flex flex-col sm:flex-row gap-3 mb-4">
        <input type="month" id="xBulan" class="field sm:w-48" value="<?= $bulanIni ?>">
        <select id="xKat" class="field sm:flex-1"><option value="">Semua kategori</option><option>Beli Sparepart</option><option>Listrik</option><option>Sewa</option><option>Gaji</option><option>Lainnya</option></select>
      </div>
      <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Tgl</th><th>Keterangan</th><th>Kategori</th><th class="text-right">Jumlah</th><th></th></tr></thead><tbody id="xBody"></tbody></table></div>
      <div id="xTotal" class="mt-4 text-sm text-slate-400"></div>
    </div>
  </div>
</section>

<!-- LAPORAN -->
<section id="v-laporan" class="view hidden">
  <header class="mb-6 flex flex-wrap items-end justify-between gap-3 no-print">
    <h1 class="text-2xl md:text-3xl font-bold">Laporan Bulanan</h1>
    <div class="flex flex-wrap gap-2">
      <input type="month" id="rBulan" class="field" value="<?= $bulanIni ?>">
      <button id="rCsv" class="btn-ghost">Export CSV</button>
      <button id="rPrint" class="btn-grad small">Print</button>
    </div>
  </header>
  <div id="printArea" class="glass p-5 md:p-6">
    <div class="mb-4"><h2 class="text-xl font-bold">DailyIncome · BOS Service</h2><p class="text-slate-400 text-sm">Laporan laba rugi <span id="rTitle"></span></p></div>
    <div id="rSummary" class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5"></div>
    <h3 class="font-semibold mb-2">Pemasukan</h3>
    <div class="overflow-x-auto mb-6"><table class="tbl wide"><thead><tr><th>Tanggal</th><th>Tindakan</th><th>Kategori</th><th class="text-right">Pemasukan</th><th class="text-right">Modal</th><th class="text-right">Untung</th></tr></thead><tbody id="rBody"></tbody></table></div>
    <h3 class="font-semibold mb-2">Pengeluaran</h3>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th class="text-right">Jumlah</th></tr></thead><tbody id="rExBody"></tbody></table></div>
  </div>
</section>

<!-- PENGATURAN -->
<section id="v-pengaturan" class="view hidden">
  <header class="mb-6"><h1 class="text-2xl md:text-3xl font-bold">Pengaturan</h1></header>
  <div class="grid lg:grid-cols-2 gap-4">
    <div class="glass p-5 space-y-4 self-start">
      <div><h2 class="font-semibold text-lg">Backup data</h2><p class="text-slate-400 text-sm mt-1">Simpan seluruh transaksi dan pengeluaran ke satu file. Disarankan backup rutin, mis. seminggu sekali.</p></div>
      <button id="bExport" class="btn-grad"><span class="lbl">Download backup</span><span class="spin"></span></button>
      <div class="divider"></div>
      <div>
        <h3 class="font-semibold">Pulihkan dari backup</h3>
        <p class="text-slate-400 text-sm mt-1">Semua data yang ada sekarang akan <b class="text-slate-200">diganti</b> dengan isi file backup.</p>
      </div>
      <input type="file" id="bFile" accept=".json,application/json" class="field file">
      <button id="bImport" class="btn-ghost w-full"><span class="lbl">Pulihkan data</span><span class="spin"></span></button>
    </div>

    <form id="pwForm" class="glass p-5 space-y-4 self-start" autocomplete="off">
      <div><h2 class="font-semibold text-lg">Ganti password</h2><p class="text-slate-400 text-sm mt-1">Minimal 8 karakter. Setelah diganti, password di <code>config.php</code> tidak dipakai lagi.</p></div>
      <label>Password saat ini<input type="password" id="pCur" class="field" autocomplete="current-password" required></label>
      <label>Password baru<input type="password" id="pNew" class="field" autocomplete="new-password" minlength="8" required></label>
      <label>Ulangi password baru<input type="password" id="pNew2" class="field" autocomplete="new-password" minlength="8" required></label>
      <button class="btn-grad" id="btnPw"><span class="lbl">Simpan password</span><span class="spin"></span></button>
    </form>
  </div>
</section>
</main>

<!-- EDIT TRANSAKSI -->
<dialog id="dlgTx" class="glass modal">
  <form id="editTx" class="space-y-4" autocomplete="off">
    <h2 class="font-semibold text-lg">Edit transaksi</h2>
    <label>Tanggal<input type="date" id="mTanggal" class="field" required></label>
    <label>Tindakan<input list="dlTindakan" id="mTindakan" class="field" required></label>
    <label>Kategori
      <select id="mKategori" class="field"><option value="Service">Service</option><option value="Sparepart">Jual Sparepart</option><option value="Jual HP">Jual HP</option></select></label>
    <div class="grid grid-cols-2 gap-3">
      <label>Pemasukan<input type="text" inputmode="numeric" id="mUang" class="field mono money" required></label>
      <label>Modal<input type="text" inputmode="numeric" id="mModal" class="field mono money"></label>
    </div>
    <p id="mUntung" class="untung hidden"></p>
    <label>Catatan<input type="text" id="mCatatan" class="field" maxlength="255"></label>
    <div class="flex gap-2 pt-1">
      <button type="button" class="btn-ghost flex-1" data-close>Batal</button>
      <button class="btn-grad flex-1" id="btnMTx"><span class="lbl">Simpan perubahan</span><span class="spin"></span></button>
    </div>
  </form>
</dialog>

<!-- EDIT PENGELUARAN -->
<dialog id="dlgEx" class="glass modal">
  <form id="editEx" class="space-y-4" autocomplete="off">
    <h2 class="font-semibold text-lg">Edit pengeluaran</h2>
    <label>Tanggal<input type="date" id="nTanggal" class="field" required></label>
    <label>Kategori
      <select id="nKategori" class="field"><option>Beli Sparepart</option><option>Listrik</option><option>Sewa</option><option>Gaji</option><option>Lainnya</option></select></label>
    <label>Keterangan<input type="text" id="nKet" class="field" maxlength="255" required></label>
    <label>Jumlah<input type="text" inputmode="numeric" id="nJumlah" class="field mono money" required></label>
    <div class="flex gap-2 pt-1">
      <button type="button" class="btn-ghost flex-1" data-close>Batal</button>
      <button class="btn-grad flex-1" id="btnMEx"><span class="lbl">Simpan perubahan</span><span class="spin"></span></button>
    </div>
  </form>
</dialog>

<div id="toast"></div>
<script src="assets/script.js?v=<?= filemtime(__DIR__ . '/assets/script.js') ?>"></script>
<script>if('serviceWorker' in navigator)addEventListener('load',()=>navigator.serviceWorker.register('sw.js?v=4').catch(()=>{}));</script>
</body>
</html>
