<?php
session_start();
require_once __DIR__ . '/includes/api.php';
if (empty($_SESSION['access_token'])) {
    header('Location: login.php');
    exit;
}
$token = $_SESSION['access_token'];
$message = $_SESSION['flash'] ?? '';
$messageType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $_SESSION['flash'] = 'Permintaan tidak valid. Muat ulang halaman.';
        $_SESSION['flash_type'] = 'error';
        header('Location: index.php');
        exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $payload = [
            'nip' => trim($_POST['nip'] ?? ''),
            'nama' => trim($_POST['nama'] ?? ''),
            'jabatan' => trim($_POST['jabatan'] ?? ''),
            'gaji_pokok' => (float)($_POST['gaji_pokok'] ?? 0),
            'tunjangan' => (float)($_POST['tunjangan'] ?? 0),
            'potongan' => (float)($_POST['potongan'] ?? 0)
        ];
        if ($action === 'update') {
            $payload['id'] = (int)($_POST['id'] ?? 0);
            $result = apiRequest('pegawai-auth-cors.php', 'PUT', $payload, $token);
        } else $result = apiRequest('pegawai-auth-cors.php', 'POST', $payload, $token);
    } elseif ($action === 'delete') {
        $result = apiRequest('pegawai-auth-cors.php?id=' . (int)($_POST['id'] ?? 0), 'DELETE', [], $token);
    } else $result = ['status' => false, 'message' => 'Aksi tidak dikenal.'];
    $_SESSION['flash'] = $result['message'] ?? 'Permintaan selesai.';
    $_SESSION['flash_type'] = !empty($result['status']) ? 'success' : 'error';
    if (($result['http_code'] ?? 0) === 401) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    header('Location: index.php');
    exit;
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$result = apiRequest('pegawai-auth-cors.php', 'GET', null, $token);
if (($result['http_code'] ?? 0) === 401) {
    session_destroy();
    header('Location: login.php');
    exit;
}
$pegawai = !empty($result['status']) && is_array($result['data'] ?? null) ? $result['data'] : [];
$totalPegawai = count($pegawai);
$totalGaji = array_sum(array_map(fn($p) => (float)$p['total_gaji'], $pegawai));
$totalPokok = array_sum(array_map(fn($p) => (float)$p['gaji_pokok'], $pegawai));
$pageTitle = 'Dashboard Penggajian';
require __DIR__ . '/includes/header.php';
?>
<header class="topbar"><a class="brand" href="index.php">Pay<span>Desk.</span></a>
    <div class="userbar"><span>Halo, <?= htmlspecialchars($_SESSION['user']['nama'] ?? 'Administrator') ?></span>
        <form action="logout.php" method="post"><input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>"><button class="btn btn-light btn-small">Keluar ↗</button></form>
    </div>
