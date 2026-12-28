<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['tambah'])) {
    $kode     = mysqli_real_escape_string($koneksi, $_POST['kode_aset']);
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_aset']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $merek    = mysqli_real_escape_string($koneksi, $_POST['merek_model']);
    $seri     = mysqli_real_escape_string($koneksi, $_POST['no_seri']);
    $tgl      = mysqli_real_escape_string($koneksi, $_POST['tgl_perolehan']);
    $harga    = (int)$_POST['harga_perolehan'];
    $lokasi   = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $pj       = mysqli_real_escape_string($koneksi, $_POST['penanggung_jawab']);
    $kondisi  = mysqli_real_escape_string($koneksi, $_POST['kondisi']);
    $catatan  = mysqli_real_escape_string($koneksi, $_POST['catatan']);

    mysqli_query($koneksi, "INSERT INTO aset VALUES ('$kode','$nama','$kategori','$merek','$seri','$tgl',$harga,'$lokasi','$pj','$kondisi','$catatan')");
    header("Location: index.php?pesan=ditambah");
    exit;
}

if (isset($_POST['edit'])) {
    $kode     = mysqli_real_escape_string($koneksi, $_POST['kode_aset']);
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama_aset']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $merek    = mysqli_real_escape_string($koneksi, $_POST['merek_model']);
    $seri     = mysqli_real_escape_string($koneksi, $_POST['no_seri']);
    $tgl      = mysqli_real_escape_string($koneksi, $_POST['tgl_perolehan']);
    $harga    = (int)$_POST['harga_perolehan'];
    $lokasi   = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $pj       = mysqli_real_escape_string($koneksi, $_POST['penanggung_jawab']);
    $kondisi  = mysqli_real_escape_string($koneksi, $_POST['kondisi']);
    $catatan  = mysqli_real_escape_string($koneksi, $_POST['catatan']);

    mysqli_query($koneksi, "UPDATE aset SET nama_aset='$nama', kategori='$kategori', merek_model='$merek', no_seri='$seri', tgl_perolehan='$tgl', harga_perolehan=$harga, lokasi='$lokasi', penanggung_jawab='$pj', kondisi='$kondisi', catatan='$catatan' WHERE kode_aset='$kode'");
    header("Location: index.php?pesan=diubah");
    exit;
}

if (isset($_GET['hapus'])) {
    $kode = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM aset WHERE kode_aset='$kode'");
    header("Location: index.php?pesan=dihapus");
    exit;
}

$f_kategori = isset($_GET['kategori']) ? mysqli_real_escape_string($koneksi, $_GET['kategori']) : '';
$f_kondisi  = isset($_GET['kondisi']) ? mysqli_real_escape_string($koneksi, $_GET['kondisi']) : '';

$syarat = [];
if ($f_kategori !== '') $syarat[] = "kategori = '$f_kategori'";
if ($f_kondisi !== '')  $syarat[] = "kondisi = '$f_kondisi'";
$where = count($syarat) > 0 ? "WHERE " . implode(" AND ", $syarat) : "";

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Laporan_Inventaris_Aset.xls");
    $q_exp = mysqli_query($koneksi, "SELECT * FROM aset $where ORDER BY kode_aset ASC");
    echo "<table border='1'><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Merek</th><th>No Seri</th><th>Tgl</th><th>Harga</th><th>Lokasi</th><th>PJ</th><th>Kondisi</th><th>Catatan</th></tr>";
    while ($r = mysqli_fetch_assoc($q_exp)) {
        echo "<tr><td>{$r['kode_aset']}</td><td>{$r['nama_aset']}</td><td>{$r['kategori']}</td><td>{$r['merek_model']}</td><td>{$r['no_seri']}</td><td>{$r['tgl_perolehan']}</td><td>{$r['harga_perolehan']}</td><td>{$r['lokasi']}</td><td>{$r['penanggung_jawab']}</td><td>{$r['kondisi']}</td><td>{$r['catatan']}</td></tr>";
    }
    echo "</table>";
    exit;
}

