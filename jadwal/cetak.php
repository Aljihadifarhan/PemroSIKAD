<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('jadwal', 'view');

$pdo = getDbConnection();

$kelasFilter = isSiswaRole() ? currentSiswaKelasId() : (int) ($_GET['kelas_id'] ?? 0);
$hariFilter = $_GET['hari'] ?? '';

$sql = 'SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama AS nama_guru
        FROM jadwal j
        JOIN kelas k ON k.id = j.kelas_id
        JOIN mapel m ON m.id = j.mapel_id
        LEFT JOIN guru g ON g.id = m.guru_id
        WHERE 1=1';
$params = [];

if ($kelasFilter > 0 || isSiswaRole()) {
    $sql .= ' AND j.kelas_id = ?';
    $params[] = $kelasFilter;
}
if ($hariFilter !== '') {
    $sql .= ' AND j.hari = ?';
    $params[] = $hariFilter;
}
$sql .= " ORDER BY k.nama_kelas, FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$grouped = [];
foreach ($rows as $row) {
    $grouped[$row['nama_kelas']][] = $row;
}

$kelasLabel = 'Semua Kelas';
if ($kelasFilter > 0) {
    $k = $pdo->prepare('SELECT nama_kelas FROM kelas WHERE id = ?');
    $k->execute([$kelasFilter]);
    $kelasLabel = $k->fetchColumn() ?: 'Semua Kelas';
}

$hariLabel = $hariFilter !== '' ? $hariFilter : 'Semua Hari';
$dicetakOleh = currentUser()['nama_lengkap'] ?? '-';
$tanggalCetak = date('d M Y H:i');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="robots" content="noindex, nofollow">
<title>Cetak Jadwal Pelajaran</title>
<style>
    @page { size: A4 landscape; margin: 16mm 14mm; }
    * { box-sizing: border-box; }
    body {
        font-family: "Segoe UI", Arial, sans-serif;
        color: #1c2430;
        margin: 0;
        padding: 24px;
        background: #fff;
    }
    .toolbar {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-bottom: 20px;
    }
    .toolbar button, .toolbar a {
        padding: 10px 18px;
        border-radius: 10px;
        border: 1px solid #ccd3df;
        background: #f3f5f9;
        color: #1c2430;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        text-decoration: none;
    }
    .doc-header {
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #1c2430;
        padding-bottom: 14px;
    }
    .doc-header h1 {
        margin: 0 0 4px 0;
        font-size: 20px;
        letter-spacing: 0.02em;
    }
    .doc-header .sub {
        font-size: 13px;
        color: #52606d;
    }
    .meta-row {
        display: flex;
        justify-content: space-between;
        font-size: 12.5px;
        color: #52606d;
        margin-bottom: 14px;
    }
    .kelas-block {
        margin-bottom: 26px;
        break-inside: avoid;
    }
    .kelas-block h2 {
        font-size: 15px;
        background: #1c2430;
        color: #fff;
        padding: 8px 14px;
        border-radius: 6px 6px 0 0;
        margin: 0;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    table th, table td {
        border: 1px solid #cfd6e0;
        padding: 8px 10px;
        text-align: left;
    }
    table th {
        background: #eef1f6;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 0.03em;
    }
    table tr:nth-child(even) td {
        background: #f8f9fb;
    }
    .empty {
        text-align: center;
        padding: 40px;
        color: #7b8aa3;
    }
    .footer-note {
        margin-top: 30px;
        font-size: 11.5px;
        color: #7b8aa3;
        text-align: right;
    }
    @media print {
        .toolbar { display: none; }
        body { padding: 0; }
    }
</style>
</head>
<body>

<div class="toolbar no-print">
    <a href="index.php?kelas_id=<?= (int) $kelasFilter ?>&hari=<?= e($hariFilter) ?>">&larr; Kembali</a>
    <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
</div>

<div class="doc-header">
    <h1>SIKAD &mdash; Jadwal Pelajaran</h1>
    <div class="sub">Sistem Informasi Akademik</div>
</div>

<div class="meta-row">
    <span>Kelas: <strong><?= e($kelasLabel) ?></strong> &nbsp;|&nbsp; Hari: <strong><?= e($hariLabel) ?></strong></span>
    <span>Dicetak: <?= e($tanggalCetak) ?> oleh <?= e($dicetakOleh) ?></span>
</div>

<?php if (empty($grouped)): ?>
    <div class="empty">Tidak ada data jadwal untuk filter yang dipilih.</div>
<?php else: ?>
    <?php foreach ($grouped as $namaKelas => $items): ?>
    <div class="kelas-block">
        <h2>Kelas <?= e($namaKelas) ?></h2>
        <table>
            <thead>
            <tr>
                <th style="width:12%;">Hari</th>
                <th style="width:16%;">Jam</th>
                <th>Mata Pelajaran</th>
                <th>Guru Pengajar</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
            <tr>
                <td><?= e($it['hari']) ?></td>
                <td><?= e(substr($it['jam_mulai'], 0, 5)) ?> - <?= e(substr($it['jam_selesai'], 0, 5)) ?></td>
                <td><?= e($it['nama_mapel']) ?></td>
                <td><?= e($it['nama_guru'] ?: '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="footer-note">Dokumen dihasilkan otomatis oleh SIKAD.</div>

<script>
    window.addEventListener('load', function () {
        if (new URLSearchParams(window.location.search).get('auto') === '1') {
            window.print();
        }
    });
</script>

</body>
</html>