</header>
<main class="container">
    <section class="welcome">
        <div>
            <div class="eyebrow">OVERVIEW / PENGGAJIAN</div>
            <h1>Dashboard Penggajian</h1>
            <p class="sub">Kelola data pegawai dan pantau ringkasan penggajian Anda.</p>
        </div><button class="btn btn-primary" onclick="openCreate()">＋ Tambah Pegawai</button>
    </section>
    <?php if ($message): ?><div class="alert <?= $messageType === 'error' ? 'alert-error' : 'alert-success' ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if (empty($result['status'])): ?><div class="alert alert-error"><?= htmlspecialchars($result['message'] ?? 'Gagal mengambil data API.') ?></div><?php endif; ?>
    <section class="stats">
        <div class="stat"><span class="stat-icon">♙</span>
            <div class="stat-label">Total Pegawai</div>
            <div class="stat-value"><?= number_format($totalPegawai, 0, ',', '.') ?></div>
        </div>
        <div class="stat"><span class="stat-icon">↗</span>
            <div class="stat-label">Total Gaji Pokok</div>
            <div class="stat-value">Rp <?= number_format($totalPokok, 0, ',', '.') ?></div>
        </div>
        <div class="stat"><span class="stat-icon">▤</span>
            <div class="stat-label">Total Penggajian Bersih</div>
            <div class="stat-value">Rp <?= number_format($totalGaji, 0, ',', '.') ?></div>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar Pegawai</h2>
                <div class="sub" style="font-size:12px;margin-top:5px">Data pegawai yang tersimpan di database</div>
            </div><input id="search" class="search" placeholder="Cari nama, NIP, jabatan..." oninput="filterRows()">
        </div>
        <div class="table-wrap">
            <table id="pegawaiTable">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>NIP</th>
                        <th>Nama Pegawai</th>
                        <th>Jabatan</th>
                        <th>Gaji Pokok</th>
                        <th>Tunjangan</th>
                        <th>Potongan</th>
                        <th>Total Gaji</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$pegawai): ?><tr>
                            <td colspan="9" class="empty">Belum ada data pegawai. Klik “Tambah Pegawai” untuk mulai.</td>
                        </tr><?php else: foreach ($pegawai as $i => $p): ?>
                            <tr data-search="<?= htmlspecialchars(strtolower($p['nip'] . ' ' . $p['nama'] . ' ' . $p['jabatan'])) ?>">
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($p['nip']) ?></td>
                                <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                                <td><span class="pill"><?= htmlspecialchars($p['jabatan']) ?></span></td>
                                <td>Rp <?= number_format((float)$p['gaji_pokok'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format((float)$p['tunjangan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format((float)$p['potongan'], 0, ',', '.') ?></td>
                                <td class="money">Rp <?= number_format((float)$p['total_gaji'], 0, ',', '.') ?></td>
                                <td>
                                    <div class="actions"><button class="btn btn-light btn-small" onclick='editPegawai(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>)'>Edit</button>
                                        <form method="post" onsubmit="return confirm('Hapus data pegawai ini?')"><input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-danger btn-small">Hapus</button></form>
                                    </div>
                                </td>
                            </tr>
                    <?php endforeach;
                            endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
<div class="modal-backdrop" id="modal">
    <div class="modal">
        <h2 id="modalTitle">Tambah Pegawai</h2>
        <form method="post" id="pegawaiForm">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="pegawaiId">
            <div class="form-grid">
                <div class="field"><label>NIP</label><input name="nip" id="nip" required maxlength="40"></div>
                <div class="field"><label>Nama Pegawai</label><input name="nama" id="nama" required maxlength="150"></div>
                <div class="field full"><label>Jabatan</label><input name="jabatan" id="jabatan" required maxlength="120"></div>
                <div class="field"><label>Gaji Pokok (Rp)</label><input type="number" name="gaji_pokok" id="gaji" min="0" step="1000" required></div>
                <div class="field"><label>Tunjangan (Rp)</label><input type="number" name="tunjangan" id="tunjangan" min="0" step="1000" value="0" required></div>
                <div class="field"><label>Potongan (Rp)</label><input type="number" name="potongan" id="potongan" min="0" step="1000" value="0" required></div>
            </div>
            <div class="modal-actions"><button type="button" class="btn btn-light" onclick="closeModal()">Batal</button><button class="btn btn-primary">Simpan Data</button></div>
        </form>
    </div>
</div>
<script>
    const modal = document.getElementById('modal');

    function openCreate() {
        document.getElementById('pegawaiForm').reset();
        document.getElementById('formAction').value = 'create';
        document.getElementById('pegawaiId').value = '';
        document.getElementById('modalTitle').textContent = 'Tambah Pegawai';
        modal.classList.add('show')
    }

    function editPegawai(p) {
        document.getElementById('formAction').value = 'update';
        document.getElementById('pegawaiId').value = p.id;
        ['nip', 'nama', 'jabatan'].forEach(k => document.getElementById(k).value = p[k]);
        document.getElementById('gaji').value = p.gaji_pokok;
        document.getElementById('tunjangan').value = p.tunjangan;
        document.getElementById('potongan').value = p.potongan;
        document.getElementById('modalTitle').textContent = 'Edit Data Pegawai';
        modal.classList.add('show')
    }

    function closeModal() {
        modal.classList.remove('show')
    }
    modal.addEventListener('click', e => {
        if (e.target === modal) closeModal()
    });

    function filterRows() {
        const q = document.getElementById('search').value.toLowerCase();
        document.querySelectorAll('#pegawaiTable tbody tr[data-search]').forEach(r => r.style.display = r.dataset.search.includes(q) ? '' : 'none')
    }
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>