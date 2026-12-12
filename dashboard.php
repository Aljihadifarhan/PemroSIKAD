<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin('index.php');

$pdo = getDbConnection();
$user = currentUser();
$today = date('Y-m-d');

// ---- Kartu statistik + delta pertumbuhan 30 hari terakhir (nyata, dari created_at) ----
function hitungStat(PDO $pdo, string $table): array
{
    $total = (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute();
    $baru = (int) $stmt->fetchColumn();
    return ['total' => $total, 'baru_30_hari' => $baru];
}

$statSiswa = hitungStat($pdo, 'siswa');
$statGuru = hitungStat($pdo, 'guru');
$statKelas = hitungStat($pdo, 'kelas');
$statMapel = hitungStat($pdo, 'mapel');

$siswaPerKelas = $pdo->query(
    'SELECT k.nama_kelas, COUNT(s.id) AS jumlah
     FROM kelas k
     LEFT JOIN siswa s ON s.kelas_id = k.id
     GROUP BY k.id, k.nama_kelas
     ORDER BY k.nama_kelas'
)->fetchAll();

// ---- Absensi hari ini ----
$absensiHariIni = $pdo->prepare('SELECT status, COUNT(*) AS jumlah FROM absensi WHERE tanggal = ? GROUP BY status');
$absensiHariIni->execute([$today]);
$absensiMap = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
foreach ($absensiHariIni->fetchAll() as $row) {
    $absensiMap[$row['status']] = (int) $row['jumlah'];
}
$totalAbsensiHariIni = array_sum($absensiMap);
$persenHadirHariIni = $totalAbsensiHariIni > 0 ? ($absensiMap['Hadir'] / $totalAbsensiHariIni) * 100 : null;

// ---- Tren kehadiran 7 hari terakhir (data asli, bukan simulasi) ----
$mulai = date('Y-m-d', strtotime('-6 days'));
$stmt = $pdo->prepare('SELECT tanggal, status, COUNT(*) AS jumlah FROM absensi WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal, status');
$stmt->execute([$mulai, $today]);
$perHari = [];
foreach ($stmt->fetchAll() as $row) {
    $perHari[$row['tanggal']][$row['status']] = (int) $row['jumlah'];
}

$hariLabel = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$trendPoints = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-{$i} days"));
    $counts = $perHari[$tgl] ?? [];
    $total = array_sum($counts);
    $hadir = $counts['Hadir'] ?? 0;
    $trendPoints[] = [
        'tanggal' => $tgl,
        'label' => substr($hariLabel[(int) date('w', strtotime($tgl))], 0, 3),
        'pct' => $total > 0 ? ($hadir / $total) * 100 : null,
        'is_today' => $tgl === $today,
    ];
}
$hariDenganData = count(array_filter($trendPoints, fn($p) => $p['pct'] !== null));

// ---- Distribusi predikat nilai seluruh sekolah (agregasi nyata dari tabel nilai) ----
$nilaiRows = $pdo->query(
    'SELECT n.siswa_id, n.mapel_id, n.jenis_nilai, n.nilai, m.kkm
     FROM nilai n JOIN mapel m ON m.id = n.mapel_id'
)->fetchAll();
$perSiswaMapel = [];
foreach ($nilaiRows as $r) {
    $key = $r['siswa_id'] . '-' . $r['mapel_id'];
    $perSiswaMapel[$key]['kkm'] = (int) $r['kkm'];
    $perSiswaMapel[$key]['komponen'][$r['jenis_nilai']][] = (float) $r['nilai'];
}
$predikatCount = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
$tuntasCount = 0;
$totalDinilai = 0;
foreach ($perSiswaMapel as $entry) {
    $avg = [];
    foreach ($entry['komponen'] as $jenis => $vals) {
        $avg[$jenis] = array_sum($vals) / count($vals);
    }
    $na = hitungNilaiAkhir($avg);
    if ($na === null) {
        continue;
    }
    $predikat = tentukanPredikat($na, $entry['kkm']);
    $predikatCount[$predikat]++;
    $totalDinilai++;
    if ($na >= $entry['kkm']) {
        $tuntasCount++;
    }
}
$persenTuntas = $totalDinilai > 0 ? round(($tuntasCount / $totalDinilai) * 100) : null;

