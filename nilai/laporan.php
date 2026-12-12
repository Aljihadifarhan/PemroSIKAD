<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('nilai', 'view');

$pdo = getDbConnection();

// hitungNilaiAkhir(), tentukanPredikat(), dan kelompokkanNilaiPerEntitas()
// sekarang jadi satu sumber kebenaran di includes/functions.php — dipakai
// bersama oleh halaman ini dan dashboard.php (distribusi predikat sekolah).
function kelompokkanPerMapel(array $rows): array
{
    return kelompokkanNilaiPerEntitas($rows, 'mapel_id');
}

$tahunOptions = $pdo->query('SELECT DISTINCT tahun_ajaran FROM nilai ORDER BY tahun_ajaran DESC')->fetchAll(PDO::FETCH_COLUMN);

// Siswa hanya bisa membuka laporannya sendiri; guru/admin memilih siswa lewat
// pencarian nama/NIS (bukan dropdown, supaya tetap usable untuk ratusan siswa).
$siswaId = isSiswaRole() ? currentSiswaId() : (int) ($_GET['siswa_id'] ?? 0);
$q = isSiswaRole() ? '' : trim($_GET['q'] ?? '');
$kelasId = isSiswaRole() ? 0 : (int) ($_GET['kelas_id'] ?? 0);
$listMode = $q !== '' || $kelasId > 0;
$kelasOptions = $pdo->query('SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas')->fetchAll();

// Guru hanya melihat mapel yang diampunya; admin/siswa semua mapel.
$isGuru = ($_SESSION['role'] ?? '') === 'guru';
if ($isGuru) {
    $stmt = $pdo->prepare('SELECT id, nama_mapel FROM mapel WHERE guru_id = ? ORDER BY nama_mapel');
    $stmt->execute([currentGuruId()]);
    $mapelOptions = $stmt->fetchAll();
} elseif (isSiswaRole()) {
    $mapelOptions = [];
} else {
    $mapelOptions = $pdo->query('SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel')->fetchAll();
}
$mapelId = (int) ($_GET['mapel_id'] ?? 0);
if (!in_array($mapelId, array_map('intval', array_column($mapelOptions, 'id')), true)) {
    $mapelId = 0;
}

