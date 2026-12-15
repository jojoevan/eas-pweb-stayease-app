<?php
/**
 * Fungsi bantu yang dipakai di semua halaman.
 */

/** Escape teks sebelum ditampilkan di HTML (mencegah XSS). */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi Rupiah: 450000 -> "Rp 450.000". */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

const NAMA_BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const NAMA_BULAN_PANJANG = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const NAMA_HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const NAMA_HARI_PANJANG = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

/** "2026-12-15" -> "15 Des 2026" (atau "Sen, 15 Des 2026" bila $hari = true). */
function tgl($tanggal, bool $hari = false): string
{
    $t = strtotime($tanggal);
    $teks = date('j', $t) . ' ' . NAMA_BULAN[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $hari ? NAMA_HARI[(int) date('w', $t)] . ', ' . $teks : $teks;
}

/** "2026-12-15" -> "Senin, 15 Desember 2026". */
function tgl_panjang($tanggal): string
{
    $t = strtotime($tanggal);
    return NAMA_HARI_PANJANG[(int) date('w', $t)] . ', ' . date('j', $t) . ' '
        . NAMA_BULAN_PANJANG[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** "2026-12-09 19:20:00" -> "9 Des 2026, 19.20". */
function waktu($datetime): string
{
    if (!$datetime) {
        return '-';
    }
    return tgl($datetime) . ', ' . date('H.i', strtotime($datetime));
}

/** Rentang singkat untuk tabel: "15-17 Des" atau "30 Des - 2 Jan". */
function rentang($in, $out): string
{
    $a = strtotime($in);
    $b = strtotime($out);
    if (date('Y-m', $a) === date('Y-m', $b)) {
        return date('j', $a) . '-' . date('j', $b) . ' ' . NAMA_BULAN[(int) date('n', $b)];
    }
    return date('j', $a) . ' ' . NAMA_BULAN[(int) date('n', $a)] . ' - ' . date('j', $b) . ' ' . NAMA_BULAN[(int) date('n', $b)];
}

/** Jumlah malam antara tanggal check-in dan check-out. */
function jumlah_malam($in, $out): int
{
    return (int) ((strtotime($out) - strtotime($in)) / 86400);
}

/** Cek string tanggal berformat YYYY-MM-DD yang valid. */
function tanggal_valid($s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $s);
    return $d && $d->format('Y-m-d') === $s;
}

function hari_ini(): string
{
    return date('Y-m-d');
}

/** Jumlah karakter (aman untuk huruf non-ASCII, tanpa butuh ekstensi mbstring). */
function panjang_teks(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

/** Inisial nama untuk avatar: "Andi Pratama" -> "AP". */
function inisial($nama): string
{
    $hasil = '';
    foreach (array_slice(preg_split('/\s+/', trim($nama)), 0, 2) as $kata) {
        if (preg_match('/^./u', $kata, $m)) {
            $hasil .= strtoupper($m[0]);
        }
    }
    return $hasil;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------------------------------------------------------------
 * Flash message (pesan satu kali setelah redirect)
 * ------------------------------------------------------------- */
function set_flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampil_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $ikon = ['success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill', 'warning' => 'exclamation-circle-fill', 'info' => 'info-circle-fill'][$f['tipe']] ?? 'info-circle-fill';
    // pesan flash boleh berisi <strong> dari kode kita sendiri, data pengguna di-escape saat set_flash dipanggil
    echo '<div class="alert alert-' . e($f['tipe']) . ' alert-dismissible fade show rounded-3 d-flex align-items-center gap-2" role="alert">'
        . '<i class="bi bi-' . $ikon . '"></i><div>' . $f['pesan'] . '</div>'
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
}

/* ---------------------------------------------------------------
 * CSRF token untuk semua form POST
 * ------------------------------------------------------------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function cek_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid (token CSRF salah). Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------------------------------------------------------------
 * Tampilan status
 * ------------------------------------------------------------- */
const LABEL_STATUS = ['dipesan' => 'Dipesan', 'checkin' => 'Check-in', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];

function badge_status(string $status): string
{
    return '<span class="st st-' . e($status) . '">' . e(LABEL_STATUS[$status] ?? $status) . '</span>';
}

function badge_kamar(string $status): string
{
    return $status === 'aktif'
        ? '<span class="st st-checkin">Aktif</span>'
        : '<span class="st st-perbaikan">Perbaikan</span>';
}

/** Ikon Bootstrap Icons untuk nama fasilitas. */
function ikon_fasilitas(string $nama): string
{
    $peta = [
        'wi-fi' => 'wifi', 'wifi' => 'wifi', 'ac' => 'snow', 'tv' => 'tv', 'sarapan' => 'cup-hot',
        'brankas' => 'safe', 'kulkas mini' => 'cup', 'bathtub' => 'droplet', 'balkon' => 'tree',
    ];
    return $peta[strtolower(trim($nama))] ?? 'check2';
}

function daftar_fasilitas(string $fasilitas): string
{
    $html = [];
    foreach (array_filter(array_map('trim', explode(',', $fasilitas))) as $f) {
        $html[] = '<span class="me-3 text-nowrap"><i class="bi bi-' . ikon_fasilitas($f) . '"></i> ' . e($f) . '</span>';
    }
    return implode('', $html);
}

/** URL foto tipe kamar (atau gambar cadangan bila belum ada foto). */
function foto_tipe($foto, string $root): string
{
    if ($foto && is_file(__DIR__ . '/../uploads/' . $foto)) {
        return $root . 'uploads/' . rawurlencode($foto);
    }
    return $root . 'assets/img/hotel.jpg';
}

/* ---------------------------------------------------------------
 * Ketersediaan kamar
 *   sisa tipe X pada [in, out) = kamar aktif tipe X
 *     - baris reservasi_kamar tipe X pada reservasi Dipesan/Check-in
 *       yang tanggalnya beririsan (tanggal check-out tidak dihitung).
 * ------------------------------------------------------------- */
function ketersediaan(mysqli $db, string $in, string $out, ?int $hanya_tipe = null): array
{
    $sql = "SELECT t.*,
              (SELECT COUNT(*) FROM kamar k
                 WHERE k.tipe_kamar_id = t.id AND k.status = 'aktif') AS total_aktif,
              (SELECT COUNT(*) FROM reservasi_kamar rk
                 JOIN reservasi r ON r.id = rk.reservasi_id
                 WHERE rk.tipe_kamar_id = t.id
                   AND r.status IN ('dipesan', 'checkin')
                   AND r.tanggal_checkin < ? AND r.tanggal_checkout > ?) AS terpakai
            FROM tipe_kamar t";
    if ($hanya_tipe !== null) {
        $sql .= ' WHERE t.id = ?';
    }
    $sql .= ' ORDER BY t.harga_per_malam';
    $stmt = $db->prepare($sql);
    if ($hanya_tipe !== null) {
        $stmt->bind_param('ssi', $out, $in, $hanya_tipe);
    } else {
        $stmt->bind_param('ss', $out, $in);
    }
    $stmt->execute();
    $hasil = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $row['sisa'] = max(0, (int) $row['total_aktif'] - (int) $row['terpakai']);
        $hasil[(int) $row['id']] = $row;
    }
    return $hasil;
}

/**
 * Validasi tanggal pencarian/reservasi.
 * Mengembalikan pesan error, atau null bila valid.
 */
function cek_rentang_tanggal($in, $out): ?string
{
    if (!tanggal_valid($in) || !tanggal_valid($out)) {
        return 'Tanggal check-in dan check-out wajib diisi dengan benar.';
    }
    if ($in < hari_ini()) {
        return 'Tanggal check-in tidak boleh sebelum hari ini.';
    }
    if ($out <= $in) {
        return 'Tanggal check-out harus setelah tanggal check-in.';
    }
    if (jumlah_malam($in, $out) > 30) {
        return 'Maksimal lama menginap 30 malam.';
    }
    return null;
}

/**
 * Ringkasan kamar per reservasi.
 * Mengembalikan [reservasi_id => ['ringkas' => '2 Deluxe, 1 Family', 'nomor' => '201, 202', 'foto' => 'deluxe.jpg', 'jumlah' => 3]]
 */
function ringkasan_kamar(mysqli $db, array $ids, bool $nama_lengkap = false): array
{
    if (!$ids) {
        return [];
    }
    $ids = array_values(array_map('intval', $ids));
    $tanda = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("SELECT rk.reservasi_id, t.nama, t.foto, k.nomor
                          FROM reservasi_kamar rk
                          JOIN tipe_kamar t ON t.id = rk.tipe_kamar_id
                          LEFT JOIN kamar k ON k.id = rk.kamar_id
                          WHERE rk.reservasi_id IN ($tanda)
                          ORDER BY rk.reservasi_id, t.harga_per_malam, k.nomor");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();

    $per = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $id = (int) $r['reservasi_id'];
        $nama = $nama_lengkap ? $r['nama'] : preg_replace('/\s+Room$/i', '', $r['nama']);
        $per[$id]['tipe'][$nama] = ($per[$id]['tipe'][$nama] ?? 0) + 1;
        $per[$id]['foto'] ??= $r['foto'];
        if ($r['nomor'] !== null) {
            $per[$id]['nomor'][] = $r['nomor'];
        }
    }

    $hasil = [];
    foreach ($per as $id => $p) {
        $bagian = [];
        foreach ($p['tipe'] as $nama => $n) {
            $bagian[] = $n . ' ' . $nama;
        }
        $hasil[$id] = [
            'ringkas' => implode(', ', $bagian),
            'nomor'   => implode(', ', $p['nomor'] ?? []),
            'foto'    => $p['foto'],
            'jumlah'  => array_sum($p['tipe']),
        ];
    }
    return $hasil;
}

/** Navigasi halaman (pagination) Bootstrap. $params = query string lain yang dipertahankan. */
function paginasi(int $total, int $per_halaman, int $halaman, array $params = []): string
{
    $jumlah = (int) ceil($total / $per_halaman);
    if ($jumlah <= 1) {
        return '';
    }
    $html = '<ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $jumlah; $i++) {
        $url = '?' . http_build_query(array_merge($params, ['hal' => $i]));
        $aktif = $i === $halaman;
        $html .= '<li class="page-item' . ($aktif ? ' active' : '') . '"><a class="page-link' . ($aktif ? ' bg-navy border-0' : ' text-body') . '" href="' . e($url) . '">' . $i . '</a></li>';
    }
    return $html . '</ul>';
}
