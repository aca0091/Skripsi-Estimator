<?php
// laporan.php
require_once __DIR__ . '/auth.php';
check_page_access('laporan.php');
require_once __DIR__ . '/require.php';
require_once __DIR__ . '/customer_helpers.php';

// Filter parameter
$tglMulai = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : date('Y-m-01');
$tglSelesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : date('Y-m-d');
$filterKarpet = isset($_GET['id_karpet']) ? (int) $_GET['id_karpet'] : 0;
$filterMetode = isset($_GET['metode']) ? $_GET['metode'] : '';

// Data dropdown karpet
$stmtKarpet = $pdo->query('SELECT * FROM tb_karpet ORDER BY nama_karpet ASC');
$karpets = $stmtKarpet->fetchAll();

// Query laporan agregasi
$sql = "
    SELECT e.*, r.nama_ruangan, c.nama_customer AS nama_pelanggan, k.nama_karpet, k.lebar_roll, k.harga_per_m_lari, u.nama_lengkap AS nama_admin
    FROM tb_estimasi e
    JOIN tb_customer c ON c.id_customer=e.id_customer
    JOIN tb_ruangan r ON e.id_ruangan = r.id_ruangan
    JOIN tb_karpet k ON e.id_karpet = k.id_karpet
    JOIN tb_user u ON e.id_user = u.id_user
    WHERE e.tanggal_estimasi BETWEEN ? AND ?
";
$params = [$tglMulai, $tglSelesai];
$filterStatus = (string) ($_GET['status'] ?? '');
if (!isset(project_status_labels()[$filterStatus])) $filterStatus = '';
if ($filterStatus !== '') {
    $sql .= ' AND e.status_proyek=?';
    $params[] = $filterStatus;
}


if ($filterKarpet > 0) {
    $sql .= ' AND e.id_karpet = ?';
    $params[] = $filterKarpet;
}

if ($filterMetode !== '') {
    $sql .= ' AND e.metode_pemasangan = ?';
    $params[] = $filterMetode;
}

$sql .= ' ORDER BY e.tanggal_estimasi DESC, e.id_estimasi DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataLaporan = $stmt->fetchAll();
$customerReport = customer_report(
    $pdo,
    $tglMulai,
    $tglSelesai,
    $filterKarpet,
    $filterMetode,
    $filterStatus
);

// Hitung total akumulasi
$totProyek = count($dataLaporan);
$totMeterLari = 0;
$totLuasBersih = 0;
$totWaste = 0;
$totBiaya = 0;
$totLunas = 0;

