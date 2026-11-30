<?php
require __DIR__ . '/auth.php';
require_login_api();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const KAT_TX = ['Service', 'Sparepart', 'Jual HP'];
const KAT_EX = ['Beli Sparepart', 'Listrik', 'Sewa', 'Gaji', 'Lainnya'];
const MAX_UANG = 2000000000;
const MAX_IMPORT_ROWS = 50000;

function out($data, int $code = 200): void { http_response_code($code); echo json_encode($data); exit; }

/* ---------- validasi (dipakai create, update, dan import) ---------- */
function clean_date($v): ?string {
    if (!is_string($v)) return null;
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : null;
}
/** @return array [baris bersih|null, pesan error|null] */
function clean_tx(array $b): array {
    $tgl = clean_date($b['tanggal'] ?? '');
    if ($tgl === null) return [null, 'Tanggal tidak valid'];
    $tin = trim((string)($b['tindakan'] ?? ''));
    if ($tin === '' || mb_strlen($tin) > 255) return [null, 'Tindakan wajib diisi (maks 255 karakter)'];
    $kat = $b['kategori'] ?? 'Service';
    if (!in_array($kat, KAT_TX, true)) return [null, 'Kategori tidak valid'];
    $uang = (int)($b['pemasukan'] ?? 0);
    if ($uang <= 0 || $uang > MAX_UANG) return [null, 'Pemasukan harus lebih dari 0'];
    $modal = (int)($b['modal'] ?? 0);
    if ($modal < 0 || $modal > MAX_UANG) return [null, 'Modal tidak valid'];
    $cat = trim((string)($b['catatan'] ?? ''));
    return [[
        'tanggal' => $tgl, 'tindakan' => $tin, 'kategori' => $kat,
        'pemasukan' => $uang, 'modal' => $modal,
        'catatan' => $cat !== '' ? mb_substr($cat, 0, 255) : null,
    ], null];
}
function clean_ex(array $b): array {
    $tgl = clean_date($b['tanggal'] ?? '');
    if ($tgl === null) return [null, 'Tanggal tidak valid'];
    $kat = $b['kategori'] ?? '';
    if (!in_array($kat, KAT_EX, true)) return [null, 'Kategori pengeluaran tidak valid'];
    $ket = trim((string)($b['keterangan'] ?? ''));
    if ($ket === '' || mb_strlen($ket) > 255) return [null, 'Keterangan wajib diisi (maks 255 karakter)'];
    $jml = (int)($b['jumlah'] ?? 0);
    if ($jml <= 0 || $jml > MAX_UANG) return [null, 'Jumlah harus lebih dari 0'];
    return [['tanggal' => $tgl, 'kategori' => $kat, 'keterangan' => $ket, 'jumlah' => $jml], null];
}
function is_list_arr(array $a): bool { return $a === [] || array_keys($a) === range(0, count($a) - 1); }
function need_id(array $body): int {
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) out(['error' => 'ID tidak valid'], 422);
    return $id;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') out(['error' => 'Permintaan tidak valid'], 403);
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = [];

function read_tx(PDO $pdo): array {
    $rows = $pdo->query('SELECT id, tanggal, tindakan, kategori, pemasukan, modal, catatan FROM transactions ORDER BY tanggal DESC, id DESC')->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['pemasukan'] = (int)$r['pemasukan']; $r['modal'] = (int)$r['modal']; }
    return $rows;
}
function read_ex(PDO $pdo): array {
    $rows = $pdo->query('SELECT id, tanggal, kategori, keterangan, jumlah FROM expenses ORDER BY tanggal DESC, id DESC')->fetchAll();
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['jumlah'] = (int)$r['jumlah']; }
    return $rows;
}

