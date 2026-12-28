<?php
session_start();
include 'koneksi.php';

$error = "";
if (isset($_POST['daftar'])) {
    $nama     = mysqli_real_escape_string($koneksi, trim($_POST['nama_lengkap']));
    $username = mysqli_real_escape_string($koneksi, trim($_POST['username']));
    $role     = mysqli_real_escape_string($koneksi, $_POST['role']);
    $pass     = trim($_POST['password']);

    $cek = mysqli_query($koneksi, "SELECT id_user FROM users WHERE username = '$username'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Username sudah digunakan, silakan pilih username lain.";
    } elseif (strlen($pass) < 5) {
        $error = "Kata sandi minimal 5 karakter.";
    } else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $sql  = "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama', '$username', '$hash', '$role')";
        if (mysqli_query($koneksi, $sql)) {
            header("Location: login.php?daftar=sukses");
            exit;
        } else {
            $error = "Terjadi kesalahan saat mendaftarkan akun.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - Inventaris &amp; Pengadaan</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 24px; background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 45%, #6366f1 100%);
        }
        .box {
            background: #ffffff; width: 100%; max-width: 430px; padding: 36px 34px;
            border-radius: 22px; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
        }
        h2 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #0f172a; }
        .sub { margin: 0 0 22px; font-size: 13.5px; color: #64748b; }
        .alert-err {
            background: #fef2f2; color: #dc2626; border: 1px solid #fecaca;
            padding: 10px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; margin-bottom: 16px;
        }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #334155; margin-bottom: 6px; }
        input, select {
            width: 100%; padding: 11px 14px; border: 2px solid #e2e8f0; border-radius: 11px;
            font-size: 14px; background: #f8fafc; outline: none;
        }
        input:focus, select:focus { background: #fff; border-color: #3b82f6; }
        .btn-submit {
            width: 100%; padding: 13px; border: none; border-radius: 11px;
            background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
            color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; margin-top: 6px;
        }
        .link-bawah { display: block; text-align: center; margin-top: 18px; font-size: 13px; color: #2563eb; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>

<div class="box">
    <h2>Buat Akun Baru</h2>
    <p class="sub">Daftarkan akun petugas atau kepala laboratorium.</p>

    <?php if ($error !== ""): ?>
        <div class="alert-err"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap" placeholder="Contoh: Ahmad Fauzi" required>
        </div>
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Tanpa spasi, misal: ahmad_lab" required>
        </div>
        <div class="form-group">
            <label>Peran / Jabatan</label>
            <select name="role" required>
                <option value="Teknisi">Teknisi / Staf (Ajukan Pengadaan)</option>
                <option value="Kepala Lab">Kepala Lab (Akses Penuh &amp; Persetujuan)</option>
            </select>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Minimal 5 karakter" required>
        </div>
        <button type="submit" name="daftar" class="btn-submit">Daftar Sekarang</button>
    </form>

    <a href="login.php" class="link-bawah">&larr; Sudah punya akun? Masuk di sini</a>
</div>

</body>
</html>
