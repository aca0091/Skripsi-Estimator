<?php
// data_karpet.php
require_once __DIR__ . '/auth.php';
check_page_access('data_karpet.php');
require_once __DIR__ . '/require.php';

require_once __DIR__ . '/quotation_helpers.php';
$error = '';
$search = trim($_GET['search'] ?? '');
$editId = max(0, (int) ($_GET['edit'] ?? 0));
$form = ['kode_karpet'=>'', 'nama_karpet'=>'', 'lebar_roll'=>'4', 'motif'=>'Polos', 'harga_per_m_lari'=>'', 'stok_meter_lari'=>'0'];
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM tb_karpet WHERE id_karpet=?');
    $stmt->execute([$editId]);
    $form = $stmt->fetch();
    if (!$form) { http_response_code(404); exit('Karpet tidak ditemukan.'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    quotation_check_token();
    $action = $_POST['action'] ?? '';
    $id = max(0, (int) ($_POST['id_karpet'] ?? 0));
    try {
        if ($action === 'delete') {
            // Arsip yang memakai karpet ini harus tetap dapat dibuka dan dicetak.
            $stmt = $pdo->prepare('DELETE FROM tb_karpet WHERE id_karpet=? AND NOT EXISTS (SELECT 1 FROM tb_estimasi WHERE id_karpet=?)');
            $stmt->execute([$id, $id]);
            if (!$stmt->rowCount()) throw new InvalidArgumentException('Karpet tidak dapat dihapus: sudah digunakan dalam riwayat estimasi atau sudah tidak tersedia.');
        } elseif ($action === 'save') {
            foreach (array_keys($form) as $key) {
                if (array_key_exists($key, $_POST)) $form[$key] = trim((string) $_POST[$key]);
            }
            if ($form['kode_karpet'] === '' || strlen($form['kode_karpet']) > 100 || $form['nama_karpet'] === '' || strlen($form['nama_karpet']) > 255 || !in_array($form['motif'], ['Polos','Bermotif'], true)) {
                throw new InvalidArgumentException('Isi kode, nama, dan motif karpet dengan benar.');
            }
            foreach (['lebar_roll'=>99999999.9999, 'harga_per_m_lari'=>9999999999999999.99, 'stok_meter_lari'=>9999999999.9999] as $key=>$max) {
                if (!is_numeric($form[$key]) || !is_finite((float)$form[$key]) || (float)$form[$key] < 0 || (float)$form[$key] > $max || ($key === 'lebar_roll' && (float)$form[$key] <= 0)) throw new InvalidArgumentException('Lebar harus lebih dari nol. Harga dan stok harus berupa angka nol atau positif dalam batas yang valid.');
            }
            $stmt = $pdo->prepare('SELECT id_karpet FROM tb_karpet WHERE kode_karpet=? AND id_karpet<>?');
            $stmt->execute([$form['kode_karpet'], $id]);
            if ($stmt->fetch()) throw new InvalidArgumentException('Kode karpet sudah digunakan. Gunakan kode lain.');
            $values = array_map(fn($key) => $form[$key], ['kode_karpet','nama_karpet','lebar_roll','motif','harga_per_m_lari','stok_meter_lari']);
            if ($id) {
                $stmt = $pdo->prepare('SELECT id_karpet FROM tb_karpet WHERE id_karpet=?');
                $stmt->execute([$id]);
                if (!$stmt->fetch()) throw new InvalidArgumentException('Karpet tidak ditemukan.');
                $values[] = $id;
                $pdo->prepare('UPDATE tb_karpet SET kode_karpet=?, nama_karpet=?, lebar_roll=?, motif=?, harga_per_m_lari=?, stok_meter_lari=? WHERE id_karpet=?')->execute($values);
            } else {
                $pdo->prepare('INSERT INTO tb_karpet (kode_karpet,nama_karpet,lebar_roll,motif,harga_per_m_lari,stok_meter_lari) VALUES (?,?,?,?,?,?)')->execute($values);
            }
        } else { throw new InvalidArgumentException('Aksi tidak valid.'); }
        header('Location: data_karpet.php?saved=1&search=' . urlencode($search)); exit;
    } catch (InvalidArgumentException $e) { $error = $e->getMessage(); }
}
$stmt = $pdo->prepare('SELECT * FROM tb_karpet WHERE kode_karpet LIKE ? OR nama_karpet LIKE ? OR motif LIKE ? ORDER BY id_karpet DESC');
$stmt->execute(array_fill(0, 3, '%' . $search . '%'));
$karpetList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Karpet - CV. Plastik Indah</title>
    <link rel="icon" type="image/png" href="assets/images/logo_estimasi.png">
    <link rel="stylesheet" href="assets/css/dash.css?v=20261123-sidebar2">
    <link rel="stylesheet" href="assets/css/data_karpet.css">
    <link rel="stylesheet" href="assets/css/app-theme.css?v=20261123-1">
    <link rel="stylesheet" href="assets/css/form-polish.css?v=20261124-1">
</head>
<body>
    <div class="app-layout">
        <?php $activePage = 'data_karpet'; require __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-body">
            <?php require __DIR__ . '/includes/app_toolbar.php'; ?>
            <h1 class="main-title">Data Karpet</h1>
            <p class="breadcrumb">Kelola katalog, harga, dan ketersediaan karpet
                perusahaan.</p>

            <?php if ($error): ?><p class="karpet-alert error" role="alert"><?= quotation_escape($error) ?></p><?php endif; ?>
            <?php if (isset($_GET['saved'])): ?><p class="karpet-alert" role="status">Perubahan data karpet berhasil disimpan.</p><?php endif; ?>
            <div class="karpet-grid">
                <!-- Form Tambah -->
                <div class="card-box">
                    <h3 class="box-title"><?= $editId ? 'Ubah Data Karpet' : 'Tambah Jenis Karpet Roll' ?></h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="csrf" value="<?= quotation_token() ?>">
                        <input type="hidden" name="id_karpet" value="<?= $editId ?>">
                        <div class="form-group-k">
                            <label>Kode Karpet</label>
                            <input type="text" name="kode_karpet" value="<?= quotation_escape($form['kode_karpet']) ?>"
                                placeholder="Misal: KRP-05" required>
                        </div>
                        <div class="form-group-k">
                            <label>Nama Karpet</label>
                            <input type="text" name="nama_karpet" value="<?= quotation_escape($form['nama_karpet']) ?>"
                                placeholder="Misal: Santana Blue Pattern" required>
                        </div>
                        <div class="form-group-k">
                            <label>Lebar Roll (Meter)</label>
                            <input type="number" step="0.0001" min="0.0001" name="lebar_roll" value="<?= quotation_escape($form['lebar_roll']) ?>"
                                required>
                        </div>
                        <div class="form-group-k">
                            <label>Motif Karpet</label>
                            <select name="motif" required>
                                <option value="Polos" <?= $form['motif'] === 'Polos' ? 'selected' : '' ?>>Polos</option>
                                <option value="Bermotif" <?= $form['motif'] === 'Bermotif' ? 'selected' : '' ?>>Bermotif</option>
                            </select>
                        </div>
                        <div class="form-group-k">
                            <label>Harga per Meter Panjang / Meter Lari (Rp)</label>
                            <input type="number" min="0" step="0.01" name="harga_per_m_lari" value="<?= quotation_escape($form['harga_per_m_lari']) ?>"
                                placeholder="Contoh: 480000" required>
                        </div>
                        <div class="form-group-k">
                            <label>Stok Meter Lari Tersedia (m)</label>
                            <input type="number" step="0.0001" min="0" name="stok_meter_lari"
                                value="<?= quotation_escape($form['stok_meter_lari']) ?>" required>
                        </div>
                        <button type="submit" class="btn-add">Simpan Data Karpet</button>
                        <?php if ($editId): ?><a class="karpet-cancel" href="data_karpet.php?search=<?= urlencode($search) ?>">Batal mengubah</a><?php endif; ?>
                    </form>
                </div>

                <!-- Tabel Data -->
                <div class="card-box">
                    <h3 class="box-title">Daftar Karpet CV. Plastik Indah</h3>
                    <form method="get" class="karpet-search">
                        <input type="search" name="search" aria-label="Cari karpet" placeholder="Cari kode, nama, atau motif…" value="<?= quotation_escape($search) ?>">
                        <button type="submit">Cari</button>
                        <?php if ($search !== ''): ?><a href="data_karpet.php">Reset</a><?php endif; ?>
                    </form>
                    <p class="karpet-note"><?= count($karpetList) ?> karpet ditemukan. Karpet yang sudah digunakan dalam estimasi tidak dapat dihapus.</p>
                    <div class="karpet-table-wrap"><table class="table-custom">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Karpet</th>
                                <th>Lebar</th>
                                <th>Motif</th>
                                <th>Harga / Meter Lari</th>
                                <th>Stok Tersedia</th><th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$karpetList): ?><tr><td colspan="7">Tidak ada karpet yang sesuai.</td></tr><?php endif; ?>
                            <?php foreach ($karpetList as $k): ?>
                            <?php
                            // Mendukung nama kolom baru maupun lama agar tidak error
                            $hargaLari =
                                $k['harga_per_m_lari'] ?? ($k['harga_per_m2'] ?? 0);
                            $stokLari = $k['stok_meter_lari'] ?? ($k['stok_m2'] ?? 0);
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars( $k['kode_karpet'] ) ?></strong></td>
                                <td><?= htmlspecialchars($k['nama_karpet']) ?></td>
                                <td><?= number_format($k['lebar_roll'], 2) ?> m</td>
                                <td><span
                                        class="badge-m <?= strtolower( $k['motif'] ) ?>"><?= htmlspecialchars($k['motif']) ?></span>
                                </td>
                                <td>Rp <?= number_format( $hargaLari, 0, ',', '.' ) ?> / m</td>
                                <td><strong><?= number_format( $stokLari, 1 ) ?> m lari</strong></td>
                                <td><div class="karpet-actions">
                                    <a href="data_karpet.php?edit=<?= (int)$k['id_karpet'] ?>&search=<?= urlencode($search) ?>">Ubah</a>
                                    <form method="post" onsubmit="return confirm('Hapus karpet ini? Tindakan ini tidak dapat dibatalkan.')">
                                        <input type="hidden" name="csrf" value="<?= quotation_token() ?>">
                                        <input type="hidden" name="id_karpet" value="<?= (int)$k['id_karpet'] ?>">
                                        <button name="action" value="delete" class="karpet-delete">Hapus</button>
                                    </form>
                                </div></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
