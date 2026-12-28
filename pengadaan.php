<?php
session_start();
include 'koneksi.php';

$is_admin = isset($_SESSION['admin']) && $_SESSION['admin'] === true;
$is_login = isset($_SESSION['user_id']);
$nama_user = isset($_SESSION['nama_user']) ? $_SESSION['nama_user'] : 'Tamu / Staf';
$role_user = isset($_SESSION['role']) ? $_SESSION['role'] : 'Pengaju';

if (isset($_POST['ajukan'])) {
    $kode_baru = mysqli_real_escape_string($koneksi, $_POST['kode_aset_baru']);
    $nama      = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $kategori  = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $merek     = mysqli_real_escape_string($koneksi, $_POST['merek_model']);
    $jumlah    = max(1, (int)$_POST['jumlah']);
    $harga     = (int)$_POST['estimasi_harga'];
    $lokasi    = mysqli_real_escape_string($koneksi, $_POST['lokasi_tujuan']);
    $pengaju   = mysqli_real_escape_string($koneksi, $_POST['nama_pengaju']);
    $alasan    = mysqli_real_escape_string($koneksi, $_POST['alasan']);
    $tgl       = date('Y-m-d');

    $sql = "INSERT INTO pengajuan (kode_aset_baru, nama_barang, kategori, merek_model, jumlah, estimasi_harga, lokasi_tujuan, nama_pengaju, alasan, tgl_pengajuan, status)
            VALUES ('$kode_baru', '$nama', '$kategori', '$merek', $jumlah, $harga, '$lokasi', '$pengaju', '$alasan', '$tgl', 'Pending')";
    mysqli_query($koneksi, $sql);
    header("Location: pengadaan.php?pesan=diajukan");
    exit;
}

if (isset($_GET['setujui']) && $is_admin) {
    $id = (int)$_GET['setujui'];
    $data = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM pengajuan WHERE id_pengajuan = $id"));

    if ($data && $data['status'] === 'Pending') {
        $tgl_sekarang = date('Y-m-d');
        $jml = max(1, (int)$data['jumlah']);

        for ($i = 1; $i <= $jml; $i++) {
            $kode_final = ($jml > 1) ? $data['kode_aset_baru'] . "-" . $i : $data['kode_aset_baru'];
            $nama_brg   = mysqli_real_escape_string($koneksi, $data['nama_barang']);
            $kat_brg    = mysqli_real_escape_string($koneksi, $data['kategori']);
            $mrk_brg    = mysqli_real_escape_string($koneksi, $data['merek_model']);
            $hrg_brg    = (int)$data['estimasi_harga'];
            $lok_brg    = mysqli_real_escape_string($koneksi, $data['lokasi_tujuan']);
            $pj_brg     = mysqli_real_escape_string($koneksi, $data['nama_pengaju']);
            $catatan    = mysqli_real_escape_string($koneksi, "Hasil pengadaan oleh " . $data['nama_pengaju']);

            mysqli_query($koneksi, "INSERT IGNORE INTO aset VALUES (
                '$kode_final', '$nama_brg', '$kat_brg', '$mrk_brg', '', 
                '$tgl_sekarang', $hrg_brg, '$lok_brg', '$pj_brg', 'BAIK', '$catatan'
            )");
        }
        mysqli_query($koneksi, "UPDATE pengajuan SET status = 'Disetujui' WHERE id_pengajuan = $id");
    }
    header("Location: pengadaan.php?pesan=disetujui");
    exit;
}

if (isset($_GET['tolak']) && $is_admin) {
    $id = (int)$_GET['tolak'];
    mysqli_query($koneksi, "UPDATE pengajuan SET status = 'Ditolak' WHERE id_pengajuan = $id");
    header("Location: pengadaan.php?pesan=ditolak");
    exit;
}

if (isset($_GET['hapus']) && $is_admin) {
    $id = (int)$_GET['hapus'];
    mysqli_query($koneksi, "DELETE FROM pengajuan WHERE id_pengajuan = $id AND status IN ('Disetujui', 'Ditolak')");
    header("Location: pengadaan.php?pesan=dihapus");
    exit;
}

$stat = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT 
        COUNT(*) AS total_usulan,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS jml_pending,
        SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END) AS jml_setuju,
        SUM(CASE WHEN status = 'Pending' THEN jumlah * estimasi_harga ELSE 0 END) AS dana_pending
    FROM pengajuan