try {
    $pdo = db();
    if (empty($_SESSION['schema_v2'])) { ensure_schema(); $_SESSION['schema_v2'] = true; }

    /* ---------- baca semua data ---------- */
    if ($action === 'read' && $method === 'GET') {
        out(['tx' => read_tx($pdo), 'ex' => read_ex($pdo)]);
    }

    /* ---------- transaksi (pemasukan) ---------- */
    if ($action === 'create' && $method === 'POST') {
        [$r, $err] = clean_tx($body);
        if ($err) out(['error' => $err], 422);
        $pdo->prepare('INSERT INTO transactions (tanggal, tindakan, kategori, pemasukan, modal, catatan) VALUES (?,?,?,?,?,?)')
            ->execute([$r['tanggal'], $r['tindakan'], $r['kategori'], $r['pemasukan'], $r['modal'], $r['catatan']]);
        out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
    }

    if ($action === 'update' && $method === 'POST') {
        $id = need_id($body);
        [$r, $err] = clean_tx($body);
        if ($err) out(['error' => $err], 422);
        $pdo->prepare('UPDATE transactions SET tanggal=?, tindakan=?, kategori=?, pemasukan=?, modal=?, catatan=? WHERE id=?')
            ->execute([$r['tanggal'], $r['tindakan'], $r['kategori'], $r['pemasukan'], $r['modal'], $r['catatan'], $id]);
        out(['ok' => true]);
    }

    if ($action === 'delete' && $method === 'POST') {
        $pdo->prepare('DELETE FROM transactions WHERE id = ?')->execute([need_id($body)]);
        out(['ok' => true]);
    }

    /* ---------- pengeluaran ---------- */
    if ($action === 'expense_create' && $method === 'POST') {
        [$r, $err] = clean_ex($body);
        if ($err) out(['error' => $err], 422);
        $pdo->prepare('INSERT INTO expenses (tanggal, kategori, keterangan, jumlah) VALUES (?,?,?,?)')
            ->execute([$r['tanggal'], $r['kategori'], $r['keterangan'], $r['jumlah']]);
        out(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
    }

    if ($action === 'expense_update' && $method === 'POST') {
        $id = need_id($body);
        [$r, $err] = clean_ex($body);
        if ($err) out(['error' => $err], 422);
        $pdo->prepare('UPDATE expenses SET tanggal=?, kategori=?, keterangan=?, jumlah=? WHERE id=?')
            ->execute([$r['tanggal'], $r['kategori'], $r['keterangan'], $r['jumlah'], $id]);
        out(['ok' => true]);
    }

    if ($action === 'expense_delete' && $method === 'POST') {
        $pdo->prepare('DELETE FROM expenses WHERE id = ?')->execute([need_id($body)]);
        out(['ok' => true]);
    }

    /* ---------- backup: export & import ---------- */
    if ($action === 'export' && $method === 'GET') {
        out([
            'app' => 'DailyIncome', 'version' => 2, 'exported_at' => date('c'),
            'transactions' => read_tx($pdo), 'expenses' => read_ex($pdo),
        ]);
    }

    if ($action === 'import' && $method === 'POST') {
        if (!$body) out(['error' => 'File backup kosong atau rusak'], 422);
        // dukung backup baru ({transactions, expenses}) dan backup lama (array transaksi saja)
        $txIn = is_list_arr($body) ? $body : ($body['transactions'] ?? null);
        $exIn = is_list_arr($body) ? [] : ($body['expenses'] ?? []);
        if (!is_array($txIn) || !is_array($exIn)) out(['error' => 'Format file backup tidak dikenali'], 422);
        if (count($txIn) + count($exIn) > MAX_IMPORT_ROWS) out(['error' => 'Data terlalu besar untuk diimpor sekaligus'], 422);

        // validasi SEMUA baris dulu; jika ada yang salah, tidak ada data yang diubah
        $txOk = []; $exOk = [];
        foreach ($txIn as $i => $row) {
            [$r, $err] = is_array($row) ? clean_tx($row) : [null, 'Baris bukan objek'];
            if ($err) out(['error' => 'Transaksi baris ' . ($i + 1) . ': ' . $err], 422);
            $r['id'] = (int)($row['id'] ?? 0);
            $txOk[] = $r;
        }
        foreach ($exIn as $i => $row) {
            [$r, $err] = is_array($row) ? clean_ex($row) : [null, 'Baris bukan objek'];
            if ($err) out(['error' => 'Pengeluaran baris ' . ($i + 1) . ': ' . $err], 422);
            $r['id'] = (int)($row['id'] ?? 0);
            $exOk[] = $r;
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec('DELETE FROM transactions');
            $pdo->exec('DELETE FROM expenses');
            $insT = $pdo->prepare('INSERT INTO transactions (id, tanggal, tindakan, kategori, pemasukan, modal, catatan) VALUES (?,?,?,?,?,?,?)');
            foreach ($txOk as $r) $insT->execute([$r['id'] > 0 ? $r['id'] : null, $r['tanggal'], $r['tindakan'], $r['kategori'], $r['pemasukan'], $r['modal'], $r['catatan']]);
            $insE = $pdo->prepare('INSERT INTO expenses (id, tanggal, kategori, keterangan, jumlah) VALUES (?,?,?,?,?)');
            foreach ($exOk as $r) $insE->execute([$r['id'] > 0 ? $r['id'] : null, $r['tanggal'], $r['kategori'], $r['keterangan'], $r['jumlah']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            out(['error' => 'Impor gagal, data lama tidak diubah. Pastikan ID di file tidak ganda.'], 500);
        }
        out(['ok' => true, 'transactions' => count($txOk), 'expenses' => count($exOk)]);
    }

    /* ---------- ganti password ---------- */
    if ($action === 'change_password' && $method === 'POST') {
        $cur = (string)($body['current'] ?? '');
        $new = (string)($body['new'] ?? '');
        if (!check_password($cur)) { usleep(500000); out(['error' => 'Password saat ini salah'], 403); }
        if (mb_strlen($new) < 8) out(['error' => 'Password baru minimal 8 karakter'], 422);
        if (mb_strlen($new) > 200) out(['error' => 'Password baru terlalu panjang'], 422);
        if (hash_equals($cur, $new)) out(['error' => 'Password baru harus berbeda dari yang lama'], 422);
        $pdo->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['admin_pass_hash', password_hash($new, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        out(['ok' => true]);
    }

    out(['error' => 'Aksi tidak dikenal'], 400);
} catch (Throwable $e) {
    out(['error' => 'Kesalahan server. Periksa config.php dan database.'], 500);
}
