<?php
// Run with MAMP PHP CLI. Temporary tables isolate all writes from application data.
require __DIR__ . '/../config_database.php';
require __DIR__ . '/../project_status.php';
$pdo->exec('CREATE TEMPORARY TABLE tb_penawaran (id_penawaran INT PRIMARY KEY)');
$pdo->exec('CREATE TEMPORARY TABLE tb_estimasi (id_estimasi INT PRIMARY KEY, id_penawaran INT NULL, id_customer INT, status_proyek VARCHAR(30))');
$pdo->exec('INSERT INTO tb_penawaran VALUES (10)');
$pdo->exec("INSERT INTO tb_estimasi VALUES (1,10,7,'Estimasi'),(2,10,7,'Estimasi'),(3,NULL,8,'Estimasi')");
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
foreach (array_keys(project_status_labels()) as $status) {
    project_update_status($pdo, 1, $status, 7);
    $rows = $pdo->query('SELECT status_proyek FROM tb_estimasi WHERE id_penawaran=10')->fetchAll(PDO::FETCH_COLUMN);
    verify($rows === [$status, $status], 'Status grup tidak sinkron');
}
project_update_status($pdo, 3, 'Selesai');
verify($pdo->query('SELECT status_proyek FROM tb_estimasi WHERE id_estimasi=3')->fetchColumn() === 'Selesai', 'Status mandiri gagal');
foreach ([[1, 'INVALID', 7], [1, 'Selesai', 8], [999, 'Selesai', null]] as [$id, $status, $customer]) {
    try { project_update_status($pdo, $id, $status, $customer); throw new RuntimeException('Input salah diterima'); }
    catch (InvalidArgumentException $e) { verify(!$pdo->inTransaction(), 'Transaksi tidak dibatalkan'); }
}
verify($pdo->query('SELECT status_proyek FROM tb_estimasi WHERE id_estimasi=1')->fetchColumn() === 'Dibatalkan', 'Input salah mengubah data');
echo "PASS: group updates, standalone project, invalid status, customer ownership, missing project, rollback.\n";