"));

$q_pengajuan = mysqli_query($koneksi, "SELECT * FROM pengajuan ORDER BY id_pengajuan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Pengadaan Barang</title>
    <style>
        :root {
            --bg: #f1f5f9; --surface: #ffffff; --sidebar: #0f172a; --text: #0f172a; --muted: #64748b;
            --primary: #4f46e5; --border: #e2e8f0; --success: #10b981; --warning: #f59e0b; --danger: #ef4444;
        }
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body { background: var(--bg); color: var(--text); margin: 0; display: flex; min-height: 100vh; }

        .sidebar { width: 260px; background: var(--sidebar); color: #fff; display: flex; flex-direction: column; justify-content: space-between; padding: 24px 18px; position: fixed; inset: 0 auto 0 0; z-index: 60; }
        .sb-brand { display: flex; align-items: center; gap: 12px; padding-bottom: 22px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sb-brand img { width: 42px; height: 42px; border-radius: 12px; object-fit: cover; background: #fff; }
        .sb-title { font-weight: 800; font-size: 16px; line-height: 1.2; }
        .sb-sub { font-size: 11.5px; color: #94a3b8; margin-top: 2px; }

        .sb-menu { margin-top: 24px; display: flex; flex-direction: column; gap: 6px; }
        .sb-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; color: #64748b; font-weight: 700; padding: 0 12px 6px; }
        .sb-link { display: flex; align-items: center; justify-content: space-between; text-decoration: none; color: #cbd5e1; padding: 11px 14px; border-radius: 11px; font-size: 14px; font-weight: 600; transition: 0.2s; }
        .sb-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sb-link.aktif { background: linear-gradient(135deg, #4f46e5, #3b82f6); color: #fff; box-shadow: 0 6px 15px rgba(79,70,229,0.4); }
        .badge-notif { background: #f59e0b; color: #0f172a; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px; }

        .sb-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 16px; }
        .user-card { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; padding: 8px; background: rgba(255,255,255,0.05); border-radius: 10px; }
        .avatar { width: 34px; height: 34px; border-radius: 50%; background: #38bdf8; color: #0f172a; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; }
        .btn-logout { display: block; text-align: center; text-decoration: none; background: rgba(239,68,68,0.15); color: #fca5a5; padding: 9px; border-radius: 10px; font-size: 13px; font-weight: 700; transition: 0.2s; }
        .btn-logout:hover { background: #ef4444; color: #fff; }
        .btn-login-sb { display: block; text-align: center; text-decoration: none; background: #3b82f6; color: #fff; padding: 9px; border-radius: 10px; font-size: 13px; font-weight: 700; }

        .main-content { margin-left: 260px; flex: 1; padding: 28px 34px; width: calc(100% - 260px); }
        @media (max-width: 960px) {
            body { flex-direction: column; }
            .sidebar { position: static; width: 100%; }
            .main-content { margin-left: 0; width: 100%; padding: 18px; }
        }
        .top-header { margin-bottom: 24px; }
        .top-header h1 { margin: 0; font-size: 24px; font-weight: 800; }
        .top-header p { margin: 4px 0 0; font-size: 13.5px; color: var(--muted); }
        .alert { padding: 13px 18px; background: #ecfdf5; color: #065f46; border: 1px solid #6ee7b7; border-radius: 12px; margin-bottom: 20px; font-size: 13.5px; font-weight: 600; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 18px 20px; box-shadow: 0 2px 6px rgba(15,23,42,0.03); }
        .stat-label { font-size: 11.5px; font-weight: 700; color: var(--muted); text-transform: uppercase; }
        .stat-val { font-size: 23px; font-weight: 800; margin-top: 6px; }

        .main-grid { display: grid; grid-template-columns: 360px 1fr; gap: 22px; align-items: start; }
        @media (max-width: 1100px) { .main-grid { grid-template-columns: 1fr; } }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 22px; box-shadow: 0 2px 6px rgba(15,23,42,0.03); }
        .card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border); }
        .card-head h3 { margin: 0; font-size: 16.5px; font-weight: 700; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 5px; }
        input, select, textarea { width: 100%; padding: 9px 11px; border: 1.5px solid #cbd5e1; border-radius: 9px; font-size: 13.5px; background: #f8fafc; outline: none; }
        input:focus, select:focus, textarea:focus { background: #fff; border-color: var(--primary); }
        .estimasi-box { background: #eef2ff; border: 1px dashed #a5b4fc; border-radius: 10px; padding: 11px 14px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; }
        .btn-submit { width: 100%; padding: 11px; background: linear-gradient(135deg, #4f46e5, #3b82f6); color: #fff; border: none; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 11.5px; text-transform: uppercase; padding: 11px 10px; text-align: left; white-space: nowrap; border-bottom: 1px solid var(--border); }
        td { padding: 11px 10px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        .pill { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; display: inline-block; }
        .p-pending { background: #fef3c7; color: #b45309; }
        .p-setuju { background: #d1fae5; color: #065f46; }
        .p-tolak { background: #fee2e2; color: #b91c1c; }
        .btn-sm { padding: 5px 10px; border-radius: 7px; font-size: 11.5px; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-acc { background: var(--success); color: #fff; }
        .btn-rej { background: #fee2e2; color: #b91c1c; margin-left: 3px; }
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
            <?php if ($is_admin): ?>
                <a href="index.php" class="sb-link">Dashboard Aset</a>
            <?php endif; ?>
            <a href="pengadaan.php" class="sb-link aktif">
                <span>Pengajuan Pengadaan</span>
                <?php if ((int)$stat['jml_pending'] > 0): ?><span class="badge-notif"><?= (int)$stat['jml_pending']; ?></span><?php endif; ?>
            </a>
        </nav>
    </div>
    <div class="sb-footer">
        <div class="user-card">
            <div class="avatar"><?= strtoupper(substr($nama_user, 0, 1)); ?></div>
            <div>
                <div style="font-size:13px; font-weight:700;"><?= htmlspecialchars($nama_user); ?></div>
                <div style="font-size:11px; color:#94a3b8;"><?= htmlspecialchars($role_user); ?></div>
            </div>
        </div>
        <?php if ($is_login): ?>
            <a href="logout.php" class="btn-logout">Keluar / Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn-login-sb">Login Petugas</a>
        <?php endif; ?>
    </div>
</aside>

<main class="main-content">
    <div class="top-header">
        <h1>Pengajuan Pengadaan Barang</h1>
        <p>Ajukan kebutuhan perangkat laboratorium baru dan pantau status persetujuannya.</p>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert">Status usulan pengadaan berhasil <?= htmlspecialchars($_GET['pesan']); ?>!</div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card"><div class="stat-label">Total Usulan</div><div class="stat-val"><?= (int)$stat['total_usulan']; ?> Pengajuan</div></div>
        <div class="stat-card"><div class="stat-label">Menunggu Persetujuan</div><div class="stat-val" style="color:#d97706;"><?= (int)$stat['jml_pending']; ?> Pending</div></div>
        <div class="stat-card"><div class="stat-label">Telah Disetujui</div><div class="stat-val" style="color:#059669;"><?= (int)$stat['jml_setuju']; ?> Disetujui</div></div>
        <div class="stat-card"><div class="stat-label">Estimasi Dana Pending</div><div class="stat-val" style="color:#4f46e5;">Rp <?= number_format((float)$stat['dana_pending'], 0, ',', '.'); ?></div></div>
    </div>

    <div class="main-grid">
        <div class="card">
            <div class="card-head"><h3>Formulir Usulan Baru</h3></div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group"><label>Kode Aset *</label><input type="text" name="kode_aset_baru" placeholder="MON-066" required></div>
                    <div class="form-group"><label>Kategori *</label><select name="kategori"><option value="MONITOR">MONITOR</option><option value="PC">PC</option><option value="KEYBOARD">KEYBOARD</option><option value="MOUSE">MOUSE</option><option value="UPS">UPS</option><option value="LAINNYA">LAINNYA</option></select></div>
                </div>
                <div class="form-group"><label>Nama Barang *</label><input type="text" name="nama_barang" placeholder="Monitor LED 24 Inci" required></div>
                <div class="form-group"><label>Merek / Model</label><input type="text" name="merek_model" placeholder="Dell / LG"></div>
                <div class="form-row">
                    <div class="form-group"><label>Jumlah *</label><input type="number" name="jumlah" id="inJumlah" value="1" min="1" oninput="hitungTotal()" required></div>
                    <div class="form-group"><label>Harga Satuan (Rp) *</label><input type="number" name="estimasi_harga" id="inHarga" placeholder="1500000" oninput="hitungTotal()" required></div>
                </div>
                <div class="estimasi-box"><span>Estimasi Total:</span><strong id="teksTotal" style="color:#312e81;">Rp 0</strong></div>
                <div class="form-row">
                    <div class="form-group"><label>Lokasi *</label><input type="text" name="lokasi_tujuan" placeholder="Lab Kmptr 14" required></div>
                    <div class="form-group"><label>Nama Pengaju *</label><input type="text" name="nama_pengaju" value="<?= $is_login ? htmlspecialchars($nama_user) : ''; ?>" required></div>
                </div>
                <div class="form-group"><label>Alasan Pengadaan *</label><textarea name="alasan" rows="2" required></textarea></div>
                <button type="submit" name="ajukan" class="btn-submit">Kirim Usulan Pengadaan</button>
            </form>
        </div>

        <div class="card">
            <div class="card-head">
                <h3>Daftar Usulan Pengadaan</h3>
                <input type="text" id="cariUsulan" style="width:200px;" onkeyup="filterUsulan()" placeholder="Cari usulan...">
            </div>
            <div class="table-wrap">
                <table id="tabelUsulan">
                    <thead><tr><th>Tanggal</th><th>Barang &amp; Kode</th><th>Qty</th><th>Total</th><th>Lokasi &amp; Pengaju</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
<?php
while ($row = mysqli_fetch_assoc($q_pengajuan)) {
    $cls = 'p-pending';
    if ($row['status'] === 'Disetujui') $cls = 'p-setuju';
    if ($row['status'] === 'Ditolak') $cls = 'p-tolak';
    $total = (int)$row['jumlah'] * (int)$row['estimasi_harga'];
    $id = (int)$row['id_pengajuan'];

    echo "<tr>";
    echo "<td style='white-space:nowrap;'>" . htmlspecialchars($row['tgl_pengajuan']) . "</td>";
    echo "<td><strong>" . htmlspecialchars($row['kode_aset_baru']) . " - " . htmlspecialchars($row['nama_barang']) . "</strong><br><small style='color:#64748b;'>" . htmlspecialchars($row['kategori']) . " | " . htmlspecialchars($row['alasan']) . "</small></td>";
    echo "<td style='white-space:nowrap;'>" . (int)$row['jumlah'] . " Unit</td>";
    echo "<td style='white-space:nowrap;'><strong>Rp " . number_format($total, 0, ',', '.') . "</strong></td>";
    echo "<td>" . htmlspecialchars($row['lokasi_tujuan']) . "<br><small style='color:#64748b;'>" . htmlspecialchars($row['nama_pengaju']) . "</small></td>";
    echo "<td><span class='pill $cls'>" . htmlspecialchars($row['status']) . "</span></td>";
    echo "<td style='white-space:nowrap;'>";
        if ($row['status'] === 'Pending' && $is_admin) {
        echo "<a class='btn-sm btn-acc' href='?setujui=$id' onclick=\"return confirm('Setujui usulan ini?')\">Setujui</a> ";
        echo "<a class='btn-sm btn-rej' href='?tolak=$id' onclick=\"return confirm('Tolak usulan ini?')\">Tolak</a>";
    } elseif ($row['status'] === 'Pending') {
        echo "<small style='color:#94a3b8;'>Menunggu Kepala Lab</small>";
    } elseif ($is_admin) {
        echo "<a class='btn-sm btn-rej' href='?hapus=$id' onclick=\"return confirm('Hapus riwayat ini?')\">Hapus</a>";
    } else {
        echo "<small style='color:#94a3b8;'>Selesai</small>";
    }
    echo "</td></tr>";
}
?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
    function hitungTotal() {
        const jml = parseInt(document.getElementById('inJumlah').value) || 0;
        const hrg = parseInt(document.getElementById('inHarga').value) || 0;
        document.getElementById('teksTotal').innerText = 'Rp ' + (jml * hrg).toLocaleString('id-ID');
    }
    function filterUsulan() {
        const kata = document.getElementById('cariUsulan').value.toLowerCase();
        document.querySelectorAll('#tabelUsulan tbody tr').forEach(tr => {
            tr.style.display = tr.innerText.toLowerCase().includes(kata) ? '' : 'none';
        });
    }
</script>
</body>
</html>

