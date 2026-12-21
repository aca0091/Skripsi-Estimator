<?php
require __DIR__ . '/../customer_helpers.php';

// In-memory fixtures keep application data untouched.
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE tb_customer (id_customer INTEGER PRIMARY KEY, nama_customer TEXT, tanggal_daftar TEXT)');
$pdo->exec('CREATE TABLE tb_estimasi (id_customer INTEGER, tanggal_estimasi TEXT, id_karpet INTEGER, metode_pemasangan TEXT, status_proyek TEXT, total_biaya INTEGER)');
$pdo->exec("INSERT INTO tb_customer VALUES (1,'Lama','2026-11-01'),(2,'Baru','2026-12-01'),(3,'Tanpa proyek','2026-12-02'),(4,'Di luar periode','2026-11-01')");
$pdo->exec("INSERT INTO tb_estimasi VALUES
    (1,'2026-11-30',1,'Permanen','Selesai',900),
    (1,'2026-12-01',1,'Permanen','Selesai',100),
    (1,'2026-12-21',2,'Disambung','Estimasi',200),
    (1,'2026-12-22',1,'Permanen','Selesai',800),
    (2,'2026-12-10',1,'Permanen','Selesai',300),
    (4,'2026-11-30',1,'Permanen','Selesai',700)");

function verify_report($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$report = customer_report($pdo, '2026-12-01', '2026-12-21');
verify_report($report['total'] === 2 && $report['active'] === 2 && $report['new'] === 1 && $report['repeat'] === 1, 'Ringkasan periode tidak sesuai');
verify_report((int) $report['rows'][0]['jumlah_periode'] === 2 && (int) $report['rows'][0]['nilai_periode'] === 300, 'Batas tanggal atau nilai proyek salah');
foreach ([[1, '', ''], [0, 'Permanen', ''], [0, '', 'Selesai'], [1, 'Permanen', 'Selesai']] as [$carpet, $method, $status]) {
    $report = customer_report($pdo, '2026-12-01', '2026-12-21', $carpet, $method, $status);
    verify_report($report['total'] === 2 && $report['repeat'] === 0, 'Kategori masih memakai riwayat di luar filter');
    verify_report(array_sum(array_column($report['rows'], 'nilai_periode')) == 400, 'Nilai tidak mengikuti filter');
}
$report = customer_report($pdo, '2026-12-01', '2026-12-21', 99);
verify_report($report['rows'] === [] && $report['total'] === 0 && $report['new'] === 0 && $report['repeat'] === 0, 'Filter kosong masih menampilkan customer');
echo "PASS: date boundaries, customer counts, filtered totals/categories, carpet/method/status filters, empty results.\n";