$ringkasan = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT 
        COUNT(*) AS total_aset,
        SUM(CASE WHEN kondisi = 'BAIK' THEN 1 ELSE 0 END) AS total_baik,
        SUM(CASE WHEN kondisi = 'RUSAK RINGAN' THEN 1 ELSE 0 END) AS total_rusak_ringan,
        SUM(harga_perolehan) AS total_perolehan
    FROM aset
"));

$pending_count = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM pengajuan WHERE status = 'Pending'"))['jml'];

$q_grafik = mysqli_query($koneksi, "SELECT kategori, COUNT(*) AS jml FROM aset WHERE kategori != '' GROUP BY kategori ORDER BY jml DESC");
$data_grafik = [];
$max_jml = 1;
while ($g = mysqli_fetch_assoc($q_grafik)) {
    $data_grafik[] = $g;
    if ((int)$g['jml'] > $max_jml) $max_jml = (int)$g['jml'];
}

$q_kat  = mysqli_query($koneksi, "SELECT DISTINCT kategori FROM aset WHERE kategori != '' ORDER BY kategori ASC");
$q_aset = mysqli_query($koneksi, "SELECT * FROM aset $where ORDER BY kode_aset ASC");
$nama_admin = isset($_SESSION['nama_user']) ? $_SESSION['nama_user'] : 'Kepala Lab';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Modern - Pengadaan Barang</title>
    <style>
        :root {
            --bg: #f1f5f9; --surface: #ffffff; --sidebar: #0f172a; --text: #0f172a; --muted: #64748b;
            --primary: #4f46e5; --primary-light: #eef2ff; --border: #e2e8f0;
            --success: #10b981; --warning: #f59e0b; --danger: #ef4444;
        }
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body { background: var(--bg); color: var(--text); margin: 0; display: flex; min-height: 100vh; }
        
        /* Sidebar Kiri Modern */
        .sidebar { width: 260px; background: var(--sidebar); color: #fff; display: flex; flex-direction: column; justify-content: space-between; padding: 24px 18px; position: fixed; inset: 0 auto 0 0; z-index: 60; }
        .sb-brand { display: flex; align-items: center; gap: 12px; padding-bottom: 22px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sb-brand img { width: 42px; height: 42px; border-radius: 12px; object-fit: cover; background: #fff; }
        .sb-title { font-weight: 800; font-size: 16px; line-height: 1.2; }
        .sb-sub { font-size: 11.5px; color: #94a3b8; margin-top: 2px; }
        
        .sb-menu { margin-top: 24px; display: flex; flex-direction: column; gap: 6px; }
        .sb-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; font-weight: 700; padding: 0 12px 6px; }
        .sb-link { display: flex; align-items: center; justify-content: space-between; text-decoration: none; color: #cbd5e1; padding: 11px 14px; border-radius: 11px; font-size: 14px; font-weight: 600; transition: all 0.2s; }
        .sb-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sb-link.aktif { background: linear-gradient(135deg, #4f46e5, #3b82f6); color: #fff; box-shadow: 0 6px 15px rgba(79,70,229,0.4); }
        .badge-notif { background: #f59e0b; color: #0f172a; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px; }

        .sb-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .user-card { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; padding: 8px; background: rgba(255,255,255,0.05); border-radius: 10px; }
        .avatar { width: 34px; height: 34px; border-radius: 50%; background: #38bdf8; color: #0f172a; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; }
        .btn-logout { display: block; text-align: center; text-decoration: none; background: rgba(239,68,68,0.15); color: #fca5a5; padding: 9px; border-radius: 10px; font-size: 13px; font-weight: 700; transition: 0.2s; }
        .btn-logout:hover { background: #ef4444; color: #fff; }

        /* Konten Utama Kanan */
        .main-content { margin-left: 260px; flex: 1; padding: 28px 34px; width: calc(100% - 260px); }
        @media (max-width: 960px) {
            body { flex-direction: column; }
            .sidebar { position: static; width: 100%; }
            .main-content { margin-left: 0; width: 100%; padding: 18px; }
        }
        .top-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 24px; }
        .top-header h1 { margin: 0; font-size: 24px; font-weight: 800; color: var(--text); }
        .top-header p { margin: 4px 0 0; font-size: 13.5px; color: var(--muted); }
        .action-group { display: flex; gap: 10px; flex-wrap: wrap; }

        .btn { padding: 10px 16px; border: none; border-radius: 10px; cursor: pointer; font-size: 13.5px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; }
        .btn:hover { transform: translateY(-1px); opacity: 0.94; }
        .btn-primary { background: linear-gradient(135deg, #4f46e5, #3b82f6); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,0.28); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-dark { background: var(--sidebar); color: #fff; }
        .btn-light { background: #e2e8f0; color: var(--text); }
        .btn-edit { background: #fef3c7; color: #b45309; padding: 5px 10px; font-size: 12px; }
        .btn-del { background: #fee2e2; color: #b91c1c; padding: 5px 10px; font-size: 12px; }

        .alert { padding: 13px 18px; background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; border-radius: 12px; margin-bottom: 20px; font-size: 13.5px; font-weight: 600; }

        /* Kartu Statistik dengan Efek Hover */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 20px; box-shadow: 0 2px 6px rgba(15,23,42,0.03); transition: 0.2s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(15,23,42,0.06); }
        .stat-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .stat-label { font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: 0.4px; }
        .stat-dot { width: 10px; height: 10px; border-radius: 50%; background: var(--primary); }
        .stat-val { font-size: 26px; font-weight: 800; color: var(--text); }
        .stat-sub { font-size: 12px; color: var(--muted); margin-top: 4px; }

        /* Grafik Kategori */
        .chart-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 20px 24px; margin-bottom: 24px; box-shadow: 0 2px 6px rgba(15,23,42,0.03); }
        .chart-title { font-size: 15px; font-weight: 700; margin: 0 0 16px; }
        .bar-row { display: grid; grid-template-columns: 140px 1fr 75px; align-items: center; gap: 14px; margin-bottom: 11px; font-size: 13px; }
        .bar-track { background: #f1f5f9; height: 11px; border-radius: 999px; overflow: hidden; }
        .bar-fill { background: linear-gradient(90deg, #4f46e5, #06b6d4); height: 100%; border-radius: 999px; }

        /* Tabel Modern */
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 2px 6px rgba(15,23,42,0.03); overflow: hidden; }
        .card-header { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        input, select, textarea { padding: 9px 12px; border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 13.5px; background: #f8fafc; outline: none; transition: 0.2s; }
        input:focus, select:focus, textarea:focus { background: #fff; border-color: var(--primary); }
        .table-wrap { overflow-x: auto; max-height: 62vh; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        thead th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 11.5px; text-transform: uppercase; position: sticky; top: 0; z-index: 2; padding: 13px 12px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); }
        td { padding: 12px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tbody tr:hover { background: #f8fafc; }
        .nowrap { white-space: nowrap; }
        .pill { padding: 4px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 700; display: inline-block; }
        .p-baik { background: #d1fae5; color: #065f46; }
        .p-rusak { background: #fef3c7; color: #b45309; }

        /* Modal */
        .modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.6); backdrop-filter: blur(3px); z-index: 99; align-items: center; justify-content: center; padding: 16px; }
        .modal.aktif { display: flex; }
        .modal-box { background: #fff; width: 100%; max-width: 600px; border-radius: 18px; padding: 24px; max-height: 90vh; overflow-y: auto; }
        .modal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border); padding-bottom: 12px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group.full { grid-column: span 2; }
        .form-group label { font-size: 12.5px; font-weight: 600; color: #334155; }
        @media print { .sidebar, .action-group, .filter-bar, .kolom-aksi, .alert { display: none !important; } .main-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

<aside class="sidebar">
    <div>
        <div class="sb-brand">
            <img src="logo.png" alt="Logo">
            <div>
                <div class="sb-title">Pengadaan Barang</div>
                <div class="sb-sub">Laboratorium Komputer</div>
            </div>
        </div>
        <nav class="sb-menu">
            <div class="sb-label">Menu Utama</div>
            <a href="index.php" class="sb-link aktif">Dashboard Aset</a>
            <a href="pengadaan.php" class="sb-link">
                <span>Pengajuan Pengadaan</span>
                <?php if ($pending_count > 0): ?>
                    <span class="badge-notif"><?= (int)$pending_count; ?></span>
                <?php endif; ?>
            </a>
        </nav>
    </div>
    <div class="sb-footer">
        <div class="user-card">
            <div class="avatar"><?= strtoupper(substr($nama_admin, 0, 1)); ?></div>
            <div>
                <div style="font-size:13px; font-weight:700;"><?= htmlspecialchars($nama_admin); ?></div>
                <div style="font-size:11px; color:#94a3b8;">Kepala Laboratorium</div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout">Keluar / Logout</a>
    </div>
</aside>

<main class="main-content">
    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert">Data inventaris berhasil <?= htmlspecialchars($_GET['pesan']); ?>!</div>
    <?php endif; ?>

    <div class="top-header">
        <div>
            <h1>Ringkasan Inventaris Aset</h1>
            <p>Pantau seluruh aset perangkat keras, kondisi unit, dan nilai inventaris laboratorium.</p>
        </div>
        <div class="action-group">
            <button type="button" class="btn btn-primary" onclick="bukaModal('modalTambah')">+ Tambah Aset</button>
            <a href="?export=excel&amp;kategori=<?= urlencode($f_kategori); ?>&amp;kondisi=<?= urlencode($f_kondisi); ?>" class="btn btn-success">Export Excel</a>
            <button type="button" class="btn btn-dark" onclick="window.print()">Cetak Laporan</button>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">Total Aset</span><span class="stat-dot"></span></div>
            <div class="stat-val"><?= (int)$ringkasan['total_aset']; ?> Unit</div>
            <div class="stat-sub">Seluruh perangkat terdaftar</div>
        </div>
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">Kondisi Baik</span><span class="stat-dot" style="background:#10b981;"></span></div>
            <div class="stat-val" style="color:#059669;"><?= (int)$ringkasan['total_baik']; ?> Unit</div>
            <div class="stat-sub">Siap digunakan praktikum</div>
        </div>
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">Rusak Ringan</span><span class="stat-dot" style="background:#f59e0b;"></span></div>
            <div class="stat-val" style="color:#d97706;"><?= (int)$ringkasan['total_rusak_ringan']; ?> Unit</div>
            <div class="stat-sub">Perlu perawatan / penggantian</div>
        </div>
        <div class="stat-card">
            <div class="stat-top"><span class="stat-label">Total Nilai Perolehan</span><span class="stat-dot" style="background:#0284c7;"></span></div>
            <div class="stat-val" style="color:#0284c7;">Rp <?= number_format((float)$ringkasan['total_perolehan'], 0, ',', '.'); ?></div>
            <div class="stat-sub">Akumulasi aset aktif</div>
        </div>
    </div>

    <div class="chart-card">
        <div class="chart-title">Distribusi Aset per Kategori</div>
        <?php foreach ($data_grafik as $dg): ?>
            <?php $persen = round(((int)$dg['jml'] / $max_jml) * 100); ?>
            <div class="bar-row">
                <strong><?= htmlspecialchars($dg['kategori']); ?></strong>
                <div class="bar-track"><div class="bar-fill" style="width:<?= $persen; ?>%;"></div></div>
                <span style="text-align:right; color:#64748b; font-weight:700;"><?= (int)$dg['jml']; ?> Unit</span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="card">
        <div class="card-header">
            <strong style="font-size:16px;">Daftar Aset Induk (<span id="jumlahTampil"><?= mysqli_num_rows($q_aset); ?></span> Item)</strong>
            <form method="GET" class="filter-bar">
                <input type="text" id="liveSearch" onkeyup="filterTabel()" placeholder="Cari kode, nama, lokasi...">
                <select name="kategori" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php while($k = mysqli_fetch_assoc($q_kat)): ?>
                        <option value="<?= htmlspecialchars($k['kategori']); ?>" <?= $f_kategori === $k['kategori'] ? 'selected' : ''; ?>><?= htmlspecialchars($k['kategori']); ?></option>
                    <?php endwhile; ?>
                </select>
                <select name="kondisi" onchange="this.form.submit()">
                    <option value="">Semua Kondisi</option>
                    <option value="BAIK" <?= $f_kondisi === 'BAIK' ? 'selected' : ''; ?>>BAIK</option>
                    <option value="RUSAK RINGAN" <?= $f_kondisi === 'RUSAK RINGAN' ? 'selected' : ''; ?>>RUSAK RINGAN</option>
                </select>
                <?php if($f_kategori !== '' || $f_kondisi !== ''): ?>
                    <a href="index.php" class="btn btn-light">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table id="tabelAset">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Aset</th>
                        <th>Kategori</th>
                        <th>Merek/Model</th>
                        <th>No. Seri</th>
                        <th>Tgl Perolehan</th>
                        <th>Harga Perolehan</th>
                        <th>Lokasi</th>
                        <th>Penanggung Jawab</th>
                        <th>Kondisi</th>
                        <th>Catatan</th>
                        <th class="kolom-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
<?php
while ($row = mysqli_fetch_assoc($q_aset)) {
    $badge = ($row['kondisi'] === 'BAIK') ? 'p-baik' : 'p-rusak';
    $json  = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
    echo "<tr>";
    echo "<td class='nowrap'><strong>" . htmlspecialchars($row['kode_aset']) . "</strong></td>";
    echo "<td>" . htmlspecialchars($row['nama_aset']) . "</td>";
    echo "<td>" . htmlspecialchars($row['kategori']) . "</td>";
    echo "<td>" . htmlspecialchars($row['merek_model']) . "</td>";
    echo "<td>" . htmlspecialchars($row['no_seri']) . "</td>";
    echo "<td class='nowrap'>" . htmlspecialchars($row['tgl_perolehan']) . "</td>";
    echo "<td class='nowrap'>Rp " . number_format((int)$row['harga_perolehan'], 0, ',', '.') . "</td>";
    echo "<td class='nowrap'>" . htmlspecialchars($row['lokasi']) . "</td>";
    echo "<td class='nowrap'>" . htmlspecialchars($row['penanggung_jawab']) . "</td>";
    echo "<td><span class='pill $badge'>" . htmlspecialchars($row['kondisi']) . "</span></td>";
    echo "<td>" . htmlspecialchars($row['catatan']) . "</td>";
    echo "<td class='nowrap kolom-aksi'>";
    echo "<button type='button' class='btn btn-edit' onclick='isiModalEdit($json)'>Edit</button> ";
    echo "<a href='?hapus=" . urlencode($row['kode_aset']) . "' class='btn btn-del' onclick=\"return confirm('Hapus aset ini?')\">Hapus</a>";
    echo "</td>";
    echo "</tr>";
}
?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal" id="modalTambah">
    <div class="modal-box">
        <div class="modal-head">
            <strong style="font-size:17px;">Tambah Aset Baru</strong>
            <button type="button" class="btn btn-light" onclick="tutupModal('modalTambah')">X</button>
        </div>
        <form method="POST" class="form-grid">
            <div class="form-group"><label>Kode Aset *</label><input type="text" name="kode_aset" required></div>
            <div class="form-group"><label>Nama Aset *</label><input type="text" name="nama_aset" required></div>
            <div class="form-group"><label>Kategori</label><input type="text" name="kategori"></div>
            <div class="form-group"><label>Merek / Model</label><input type="text" name="merek_model"></div>
            <div class="form-group"><label>No. Seri</label><input type="text" name="no_seri"></div>
            <div class="form-group"><label>Tgl Perolehan</label><input type="date" name="tgl_perolehan" value="<?= date('Y-m-d'); ?>"></div>
            <div class="form-group"><label>Harga Perolehan (Rp)</label><input type="number" name="harga_perolehan" value="0"></div>
            <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi"></div>
            <div class="form-group"><label>Penanggung Jawab</label><input type="text" name="penanggung_jawab"></div>
            <div class="form-group">
                <label>Kondisi</label>
                <select name="kondisi">
                    <option value="BAIK">BAIK</option>
                    <option value="RUSAK RINGAN">RUSAK RINGAN</option>
                </select>
            </div>
            <div class="form-group full"><label>Catatan</label><textarea name="catatan" rows="2"></textarea></div>
            <div class="form-group full" style="flex-direction:row; justify-content:flex-end; gap:8px; margin-top:8px;">
                <button type="button" class="btn btn-light" onclick="tutupModal('modalTambah')">Batal</button>
                <button type="submit" name="tambah" class="btn btn-primary">Simpan Aset</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="modalEdit">
    <div class="modal-box">
        <div class="modal-head">
            <strong>Edit Data Aset</strong>
            <button type="button" class="btn btn-light" onclick="tutupModal('modalEdit')">X</button>
        </div>
        <form method="POST" class="form-grid">
            <div class="form-group"><label>Kode Aset</label><input type="text" name="kode_aset" id="e_kode" readonly style="background:#f1f5f9;"></div>
            <div class="form-group"><label>Nama Aset *</label><input type="text" name="nama_aset" id="e_nama" required></div>
            <div class="form-group"><label>Kategori</label><input type="text" name="kategori" id="e_kategori"></div>
            <div class="form-group"><label>Merek / Model</label><input type="text" name="merek_model" id="e_merek"></div>
            <div class="form-group"><label>No. Seri</label><input type="text" name="no_seri" id="e_seri"></div>
            <div class="form-group"><label>Tgl Perolehan</label><input type="date" name="tgl_perolehan" id="e_tgl"></div>
            <div class="form-group"><label>Harga (Rp)</label><input type="number" name="harga_perolehan" id="e_harga"></div>
            <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" id="e_lokasi"></div>
            <div class="form-group"><label>Penanggung Jawab</label><input type="text" name="penanggung_jawab" id="e_pj"></div>
            <div class="form-group"><label>Kondisi</label><select name="kondisi" id="e_kondisi"><option value="BAIK">BAIK</option><option value="RUSAK RINGAN">RUSAK RINGAN</option></select></div>
            <div class="form-group full"><label>Catatan</label><textarea name="catatan" id="e_catatan" rows="2"></textarea></div>
            <div class="form-group full" style="flex-direction:row;justify-content:flex-end;gap:8px;margin-top:8px;">
                <button type="button" class="btn btn-light" onclick="tutupModal('modalEdit')">Batal</button>
                <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaModal(id) { document.getElementById(id).classList.add('aktif'); }
    function tutupModal(id) { document.getElementById(id).classList.remove('aktif'); }
    function isiModalEdit(d) {
        document.getElementById('e_kode').value = d.kode_aset;
        document.getElementById('e_nama').value = d.nama_aset;
        document.getElementById('e_kategori').value = d.kategori;
        document.getElementById('e_merek').value = d.merek_model;
        document.getElementById('e_seri').value = d.no_seri;
        document.getElementById('e_tgl').value = d.tgl_perolehan;
        document.getElementById('e_harga').value = d.harga_perolehan;
        document.getElementById('e_lokasi').value = d.lokasi;
        document.getElementById('e_pj').value = d.penanggung_jawab;
        document.getElementById('e_kondisi').value = d.kondisi;
        document.getElementById('e_catatan').value = d.catatan;
        bukaModal('modalEdit');
    }
    function filterTabel() {
        const k = document.getElementById('liveSearch').value.toLowerCase();
        let t = 0;
        document.querySelectorAll('#tabelAset tbody tr').forEach(tr => {
            const c = tr.innerText.toLowerCase().includes(k);
            tr.style.display = c ? '' : 'none';
            if (c) t++;
        });
        document.getElementById('jumlahTampil').innerText = t;
    }
</script>
</body>
</html>