foreach ($dataLaporan as $row) {
    $totMeterLari += $row['total_meter_lari'];
    $totLuasBersih += $row['total_luas'];
    $totWaste += $row['luas_waste'];
    $totBiaya += $row['total_biaya'];
    if ($row['status_proyek'] === 'Selesai') $totLunas += $row['total_biaya'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Estimasi - Carpet Estimator</title>
    <link rel="icon" type="image/png" href="assets/images/logo_estimasi.png">
    <link rel="stylesheet" href="assets/css/dash.css?v=20261123-sidebar2">
    <link rel="stylesheet" href="assets/css/laporan.css">
    <link rel="stylesheet" href="assets/css/customer.css">
    <link rel="stylesheet" href="assets/css/app-theme.css?v=20261123-1">
    <link rel="stylesheet" href="assets/css/form-polish.css?v=20261124-1">
    <link rel="stylesheet" href="assets/css/report-details.css?v=20261209-1">
    <script src="assets/js/report-details.js?v=20261209-1" defer></script>
</head>
<body class="report-page">
    <div class="app-layout">
        <!-- SIDEBAR -->
        <?php $activePage = 'laporan'; require __DIR__ . '/includes/sidebar.php'; ?>

        <!-- MAIN BODY -->
        <main class="main-body">
            <?php require __DIR__ . '/includes/app_toolbar.php'; ?>
            <h1 class="main-title">Laporan</h1>
            <p class="breadcrumb">Pantau nilai proyek, penggunaan material, dan
                perkembangan customer.</p>

            <!-- FORM FILTER PERIODE & KRITERIA -->
            <div class="report-filter-card">
                <form method="GET" class="filter-form-grid">
                    <div class="filter-item"><label>Status proyek</label><select name="status">
                        <option value="">Semua status</option>
                        <?php foreach (project_status_labels() as $value=>$label): ?><option value="<?= $value ?>" <?= $filterStatus === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
                    </select></div>
                    <div class="filter-item">
                        <label>Periode Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" value="<?= htmlspecialchars( $tglMulai ) ?>"
                            required>
                    </div>
                    <div class="filter-item">
                        <label>Sampai Tanggal</label>
                        <input type="date" name="tgl_selesai" value="<?= htmlspecialchars( $tglSelesai ) ?>"
                            required>
                    </div>
                    <div class="filter-item">
                        <label>Katalog Karpet</label>
                        <select name="id_karpet">
                            <option value="0">-- Semua Karpet --</option>
                            <?php foreach ($karpets as $k): ?>
                            <option value="<?= $k[ 'id_karpet' ] ?>" <?= $filterKarpet == $k['id_karpet'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_karpet']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-item">
                        <label>Metode Pemasangan</label>
                        <select name="metode">
                            <option value="">-- Semua Metode --</option>
                            <option value="Disambung" <?= $filterMetode === 'Disambung' ? 'selected' : '' ?>>Di-Sambung Saja
                            </option>
                            <option value="Permanen" <?= $filterMetode === 'Permanen' ? 'selected' : '' ?>>Pasang Permanen
                            </option>
                        </select>
                    </div>
                    <div class="btn-filter-group">
                        <button type="submit" class="btn-filter btn-filter-submit">Filter
                            Data</button>
                        <a href="laporan.php"
                            class="btn-filter btn-filter-reset">Reset</a>
                    </div>
                </form>
            </div>

            <!-- METRIK RINGKASAN REKAP -->
            <div class="rekap-summary-grid">
                <div class="rekap-card">
                    <div class="rekap-label">Total Proyek Estimasi</div>
                    <div class="rekap-val"><?= number_format($totProyek) ?> Proyek</div>
                    <div class="rekap-sub">Tercatat dalam periode terpilih</div>
                </div>
                <div class="rekap-card">
                    <div class="rekap-label">Kebutuhan Bahan Roll</div>
                    <div class="rekap-val" style="color: #2563eb;"><?= number_format( $totMeterLari, 1 ) ?> m
                    </div>
                    <div class="rekap-sub">Total meter lari pemotongan roll</div>
                </div>
                <div class="rekap-card">
                    <div class="rekap-label">Total Luas Bersih</div>
                    <div class="rekap-val" style="color: #10b981;"><?= number_format( $totLuasBersih, 1 ) ?> m²
                    </div>
                    <div class="rekap-sub">Sisa bahan (waste): <?= number_format( $totWaste, 1 ) ?> m²</div>
                </div>
                <div class="rekap-card">
                    <div class="rekap-label">Akumulasi Nilai Estimasi</div>
                    <div class="rekap-val" style="color: #a31d24;">Rp <?= number_format( $totBiaya, 0, ',', '.' ) ?>
                    </div>
                    <div class="rekap-sub">Total estimasi biaya neto</div>
                </div>
            </div>

            <?php require __DIR__ . '/includes/customer_report.php'; ?>
            <!-- TABEL DATA LAPORAN -->
            <div class="card-box">
                <div
                    class="report-table-heading">
                    <h3 class="box-title" style="margin-bottom: 0;">Rincian Transaksi
                        Estimasi</h3>
                    <a href="cetak_laporan.php?tgl_mulai=<?= urlencode( $tglMulai ) ?>&tgl_selesai=<?= urlencode( $tglSelesai ) ?>&id_karpet=<?= $filterKarpet ?>&metode=<?= urlencode( $filterMetode ) ?>&status=<?= urlencode($filterStatus) ?>"
                        target="_blank" class="btn-print-report">
                        <svg class="ui-icon" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7"
                            stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <path d="M6 9V3h12v6M6 17H3v-7h18v7h-3M6 14h12v7H6z" />
                        </svg> Cetak Rekapitulasi Laporan (PDF)
                    </a>
                </div>

                <div class="table-report-wrapper">
                    <table class="table-report report-compact">
                        <thead><tr><th>Estimasi / Tanggal</th><th>Pelanggan</th><th>Status proyek</th><th>Total Biaya</th><th>Detail</th></tr></thead>
                        <tbody>
                        <?php if (!$dataLaporan): ?><tr><td colspan="5" class="report-empty">Tidak ditemukan data estimasi pada filter yang dipilih.</td></tr><?php endif; ?>
                        <?php foreach ($dataLaporan as $index => $row): ?>
                            <tr>
                                <td data-label="Estimasi"><strong><?= customer_escape($row['kode_estimasi']) ?></strong><small class="report-date"><?= date('d/m/Y', strtotime($row['tanggal_estimasi'])) ?></small></td>
                                <td data-label="Pelanggan"><?= customer_escape($row['nama_pelanggan']) ?></td>
                                <td data-label="Status"><span class="report-status status-<?= customer_escape($row['status_proyek']) ?>"><?= customer_escape(project_status_label($row['status_proyek'])) ?></span></td>
                                <td data-label="Total Biaya"><strong>Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></strong></td>
                                <td data-label="Detail"><button type="button" class="report-detail-button" data-report-detail="report-detail-<?= $index ?>" aria-label="Detail estimasi <?= customer_escape($row['kode_estimasi']) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><span>Detail</span></button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><td colspan="3">Total keseluruhan</td><td colspan="2">Rp <?= number_format($totBiaya, 0, ',', '.') ?></td></tr></tfoot>
                    </table>
                </div>
            </div>
            <dialog id="report-detail-modal" class="report-detail-modal" aria-labelledby="report-detail-title">
                <div class="report-modal-heading"><h2 id="report-detail-title">Detail Estimasi</h2><button type="button" data-close-report aria-label="Tutup detail" class="report-modal-close">×</button></div>
                <div id="report-detail-content"></div>
                <div class="report-modal-footer"><button type="button" class="report-detail-button" data-close-report>Tutup</button></div>
            </dialog>
            <?php foreach ($dataLaporan as $index => $row): ?>
            <template id="report-detail-<?= $index ?>">
                <p class="report-detail-code"><?= customer_escape($row['kode_estimasi']) ?></p>
                <dl class="report-detail-grid">
                <?php
                $details = [
                    'Tanggal' => date('d/m/Y', strtotime($row['tanggal_estimasi'])),
                    'Pelanggan' => $row['nama_pelanggan'],
                    'Status proyek' => project_status_label($row['status_proyek']),
                    'Ruangan' => $row['nama_ruangan'],
                    'Karpet Roll' => $row['nama_karpet'],
                    'Lebar Roll' => number_format($row['lebar_roll'], 2) . ' m',
                    'Arah pemasangan' => $row['arah_pemasangan'],
                    'Metode pemasangan' => $row['metode_pemasangan'],
                    'Kebutuhan Roll' => number_format($row['total_meter_lari'], 1) . ' m lari',
                    'Luas bersih' => number_format($row['total_luas'], 1) . ' m²',
                    'Sambung / Obras' => $row['metode_pemasangan'] === 'Disambung' ? number_format($row['total_sambungan'], 1) . ' m / ' . number_format($row['total_obras'], 1) . ' m' : 'Full Lem',
                    'Sisa (Waste)' => number_format($row['luas_waste'], 1) . ' m²',
                ];
                foreach ($details as $label => $value): ?>
                    <div><dt><?= customer_escape($label) ?></dt><dd><?= customer_escape($value) ?></dd></div>
                <?php endforeach; ?>
                </dl>
                <div class="report-detail-total"><span>Total biaya</span><strong>Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></strong></div>
            </template>
            <?php endforeach; ?>
        </main>
    </div>
</body>
</html>
