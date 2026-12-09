<?php
// Nilai database dipertahankan agar arsip lama tetap kompatibel.
function project_status_labels(): array
{
    return [
        'Estimasi' => 'Penawaran / belum berjalan',
        'Diproses' => 'Diproses / belum lunas',
        'Selesai' => 'Selesai & lunas',
        'Dibatalkan' => 'Tidak jadi / ditolak',
    ];
}

function project_status_label(string $status): string
{
    return project_status_labels()[$status] ?? $status;
}

// Seluruh rincian dalam satu penawaran selalu mengikuti status yang sama.
function project_update_status(PDO $pdo, int $id, string $status, ?int $customer = null): void
{
    if (!isset(project_status_labels()[$status])) throw new InvalidArgumentException('Status proyek tidak valid.');
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id_penawaran, id_customer FROM tb_estimasi WHERE id_estimasi=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || ($customer !== null && (int)$row['id_customer'] !== $customer)) throw new InvalidArgumentException('Proyek tidak ditemukan.');
        if ($row['id_penawaran']) {
            $lock = $pdo->prepare('SELECT id_penawaran FROM tb_penawaran WHERE id_penawaran=? FOR UPDATE');
            $lock->execute([$row['id_penawaran']]);
            if (!$lock->fetch()) throw new InvalidArgumentException('Penawaran tidak ditemukan.');
            $pdo->prepare('UPDATE tb_estimasi SET status_proyek=? WHERE id_penawaran=?')->execute([$status, $row['id_penawaran']]);
        } else {
            $pdo->prepare('UPDATE tb_estimasi SET status_proyek=? WHERE id_estimasi=?')->execute([$status, $id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
