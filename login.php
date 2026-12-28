<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['admin'] ? "index.php" : "pengadaan.php"));
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $password = trim($_POST['password']);

    $q = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username' LIMIT 1");
    if ($row = mysqli_fetch_assoc($q)) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id']   = $row['id_user'];
            $_SESSION['nama_user'] = $row['nama_lengkap'];
            $_SESSION['role']      = $row['role'];
            $_SESSION['admin']     = ($row['role'] === 'Kepala Lab');

            header("Location: " . ($_SESSION['admin'] ? "index.php" : "pengadaan.php"));
            exit;
        } else {
            $error = "Kata sandi yang Anda masukkan salah.";
        }
    } else {
        $error = "Username tidak ditemukan. Silakan daftar akun baru.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem - Inventaris &amp; Pengadaan</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 45%, #6366f1 100%);
        }
        .card-login {
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            width: 100%;
            max-width: 880px;
            background: #ffffff;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
        }
        @media (max-width: 820px) {
            .card-login { grid-template-columns: 1fr; max-width: 440px; }
        }
        .sisi-kiri {
            background: linear-gradient(160deg, #1e3a8a 0%, #2563eb 55%, #0284c7 100%);
            color: #ffffff;
            padding: 44px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .pill-top {
            background: rgba(255, 255, 255, 0.18);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            width: fit-content;
            border: 1px solid rgba(255,255,255,0.28);
        }
        .sisi-kiri h1 { margin: 24px 0 12px; font-size: 27px; line-height: 1.25; font-weight: 800; }
        .sisi-kiri p { margin: 0; font-size: 14px; line-height: 1.65; color: #dbeafe; }
        .fitur-list { margin-top: 28px; padding-left: 0; list-style: none; display: flex; flex-direction: column; gap: 10px; font-size: 13.5px; color: #e0f2fe; }
        .fitur-list li::before { content: "✓ "; font-weight: 800; color: #38bdf8; margin-right: 6px; }
        .sisi-kanan { padding: 44px 38px; background: #ffffff; }
        .sisi-kanan h2 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #0f172a; }
        .sub { margin: 0 0 22px; font-size: 13.5px; color: #64748b; }
        .alert-err {
            background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;
            padding: 10px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 16px;
        }
        .alert-ok {
            background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;
            padding: 10px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 16px;
        }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        .input-box { position: relative; }
        .form-group input {
            width: 100%; padding: 11px 14px; border: 2px solid #e2e8f0; border-radius: 11px;
            font-size: 14px; background: #f8fafc; outline: none;
        }
        .form-group input:focus { background: #fff; border-color: #3b82f6; }
        .btn-eye {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: #e0f2fe; color: #0284c7; border: none; padding: 4px 10px;
            border-radius: 7px; font-size: 11.5px; font-weight: 700; cursor: pointer;
        }
        .btn-submit {
            width: 100%; padding: 13px; border: none; border-radius: 11px;
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.35); margin-top: 4px;
        }
        .bottom-nav {
            margin-top: 22px; padding-top: 16px; border-top: 1px solid #f1f5f9;
            display: flex; justify-content: space-between; font-size: 13px;
        }
        .bottom-nav a { color: #2563eb; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="card-login">
    <div class="sisi-kiri">
        <div>
            <div class="pill-top">SISTEM INVENTARIS &amp; PENGADAAN</div>
            <h1>Manajemen Aset Laboratorium</h1>
            <p>Masuk menggunakan akun terdaftar Anda untuk mengelola data inventaris perangkat dan memproses pengajuan pengadaan barang.</p>
            <ul class="fitur-list">
                <li>Akses khusus Kepala Lab &amp; Teknisi</li>
                <li>Pemantauan stok &amp; kondisi real-time</li>
                <li>Persetujuan pengadaan terintegrasi</li>
            </ul>
        </div>
        <div style="font-size:12px; color:#bfdbfe; margin-top:24px;">
            Portal Inventaris Terpadu &bull; <?= date('Y'); ?>
        </div>
    </div>

    <div class="sisi-kanan">
        <h2>Masuk ke Sistem</h2>
        <p class="sub">Silakan masukkan username dan kata sandi Anda.</p>

        <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'sukses'): ?>
            <div class="alert-ok">Pendaftaran berhasil! Silakan masuk dengan akun baru Anda.</div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert-err"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username Anda" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="input-box">
                    <input type="password" name="password" id="inPass" placeholder="Masukkan password Anda" required>
                    <button type="button" class="btn-eye" id="btnEye" onclick="togglePass()">Lihat</button>
                </div>
            </div>
            <button type="submit" name="login" class="btn-submit">Masuk Sekarang</button>
        </form>

        <div class="bottom-nav">
            <a href="register.php">Daftar Akun Baru</a>
            <a href="pengadaan.php" style="color:#64748b;">Form Pengajuan &rarr;</a>
        </div>
    </div>
</div>

<script>
    function togglePass() {
        const input = document.getElementById('inPass');
        const btn = document.getElementById('btnEye');
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerText = 'Tutup';
        } else {
            input.type = 'password';
            btn.innerText = 'Lihat';
        }
    }
</script>
</body>
</html>