// ---- Presensi terbaru hari ini (5 terakhir dicatat) ----
$presensiTerbaru = $pdo->prepare(
    'SELECT a.status, a.created_at, s.nama, s.nis, k.nama_kelas
     FROM absensi a
     JOIN siswa s ON s.id = a.siswa_id
     LEFT JOIN kelas k ON k.id = s.kelas_id
     WHERE a.tanggal = ?
     ORDER BY a.created_at DESC
     LIMIT 5'
);
$presensiTerbaru->execute([$today]);
$presensiTerbaruList = $presensiTerbaru->fetchAll();

$statusBadge = ['Hadir' => 'badge-success', 'Izin' => 'badge-info', 'Sakit' => 'badge-warning', 'Alpa' => 'badge-danger'];

$pageTitle = 'Dashboard';
$pageSub = 'Ringkasan data akademik';
$activePage = 'dashboard';
$base = '';
require __DIR__ . '/includes/header.php';

/** Kartu stat dengan delta pertumbuhan 30 hari — nilai asli dari created_at, bukan dummy. */
function renderStatCard(string $icon, int $total, string $label, int $baru): void
{
    echo '<div class="stat-card neu">';
    echo '<div class="icon-badge">' . icon($icon, 22) . '</div>';
    echo '<div class="value">' . $total . '</div>';
    echo '<div class="label">' . e($label) . '</div>';
    if ($baru > 0) {
        echo '<span class="delta">+' . $baru . ' 30 hari terakhir</span>';
    } else {
        echo '<span class="delta neutral">Tidak ada data baru</span>';
    }
    echo '</div>';
}
?>

<div class="dashboard-banner neu">
    <div>
        <div class="banner-tag"><?= icon('dashboard', 13) ?> Portal Dasbor Admin</div>
        <h1>Selamat Datang Kembali, <?= e($user['nama_lengkap'] ?? '') ?></h1>
        <p class="page-sub"><?= e(formatTanggal($today)) ?> &middot; Role: <?= e(ucfirst($user['role'] ?? '')) ?></p>
    </div>
</div>

<div class="grid grid-4">
    <?php renderStatCard('siswa', $statSiswa['total'], 'Total Siswa', $statSiswa['baru_30_hari']); ?>
    <?php renderStatCard('guru', $statGuru['total'], 'Total Guru', $statGuru['baru_30_hari']); ?>
    <?php renderStatCard('kelas', $statKelas['total'], 'Total Kelas', $statKelas['baru_30_hari']); ?>
    <?php renderStatCard('mapel', $statMapel['total'], 'Mata Pelajaran', $statMapel['baru_30_hari']); ?>
</div>

