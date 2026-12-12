<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('../index.php');
requireMenuAccess('absensi', 'tambah');
requirePost();

$pdo = getDbConnection();

$tanggal = $_POST['tanggal'] ?? '';
$kelasId = (int) ($_POST['kelas_id'] ?? 0);
$mapelId = (int) ($_POST['mapel_id'] ?? 0);
$statusMap = $_POST['status'] ?? [];
$keteranganMap = $_POST['keterangan'] ?? [];

if (!strtotime($tanggal)) {
    setFlash('danger', 'Tanggal tidak valid.');
    redirectTo('form.php?kelas_id=' . $kelasId);
}

// Mapel harus terjadwal untuk kelas ini di hari tersebut (dan, untuk guru,
// diampu guru itu) — jangan percaya mapel_id/kelas_id dari POST begitu saja.
$mapelValid = in_array($mapelId, array_map('intval', array_column(mapelAbsensiOptions($pdo, $kelasId, $tanggal), 'id')), true);
if (!$mapelValid) {
    setFlash('danger', 'Mata pelajaran tidak sesuai jadwal kelas pada tanggal tersebut.');
    redirectTo('form.php?kelas_id=' . $kelasId . '&tanggal=' . urlencode($tanggal));
}

$kelasSiswa = $pdo->prepare('SELECT id FROM siswa WHERE kelas_id = ?');
$kelasSiswa->execute([$kelasId]);
$siswaDiKelas = array_map('intval', $kelasSiswa->fetchAll(PDO::FETCH_COLUMN));

$validStatus = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

$stmt = $pdo->prepare(
    'INSERT INTO absensi (siswa_id, mapel_id, tanggal, status, keterangan)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan)'
);

$pdo->beginTransaction();
try {
    foreach ($statusMap as $siswaId => $status) {
        $siswaId = (int) $siswaId;
        if (!in_array($siswaId, $siswaDiKelas, true) || !in_array($status, $validStatus, true)) {
            continue;
        }
        $keterangan = trim($keteranganMap[$siswaId] ?? '');
        $stmt->execute([$siswaId, $mapelId, $tanggal, $status, $keterangan]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    setFlash('danger', 'Gagal menyimpan absensi.');
    redirectTo('form.php?kelas_id=' . $kelasId . '&tanggal=' . urlencode($tanggal) . '&mapel_id=' . $mapelId);
}

setFlash('success', 'Absensi berhasil disimpan.');
redirectTo('index.php?kelas_id=' . $kelasId . '&tanggal=' . urlencode($tanggal));
