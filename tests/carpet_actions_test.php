<?php
// Temporary tables disappear at disconnect; no application rows are modified.
if ($argc === 1) {
    foreach (['create','edit','search','delete','used','invalid','duplicate','csrf'] as $case) {
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($case), $code);
        if ($code) exit($code);
    }
    exit;
}
require __DIR__ . '/../require.php';
$pdo->exec('CREATE TEMPORARY TABLE tb_karpet (id_karpet INT AUTO_INCREMENT PRIMARY KEY, kode_karpet VARCHAR(100), nama_karpet VARCHAR(255), lebar_roll DECIMAL(12,4), motif VARCHAR(100), harga_per_m_lari DECIMAL(18,2), stok_meter_lari DECIMAL(14,4))');
$pdo->exec('CREATE TEMPORARY TABLE tb_estimasi (id_estimasi INT PRIMARY KEY, id_karpet INT)');
$pdo->exec("INSERT INTO tb_karpet VALUES (1,'TEST','Karpet Awal',4,'Polos',100,20),(2,'USED','Karpet Arsip',4,'Polos',200,10)");
$pdo->exec('INSERT INTO tb_estimasi VALUES (1,2)');
$_SESSION = ['user_logged_in'=>true,'user_role'=>'karyawan','user_id'=>1,'quotation_csrf'=>'test'];
$_GET = [];
$_POST = ['csrf'=>'test','action'=>'save','id_karpet'=>0,'kode_karpet'=>'NEW','nama_karpet'=>'Karpet Baru','lebar_roll'=>'3.5','motif'=>'Bermotif','harga_per_m_lari'=>'125.50','stok_meter_lari'=>'12.5'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$case = $argv[1];
if ($case === 'edit') { $_POST['id_karpet']=1; $_GET['edit']=1; }
if ($case === 'search') { $_SERVER['REQUEST_METHOD']='GET'; $_GET['search']='USED'; }
if ($case === 'delete' || $case === 'used') { $_POST['action']='delete'; $_POST['id_karpet']=$case === 'used' ? 2 : 1; }
if ($case === 'invalid') $_POST['lebar_roll']='-2';
if ($case === 'duplicate') $_POST['kode_karpet']='TEST';
if ($case === 'csrf') $_POST['csrf']='wrong';
ob_start();
register_shutdown_function(function () use ($pdo, $case) {
    $html = ob_get_clean();
    $rows = $pdo->query('SELECT * FROM tb_karpet ORDER BY id_karpet')->fetchAll();
    $ok = match($case) {
        'create' => count($rows) === 3 && $rows[2]['nama_karpet'] === 'Karpet Baru',
        'edit' => count($rows) === 2 && $rows[0]['nama_karpet'] === 'Karpet Baru' && (float)$rows[0]['harga_per_m_lari'] === 125.5,
        'search' => str_contains($html,'Karpet Arsip') && !str_contains($html,'Karpet Awal'),
        'delete' => count($rows) === 1 && (int)$rows[0]['id_karpet'] === 2,
        'used' => count($rows) === 2 && str_contains($html,'tidak dapat dihapus'),
        'invalid' => count($rows) === 2 && str_contains($html,'Lebar harus'),
        'duplicate' => count($rows) === 2 && str_contains($html,'Kode karpet sudah digunakan'),
        'csrf' => count($rows) === 2 && http_response_code() === 403,
    };
    echo ($ok ? 'PASS' : 'FAIL') . ': carpet ' . $case . "\n";
    if (!$ok) exit(1);
});
require __DIR__ . '/../data_karpet.php';
