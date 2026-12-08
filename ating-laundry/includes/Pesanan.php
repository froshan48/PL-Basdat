<?php
class Pelanggan
{
    public static function findOrCreate(string $nama, string $hp, ?string $alamat): string
    {
        $row = Database::one(
            'SELECT id_pelanggan, alamat FROM pelanggan WHERE LOWER(nama_pelanggan) = LOWER(?) AND no_hp = ? LIMIT 1',
            [$nama, $hp]
        );
        if ($row) {
            if ($alamat && !$row['alamat']) {
                Database::run('UPDATE pelanggan SET alamat = ? WHERE id_pelanggan = ?', [$alamat, $row['id_pelanggan']]);
            }
            return $row['id_pelanggan'];
        }
        $id = next_id('pelanggan', 'id_pelanggan', 'C', 3);
        Database::run(
            'INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, tanggal_daftar) VALUES (?,?,?,?,?)',
            [$id, $nama, $hp, $alamat ?: null, date('Y-m-d')]
        );
        return $id;
    }
}

class Pesanan
{
    /**
     * $in: id_pelanggan | (nama,no_hp,alamat), sumber, id_petugas, catatan,
     *      biaya_antar_jemput, items => [['id_layanan'=>..,'jumlah'=>..], ...]
     * Mengembalikan ['id'=>..., 'nota'=>...]. Melempar RuntimeException bila data tidak valid.
     */
    public static function create(array $in): array
    {
        $sumber = $in['sumber'] ?? 'admin';
        if ($sumber === 'admin' && empty($in['id_petugas'])) {
            throw new RuntimeException('Pesanan dari dashboard wajib memiliki petugas penerima.');
        }
        if (empty($in['items'])) throw new RuntimeException('Pilih minimal satu layanan.');

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $idPel = $in['id_pelanggan'] ?? Pelanggan::findOrCreate($in['nama'], $in['no_hp'], $in['alamat'] ?? null);
            $id = next_id('pesanan', 'id_pesanan', 'P', 3);
            $nota = new_nota();
            Database::run(
                'INSERT INTO pesanan (id_pesanan,no_nota,id_pelanggan,id_petugas,sumber_pesanan,tanggal_masuk,status_pesanan,biaya_antar_jemput,catatan)
                 VALUES (?,?,?,?,?,NOW(),?,?,?)',
                [$id, $nota, $idPel, $in['id_petugas'] ?: null, $sumber, 'diterima',
                 (float)($in['biaya_antar_jemput'] ?? 0), ($in['catatan'] ?? '') ?: null]
            );
            [$total, $jam] = self::saveItems($id, $in['items']);
            Database::run(
                'UPDATE pesanan SET total_biaya = ?, estimasi_selesai = DATE_ADD(tanggal_masuk, INTERVAL ? HOUR) WHERE id_pesanan = ?',
                [$total, $jam, $id]
            );
            $pdo->commit();
            return ['id' => $id, 'nota' => $nota];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(string $id, array $in): void
    {
        $old = Database::one('SELECT * FROM pesanan WHERE id_pesanan = ?', [$id]);
        if (!$old) throw new RuntimeException('Pesanan tidak ditemukan.');
        if ($old['sumber_pesanan'] === 'admin' && empty($in['id_petugas'])) {
            throw new RuntimeException('Pesanan dari dashboard wajib memiliki petugas penerima.');
        }
        if (empty($in['items'])) throw new RuntimeException('Pilih minimal satu layanan.');

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $idPel = $in['id_pelanggan'] ?? Pelanggan::findOrCreate($in['nama'], $in['no_hp'], $in['alamat'] ?? null);
            // harga lama dipertahankan untuk layanan yang sama (snapshot harga)
            $oldPrice = [];
            foreach (Database::all('SELECT id_layanan, harga_satuan FROM detail_pesanan WHERE id_pesanan = ?', [$id]) as $r) {
                $oldPrice[$r['id_layanan']] = (float)$r['harga_satuan'];
            }
            Database::run('DELETE FROM detail_pesanan WHERE id_pesanan = ?', [$id]);
            [$total, $jam] = self::saveItems($id, $in['items'], $oldPrice);

            $status = $in['status'] ?? $old['status_pesanan'];
            $diambil = $old['tanggal_diambil'];
            if ($status === 'diambil' && !$diambil) $diambil = date('Y-m-d H:i:s');
            if ($status !== 'diambil') $diambil = null;

            Database::run(
                'UPDATE pesanan SET id_pelanggan=?, id_petugas=?, status_pesanan=?, tanggal_diambil=?, total_biaya=?,
                        biaya_antar_jemput=?, catatan=?, estimasi_selesai=DATE_ADD(tanggal_masuk, INTERVAL ? HOUR)
                 WHERE id_pesanan=?',
                [$idPel, $in['id_petugas'] ?: null, $status, $diambil, $total,
                 (float)($in['biaya_antar_jemput'] ?? 0), ($in['catatan'] ?? '') ?: null, $jam, $id]
            );
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function setStatus(string $id, string $status): void
    {
        if (!isset(STATUS_LABEL[$status])) throw new RuntimeException('Status tidak valid.');
        Database::run(
            'UPDATE pesanan SET status_pesanan = ?, tanggal_diambil = ? WHERE id_pesanan = ?',
            [$status, $status === 'diambil' ? date('Y-m-d H:i:s') : null, $id]
        );
    }

    /** Mengembalikan pesan error, atau null bila berhasil dihapus. */
    public static function delete(string $id): ?string
    {
        $n = (int)Database::val(
            'SELECT (SELECT COUNT(*) FROM pembayaran WHERE id_pesanan = ?) + (SELECT COUNT(*) FROM proses_cucian WHERE id_pesanan = ?)',
            [$id, $id]
        );
        if ($n > 0) return 'Pesanan tidak dapat dihapus karena sudah memiliki pembayaran atau proses cucian. Ubah statusnya saja.';
        Database::run('DELETE FROM pesanan WHERE id_pesanan = ?', [$id]);   // detail ikut terhapus (CASCADE)
        return null;
    }

    public static function find(string $id): ?array
    {
        return Database::one(
            'SELECT p.*, pl.nama_pelanggan, pl.no_hp, pl.alamat, pt.nama_petugas,
                    (SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE id_pesanan = p.id_pesanan) AS dibayar
             FROM pesanan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
             LEFT JOIN petugas pt ON pt.id_petugas = p.id_petugas WHERE p.id_pesanan = ?',
            [$id]
        );
    }

    public static function items(string $id): array
    {
        return Database::all(
            'SELECT d.*, l.nama_layanan, l.satuan FROM detail_pesanan d JOIN layanan l ON l.id_layanan = d.id_layanan
             WHERE d.id_pesanan = ? ORDER BY d.id_detail',
            [$id]
        );
    }

    private static function saveItems(string $id, array $items, array $oldPrice = []): array
    {
        $total = 0.0; $jam = 0; $seen = [];
        foreach ($items as $it) {
            $lid = (string)($it['id_layanan'] ?? '');
            if ($lid === '' || isset($seen[$lid])) continue;
            $seen[$lid] = true;
            $l = Database::one('SELECT * FROM layanan WHERE id_layanan = ?', [$lid]);
            if (!$l) throw new RuntimeException('Layanan tidak valid.');
            if (!$l['status_aktif'] && !isset($oldPrice[$lid])) throw new RuntimeException('Layanan "' . $l['nama_layanan'] . '" sedang tidak aktif.');
            $qty = max(0.0, (float)str_replace(',', '.', (string)($it['jumlah'] ?? 0)));
            $harga = $oldPrice[$lid] ?? (float)$l['harga'];
            $sub = round($qty * $harga, 2);
            Database::run(
                'INSERT INTO detail_pesanan (id_detail,id_pesanan,id_layanan,jumlah,harga_satuan,subtotal) VALUES (?,?,?,?,?,?)',
                [next_id('detail_pesanan', 'id_detail', 'D', 3), $id, $lid, $qty, $harga, $sub]
            );
            $total += $sub;
            $jam = max($jam, (int)$l['estimasi_durasi_jam']);
        }
        if (!$seen) throw new RuntimeException('Pilih minimal satu layanan.');
        return [$total, $jam];
    }
}
