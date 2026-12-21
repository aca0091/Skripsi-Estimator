<section class="customer-card">
    <h2>Rekap Customer</h2>
    <p class="customer-note">
        Periode: <?= date('d/m/Y', strtotime($tglMulai)) ?> – <?= date('d/m/Y', strtotime($tglSelesai)) ?>
    </p>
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
                    <th>Jumlah Proyek</th>
                    <th>Total Proyek</th>
                    <th>Total Estimasi</th>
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
        Data yang ditampilkan adalah data hasil filter di halaman laporan ini.
    </p>
</section>
