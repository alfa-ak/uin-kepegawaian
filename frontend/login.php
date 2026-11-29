<?php
session_start();
require_once __DIR__ . '/includes/api.php';
if (!empty($_SESSION['access_token'])) {
    header('Location: index.php');
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if ($email === '' || $password === '') $error = 'Email dan password wajib diisi.';
    else {
        $result = apiRequest('login.php', 'POST', ['email' => $email, 'password' => $password]);
        if (!empty($result['status']) && !empty($result['data']['access_token'])) {
            session_regenerate_id(true);
            $_SESSION['access_token'] = $result['data']['access_token'];
            $_SESSION['user'] = $result['data']['user'] ?? [];
            $_SESSION['expires_at'] = $result['data']['expires_at'] ?? null;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php');
            exit;
        }
        $error = $result['message'] ?? 'Login gagal. Periksa koneksi API.';
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<main class="login-page">
    <section class="login-art">
        <div class="brand" style="color:#fff">Pay<span style="color:#71e0e4">Desk.</span></div>
        <div class="eyebrow" style="color:#8de3e5;margin-top:58px">PAYROLL MANAGEMENT</div>
        <h1>Pengelolaan penggajian, lebih mudah dan teratur.</h1>
        <p>Kelola informasi pegawai, pantau komponen gaji, dan akses ringkasan penggajian dalam satu dashboard.</p>
    </section>
    <section class="login-content">
        <div class="login-box"><a class="brand" href="login.php">Pay<span>Desk.</span></a>
            <h2>Selamat datang 👋</h2>
            <p>Masuk untuk melanjutkan ke dashboard.</p><?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?><form method="post">
                <div class="field"><label>Email</label><input type="email" name="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="username"></div>
                <div class="field"><label>Password</label><input type="password" name="password" placeholder="Masukkan password" required autocomplete="current-password"></div><button class="btn btn-primary">Masuk ke Dashboard →</button>
            </form>
            <div class="hint">Akun awal setelah menjalankan backend-api/buat_admin.php:<br><strong>admin@gmail.com</strong> / <strong>Admin123!</strong><br>Segera ubah password awal setelah login.</div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>