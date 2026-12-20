<section class="customer-card">
    <h2>Rekap Customer</h2>
    <div class="customer-metrics">
        <div><strong><?= $customerReport['total'] ?></strong>Total Customer</div>
        <div><strong><?= $customerReport['new'] ?></strong>Customer Baru</div>
        <div><strong><?= $customerReport['active'] ?></strong>Customer Berproyek</div>
        <div><strong><?= $customerReport['repeat'] ?></strong>Customer Berulang</div>
    </div>
    <div class="customer-table-wrap">
        <table class="customer-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Jumlah Proyek Sesuai Pilihan</th>
                    <th>Total Proyek hingga Tanggal Akhir</th>
                    <th>Total Estimasi Sesuai Pilihan</th>
                    <th>Kategori Customer</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customerReport['rows'] as $c): ?><tr>
                    <td><?= customer_escape( $c['nama_customer'] ) ?> (#<?= (int) $c['id_customer'] ?>)</td>
                    <td><?= (int) $c[ 'jumlah_periode' ] ?></td>
                    <td><?= (int) $c['jumlah_total'] ?></td>
                    <td>Rp <?= number_format( $c['nilai_periode'], 0, ',', '.' ) ?></td>
                    <td><?= $c['jumlah_total'] > 1
                    ? 'Customer Berulang'
                    : ($c['jumlah_total'] == 1
                        ? 'Customer dengan 1 Proyek'
                        : 'Belum Ada Proyek') ?></td>
                </tr><?php endforeach; ?>
                <?php if ( !$customerReport['rows'] ): ?><tr>
                    <td colspan="5">Belum ada customer sampai akhir periode ini.</td>
                </tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="customer-note">
        &ldquo;Sesuai Pilihan&rdquo; mengikuti rentang tanggal, status proyek, karpet, dan metode pemasangan yang dipilih pada laporan.
        Total proyek dan kategori customer dihitung dari seluruh riwayat proyek hingga tanggal akhir yang dipilih.
        Customer berulang adalah customer yang memiliki lebih dari satu proyek.
    </p>
</section>