<div class="grid grid-2" style="margin-top:22px; align-items:stretch;">
    <div class="card neu chart-card">
        <div class="card-header">
            <div>
                <h2>Tren Kehadiran 7 Hari Terakhir</h2>
                <p>Persentase siswa Hadir dari seluruh catatan absensi per hari</p>
            </div>
        </div>
        <?php if ($hariDenganData < 2): ?>
            <div class="chart-empty"><?= icon('absensi', 22) ?><br>Grafik akan terisi setelah presensi tercatat di &ge; 2 hari berbeda.</div>
        <?php else: ?>
            <?php
                $w = 560; $h = 200;
                $padL = 34; $padR = 14; $padT = 28; $padB = 26;
                $plotW = $w - $padL - $padR;
                $plotH = $h - $padT - $padB;
                $n = count($trendPoints);
                $stepX = $plotW / ($n - 1);
                $coords = [];
                foreach ($trendPoints as $i => $p) {
                    $x = $padL + $i * $stepX;
                    $y = $p['pct'] !== null ? $padT + $plotH - ($p['pct'] / 100) * $plotH : null;
                    $coords[] = ['x' => $x, 'y' => $y, 'p' => $p];
                }
                // Bangun path per-segmen kontinu (lompati hari tanpa data, tidak menebak nilainya).
                $segments = [];
                $current = [];
                foreach ($coords as $c) {
                    if ($c['y'] === null) {
                        if (count($current) > 1) { $segments[] = $current; }
                        $current = [];
                        continue;
                    }
                    $current[] = $c;
                }
                if (count($current) > 1) { $segments[] = $current; }
            ?>
            <svg viewBox="0 0 <?= $w ?> <?= $h ?>" width="100%" style="max-width:560px;" role="img" aria-label="Grafik tren kehadiran 7 hari terakhir">
                <?php foreach ([25, 50, 75, 100] as $gl): ?>
                <?php $gy = $padT + $plotH - ($gl / 100) * $plotH; ?>
                <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $w - $padR ?>" y2="<?= $gy ?>" stroke="#a3b1c6" stroke-width="1" opacity="0.25"></line>
                <?php endforeach; ?>

                <?php foreach ($segments as $seg): ?>
                <?php
                    $pathD = 'M ' . $seg[0]['x'] . ' ' . $seg[0]['y'];
                    foreach (array_slice($seg, 1) as $pt) { $pathD .= ' L ' . $pt['x'] . ' ' . $pt['y']; }
                    $areaD = $pathD . ' L ' . end($seg)['x'] . ' ' . ($padT + $plotH) . ' L ' . $seg[0]['x'] . ' ' . ($padT + $plotH) . ' Z';
                ?>
                <path d="<?= $areaD ?>" fill="#3d50c2" opacity="0.1"></path>
                <path d="<?= $pathD ?>" fill="none" stroke="#3d50c2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                <?php endforeach; ?>

                <?php foreach ($coords as $i => $c): ?>
                <?php if ($c['y'] !== null): ?>
                <circle cx="<?= $c['x'] ?>" cy="<?= $c['y'] ?>" r="4" fill="#3d50c2" stroke="#e3e8ef" stroke-width="2"></circle>
                <?php if ($c['p']['is_today']): ?>
                <text x="<?= $c['x'] ?>" y="<?= $c['y'] - 12 ?>" font-size="11" font-weight="700" fill="#2d3748" text-anchor="middle"><?= round($c['p']['pct']) ?>%</text>
                <?php endif; ?>
                <?php endif; ?>
                <text x="<?= $c['x'] ?>" y="<?= $h - 6 ?>" font-size="10.5" fill="#718096" text-anchor="middle"><?= e($c['p']['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        <?php endif; ?>
    </div>

    <div class="card neu chart-card">
        <div class="card-header">
            <div>
                <h2>Distribusi Predikat Nilai</h2>
                <p>Agregasi Nilai Akhir seluruh siswa &amp; mapel yang sudah dinilai</p>
            </div>
        </div>
        <?php if ($totalDinilai === 0): ?>
            <div class="chart-empty"><?= icon('nilai', 22) ?><br>Belum ada nilai yang cukup lengkap untuk dihitung Nilai Akhir-nya.</div>
        <?php else: ?>
            <?php
                $donutColors = ['A' => '#2f3d99', 'B' => '#3d50c2', 'C' => '#6b7fe0', 'D' => '#aab4ef'];
                $predikatDesc = ['A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Cukup', 'D' => 'Perlu Bimbingan'];
                $r = 60; $cx = 70; $cy = 70; $circumference = 2 * M_PI * $r;
                $gap = 3; // surface gap antar segmen, dalam satuan panjang busur
                $offset = 0;
            ?>
            <div class="chart-row">
                <svg width="140" height="140" viewBox="0 0 140 140" role="img" aria-label="Donut distribusi predikat nilai">
                    <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="#dde3eb" stroke-width="16"></circle>
                    <?php foreach ($donutColors as $kode => $warna): ?>
                    <?php
                        $jumlah = $predikatCount[$kode];
                        if ($jumlah <= 0) { continue; }
                        $panjang = ($jumlah / $totalDinilai) * $circumference - $gap;
                        $panjang = max($panjang, 0);
                        $dashArray = $panjang . ' ' . ($circumference - $panjang);
                    ?>
                    <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="<?= $warna ?>" stroke-width="16"
                            stroke-dasharray="<?= $dashArray ?>" stroke-dashoffset="<?= -$offset ?>" transform="rotate(-90 <?= $cx ?> <?= $cy ?>)"></circle>
                    <?php $offset += ($jumlah / $totalDinilai) * $circumference; ?>
                    <?php endforeach; ?>
                    <text x="<?= $cx ?>" y="<?= $cy - 4 ?>" font-size="22" font-weight="700" fill="#2d3748" text-anchor="middle"><?= $persenTuntas ?>%</text>
                    <text x="<?= $cx ?>" y="<?= $cy + 14 ?>" font-size="10" fill="#718096" text-anchor="middle">Tuntas</text>
                </svg>
                <div class="chart-legend">
                    <?php foreach ($donutColors as $kode => $warna): ?>
                    <div class="legend-item">
                        <span class="dot" style="background:<?= $warna ?>;"></span>
                        <span class="legend-label">Predikat <?= $kode ?> (<?= $predikatDesc[$kode] ?>)</span>
                        <span class="legend-value"><?= $predikatCount[$kode] ?> &middot; <?= round(($predikatCount[$kode] / $totalDinilai) * 100) ?>%</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-2" style="margin-top:22px;">
    <div class="card neu">
        <div class="card-header">
            <div>
                <h2>Presensi Terbaru Hari Ini</h2>
                <p class="text-muted" style="font-size:12.5px;">Dicatat <?= e(formatTanggal($today)) ?> &middot; <?= $totalAbsensiHariIni ?> catatan absensi<?= $persenHadirHariIni !== null ? ' &middot; ' . round($persenHadirHariIni) . '% Hadir' : '' ?></p>
            </div>
        </div>
        <?php if (empty($presensiTerbaruList)): ?>
            <div class="empty-state"><div class="icon"><?= icon('absensi', 24) ?></div>Belum ada presensi tercatat hari ini.</div>
        <?php else: ?>
            <?php foreach ($presensiTerbaruList as $p): ?>
            <div class="presensi-row">
                <div class="avatar-sm"><?= e(inisialNama($p['nama'])) ?></div>
                <div class="meta">
                    <div class="name"><?= e($p['nama']) ?></div>
                    <div class="sub"><?= e($p['nis']) ?> &middot; <?= e($p['nama_kelas'] ?: '-') ?></div>
                </div>
                <span class="badge <?= $statusBadge[$p['status']] ?? 'badge-info' ?>"><?= e($p['status']) ?></span>
                <span class="time"><?= e(date('H:i', strtotime($p['created_at']))) ?></span>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card neu">
        <div class="card-header">
            <h2>Jumlah Siswa per Kelas</h2>
        </div>
        <?php if (empty($siswaPerKelas)): ?>
            <div class="empty-state"><div class="icon"><?= icon('kelas', 24) ?></div>Belum ada data kelas.</div>
        <?php else: ?>
        <div class="table-wrap">
            <table class="neu-table">
                <thead><tr><th>Kelas</th><th>Jumlah Siswa</th></tr></thead>
                <tbody>
                <?php foreach ($siswaPerKelas as $row): ?>
                    <tr>
                        <td><?= e($row['nama_kelas']) ?></td>
                        <td><?= (int) $row['jumlah'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