$hasilCari = [];
if ($listMode) {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql = 'SELECT s.id, s.nis, s.nama, k.nama_kelas
            FROM siswa s LEFT JOIN kelas k ON k.id = s.kelas_id
            WHERE (s.nama LIKE ? OR s.nis LIKE ?)';
    $params = [$like, $like];
    if ($kelasId > 0) {
        $sql .= ' AND s.kelas_id = ?';
        $params[] = $kelasId;
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY s.nama LIMIT 50');
    $stmt->execute($params);
    $hasilCari = $stmt->fetchAll();
    // Satu hasil persis -> langsung tampilkan laporannya.
    if ($siswaId === 0 && count($hasilCari) === 1) {
        $siswaId = (int) $hasilCari[0]['id'];
    }
}
$semester = in_array($_GET['semester'] ?? '', ['Ganjil', 'Genap'], true) ? $_GET['semester'] : 'Genap';
$tahunAjaran = trim($_GET['tahun_ajaran'] ?? ($tahunOptions[0] ?? (date('Y') . '/' . (date('Y') + 1))));

$siswa = null;
$mapelRows = [];
$ranking = null;

if ($siswaId > 0) {
    $stmt = $pdo->prepare(
        'SELECT s.*, k.nama_kelas, k.id AS kelas_id, g.nama AS nama_wali_kelas, g.nip AS nip_wali_kelas
         FROM siswa s
         LEFT JOIN kelas k ON k.id = s.kelas_id
         LEFT JOIN guru g ON g.id = k.wali_kelas_id
         WHERE s.id = ?'
    );
    $stmt->execute([$siswaId]);
    $siswa = $stmt->fetch();

    if ($siswa) {
        $sql = 'SELECT n.mapel_id, n.jenis_nilai, n.nilai, m.nama_mapel, m.kkm
                FROM nilai n JOIN mapel m ON m.id = n.mapel_id
                WHERE n.siswa_id = ? AND n.semester = ? AND n.tahun_ajaran = ?';
        $params = [$siswaId, $semester, $tahunAjaran];
        if ($isGuru) {
            $sql .= ' AND m.guru_id = ?';
            $params[] = currentGuruId();
        }
        if ($mapelId > 0) {
            $sql .= ' AND n.mapel_id = ?';
            $params[] = $mapelId;
        }
        $stmt = $pdo->prepare($sql . ' ORDER BY m.nama_mapel');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $mapelRows = kelompokkanPerMapel($rows);

        // Peringkat kelas: dihitung dari rata-rata Nilai Akhir seluruh siswa
        // di kelas yang sama (untuk semester & tahun ajaran yang sama) yang
        // memang punya data nilai — bukan data buatan, murni agregasi tabel nilai.
        if ($siswa['kelas_id']) {
            $stmt = $pdo->prepare(
                'SELECT n.siswa_id, n.mapel_id, n.jenis_nilai, n.nilai
                 FROM nilai n JOIN siswa sx ON sx.id = n.siswa_id
                 WHERE sx.kelas_id = ? AND n.semester = ? AND n.tahun_ajaran = ?'
            );
            $stmt->execute([$siswa['kelas_id'], $semester, $tahunAjaran]);
            $kelasRows = $stmt->fetchAll();

            $perSiswa = [];
            foreach ($kelasRows as $r) {
                $perSiswa[$r['siswa_id']][] = $r;
            }
            $averages = [];
            foreach ($perSiswa as $sid => $rowsForSiswa) {
                $grouped = kelompokkanPerMapel($rowsForSiswa);
                $nilaiAkhirList = [];
                foreach ($grouped as $m) {
                    $na = hitungNilaiAkhir($m['komponen_avg']);
                    if ($na !== null) $nilaiAkhirList[] = $na;
                }
                if ($nilaiAkhirList) {
                    $averages[$sid] = array_sum($nilaiAkhirList) / count($nilaiAkhirList);
                }
            }
            arsort($averages);
            $rank = 1;
            foreach ($averages as $sid => $avg) {
                if ($sid == $siswaId) {
                    $ranking = ['rank' => $rank, 'total' => count($averages)];
                    break;
                }
                $rank++;
            }
        }
    }
}

$overallAvg = null;
$overallKkm = null;
if ($mapelRows) {
    $nilaiAkhirList = [];
    $kkmList = [];
    foreach ($mapelRows as $m) {
        $na = hitungNilaiAkhir($m['komponen_avg']);
        if ($na !== null) {
            $nilaiAkhirList[] = $na;
            $kkmList[] = (int) $m['info']['kkm'];
        }
    }
    if ($nilaiAkhirList) {
        $overallAvg = array_sum($nilaiAkhirList) / count($nilaiAkhirList);
        $overallKkm = array_sum($kkmList) / count($kkmList);
    }
}

$pageTitle = 'Laporan Nilai';
$pageSub = 'Rekap nilai akhir & predikat per siswa';
$activePage = 'laporan-nilai';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>

<div class="card neu no-print">
    <div class="card-header"><h2>Filter Laporan</h2></div>
    <form method="get" class="filter-bar">
        <?php if (!isSiswaRole()): ?>
        <select name="kelas_id" class="form-control" style="max-width:180px;">
            <option value="0">Semua Kelas</option>
            <?php foreach ($kelasOptions as $k): ?>
                <option value="<?= (int) $k['id'] ?>" <?= $kelasId === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="mapel_id" class="form-control" style="max-width:220px;">
            <option value="0"><?= $isGuru ? 'Semua Mapel Saya' : 'Semua Mapel' ?></option>
            <?php foreach ($mapelOptions as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= $mapelId === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['nama_mapel']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" class="form-control" style="max-width:280px;" placeholder="Cari nama atau NIS siswa..."
               value="<?= e($q !== '' ? $q : ($siswa['nama'] ?? '')) ?>" autocomplete="off">
        <?php endif; ?>
        <select name="semester" class="form-control">
            <option value="Ganjil" <?= $semester === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
            <option value="Genap" <?= $semester === 'Genap' ? 'selected' : '' ?>>Genap</option>
        </select>
        <input type="text" name="tahun_ajaran" class="form-control" style="max-width:160px;" placeholder="2024/2025" value="<?= e($tahunAjaran) ?>">
        <button type="submit" class="btn btn-primary">Tampilkan Laporan</button>
    </form>
</div>

<?php if ($listMode && count($hasilCari) !== 1 && !$siswa): ?>
    <div class="card neu no-print">
        <?php if (empty($hasilCari)): ?>
            <div class="empty-state"><div class="icon"><?= icon('search', 24) ?></div>Tidak ada siswa yang cocok<?= $q !== '' ? ' dengan &quot;' . e($q) . '&quot;' : '' ?><?= $kelasId > 0 ? ' di kelas ini' : '' ?>.</div>
        <?php else: ?>
            <div class="card-header"><h2>Hasil Pencarian (<?= count($hasilCari) ?>)</h2></div>
            <div class="table-wrap">
                <table class="neu-table">
                    <thead><tr><th>Nama</th><th>NIS</th><th>Kelas</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($hasilCari as $h): ?>
                    <tr>
                        <td><?= e($h['nama']) ?></td>
                        <td><?= e($h['nis']) ?></td>
                        <td><?= $h['nama_kelas'] ? '<span class="badge badge-info">' . e($h['nama_kelas']) . '</span>' : '-' ?></td>
                        <td class="text-right"><a class="btn" href="?<?= e(http_build_query(['siswa_id' => $h['id'], 'q' => $q, 'kelas_id' => $kelasId, 'mapel_id' => $mapelId, 'semester' => $semester, 'tahun_ajaran' => $tahunAjaran])) ?>">Lihat Laporan</a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($siswaId > 0 && !$siswa): ?>
    <div class="alert alert-danger"><?= icon('warning', 18) ?><span>Data siswa tidak ditemukan.</span></div>
<?php elseif (!$siswa && !$listMode): ?>
    <div class="card neu">
        <div class="empty-state"><div class="icon"><?= icon('nilai', 24) ?></div><?= isSiswaRole() ? 'Data siswa untuk akun ini belum tersedia.' : 'Pilih kelas atau cari siswa berdasarkan nama atau NIS, lalu pilih semester dan tahun ajaran untuk menampilkan laporan nilai.' ?></div>
    </div>
<?php elseif (!$siswa): /* pencarian dengan banyak hasil: daftar sudah tampil di atas */ ?>
<?php elseif (empty($mapelRows)): ?>
    <div class="card neu">
        <div class="empty-state"><div class="icon"><?= icon('nilai', 24) ?></div>Belum ada nilai untuk <?= e($siswa['nama']) ?> pada semester <?= e($semester) ?> T.A. <?= e($tahunAjaran) ?>.</div>
    </div>
<?php else: ?>
    <div class="card neu" id="laporan-area">
        <div class="card-header">
            <h2>Laporan Hasil Belajar &mdash; <?= e($siswa['nama']) ?></h2>
            <div class="btn-row no-print">
                <button type="button" class="btn" onclick="window.print()"><?= icon('print', 16) ?> Cetak</button>
            </div>
        </div>

        <dl class="report-meta">
            <div class="row"><dt>Nama Siswa</dt><dd>: <?= e($siswa['nama']) ?></dd></div>
            <div class="row"><dt>Kelas</dt><dd>: <?= e($siswa['nama_kelas'] ?: '-') ?></dd></div>
            <div class="row"><dt>NIS</dt><dd>: <?= e($siswa['nis']) ?></dd></div>
            <div class="row"><dt>Wali Kelas</dt><dd>: <?= e($siswa['nama_wali_kelas'] ?: '-') ?></dd></div>
            <div class="row"><dt>Semester</dt><dd>: <?= e($semester) ?></dd></div>
            <div class="row"><dt>Tahun Ajaran</dt><dd>: <?= e($tahunAjaran) ?></dd></div>
        </dl>

        <div class="table-wrap">
            <table class="neu-table">
                <thead>
                <tr>
                    <th>Mata Pelajaran</th>
                    <th>Tugas</th>
                    <th>UTS</th>
                    <th>UAS</th>
                    <th>Nilai Akhir</th>
                    <th>KKM</th>
                    <th>Predikat</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($mapelRows as $m): ?>
                <?php
                    $avg = $m['komponen_avg'];
                    $na = hitungNilaiAkhir($avg);
                    $kkm = (int) $m['info']['kkm'];
                ?>
                <tr>
                    <td><?= e($m['info']['nama_mapel']) ?></td>
                    <td><?= isset($avg['Tugas']) ? e(formatNilai($avg['Tugas'])) : '-' ?></td>
                    <td><?= isset($avg['UTS']) ? e(formatNilai($avg['UTS'])) : '-' ?></td>
                    <td><?= isset($avg['UAS']) ? e(formatNilai($avg['UAS'])) : '-' ?></td>
                    <td><strong><?= $na !== null ? e(formatNilai($na)) : '-' ?></strong></td>
                    <td class="text-muted"><?= $kkm ?></td>
                    <td>
                        <?php if ($na !== null): ?>
                            <?php $predikat = tentukanPredikat($na, $kkm); ?>
                            <span class="badge <?= $na >= $kkm ? 'badge-success' : 'badge-danger' ?>"><?= $predikat ?></span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="report-summary">
            <div class="stat-card neu-flat">
                <div class="label">Rata-rata Nilai Akhir</div>
                <div class="value"><?= $overallAvg !== null ? e(formatNilai($overallAvg)) : '-' ?></div>
            </div>
            <div class="stat-card neu-flat">
                <div class="label">Status Kelulusan Semester</div>
                <div class="value" style="font-size:16px;">
                    <?php if ($overallAvg !== null): ?>
                        <span class="badge <?= $overallAvg >= $overallKkm ? 'badge-success' : 'badge-danger' ?>">
                            <?= $overallAvg >= $overallKkm ? 'Tuntas' : 'Belum Tuntas' ?>
                        </span>
                    <?php else: ?>-<?php endif; ?>
                </div>
            </div>
            <div class="stat-card neu-flat">
                <div class="label">Peringkat di Kelas</div>
                <div class="value"><?= $ranking ? e($ranking['rank']) . ' dari ' . e($ranking['total']) : 'Belum ada kelas' ?></div>
            </div>
        </div>

        <div class="signature-row">
            <div class="sign-block">
                Orang Tua / Wali Siswa
                <div class="sign-line">&nbsp;</div>
            </div>
            <div class="sign-block">
                Wali Kelas
                <div class="sign-line"><?= e($siswa['nama_wali_kelas'] ?: '.........................') ?></div>
                <?php if ($siswa['nip_wali_kelas']): ?><div class="text-muted" style="font-size:11px;">NIP. <?= e($siswa['nip_wali_kelas']) ?></div><?php endif; ?>
            </div>
        </div>

        <p class="report-note">
            Dicetak <?= e(date('d/m/Y H:i')) ?> WIB melalui SIKAD.
            Nilai Akhir dihitung dari rata-rata tertimbang Tugas (30%), UTS (30%), dan UAS (40%) yang sudah diinput
            &mdash; bobot ini adalah pengaturan default aplikasi, bukan ketentuan kurikulum resmi, dan bisa diubah sesuai kebijakan sekolah.
            Predikat A/B/C/D dihitung relatif terhadap KKM mata pelajaran. Rekap kehadiran belum ditampilkan karena
            tabel presensi saat ini belum menyimpan penanda semester/tahun ajaran.
        </p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
