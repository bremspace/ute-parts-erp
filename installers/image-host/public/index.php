<?php

declare(strict_types=1);

// Panel + API untuk host gambar img.uteparts.id.
// Satu file, tanpa framework, menyimpan state di SQLite.

const IMG_ROOT = '/srv/img';
const FILE_DIR = IMG_ROOT.'/produk';
const PRIVATE_DIR = IMG_ROOT.'/private';
const DB_PATH = IMG_ROOT.'/app/db.sqlite';
const HOTLINK_CONF = '/etc/nginx/conf.d/ute-hotlink-map.conf';

date_default_timezone_set('Asia/Jakarta');
session_start();

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $new = ! file_exists(DB_PATH);
    $pdo = new PDO('sqlite:'.DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if ($new) {
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE, password TEXT, role TEXT, created_at TEXT)');
        $pdo->exec('CREATE TABLE tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, label TEXT, hash TEXT UNIQUE, created_at TEXT)');
        $pdo->exec('CREATE TABLE logs (id INTEGER PRIMARY KEY AUTOINCREMENT, actor TEXT, action TEXT, sku TEXT, filename TEXT, ip TEXT, created_at TEXT)');
        $pdo->exec('CREATE TABLE settings (key TEXT PRIMARY KEY, value TEXT)');
    }

    return $pdo;
}

function setting(string $key, string $default = ''): string
{
    $s = db()->prepare('SELECT value FROM settings WHERE key=?');
    $s->execute([$key]);
    $v = $s->fetchColumn();

    return $v === false ? $default : (string) $v;
}

function set_setting(string $key, string $value): void
{
    $s = db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value');
    $s->execute([$key, $value]);
}

function watermarkSettings(): array
{
    $hex = ltrim(trim(setting('wm_color', '#ffffff')), '#');
    if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        $hex = 'ffffff';
    }

    return [
        'enabled' => setting('wm_enabled', '0') === '1',
        'text' => trim(setting('wm_text', 'UTE PARTS')),
        'position' => setting('wm_position', 'br'),
        'opacity' => max(0, min(100, (int) setting('wm_opacity', '20'))),
        'size' => max(8, min(120, (int) setting('wm_size', '28'))),
        'color' => $hex,
    ];
}

function watermarkFont(): ?string
{
    foreach ([
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
    ] as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

function watermarkPosition(string $position, int $w, int $h, int $tw, int $th, int $pad): array
{
    $x = match ($position) {
        'tl', 'bl' => $pad,
        'tr', 'br' => $w - $tw - $pad,
        default => intdiv($w - $tw, 2),
    };
    $y = match ($position) {
        'tl', 'tr' => $pad,
        'bl', 'br' => $h - $th - $pad,
        default => intdiv($h - $th, 2),
    };

    return [max(0, $x), max(0, $y)];
}

function applyWatermark(string $bytes): string
{
    $cfg = watermarkSettings();
    if (! $cfg['enabled'] || $cfg['text'] === '') {
        return $bytes;
    }

    $src = @imagecreatefromstring($bytes);
    if (! $src) {
        return $bytes;
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $r = hexdec(substr($cfg['color'], 0, 2));
    $g = hexdec(substr($cfg['color'], 2, 2));
    $b = hexdec(substr($cfg['color'], 4, 2));
    $alpha = (int) round(127 * (1 - $cfg['opacity'] / 100));
    $color = imagecolorallocatealpha($src, $r, $g, $b, $alpha);
    $font = watermarkFont();

    $box = ($font !== null && function_exists('imagettftext'))
        ? @imagettfbbox($cfg['size'], 0, $font, $cfg['text'])
        : false;

    if (is_array($box)) {
        $tw = max(1, abs((int) $box[2] - (int) $box[0]));
        $th = max(1, abs((int) $box[5] - (int) $box[3]));
        $pad = max(4, intdiv($cfg['size'], 3));
        [$x, $y] = watermarkPosition($cfg['position'], $w, $h, $tw, $th, $pad);
        imagettftext($src, $cfg['size'], 0, $x, $y + $th, $color, $font, $cfg['text']);
    } else {
        // Fallback tanpa TrueType: font bawaan GD, ukuran 1..5.
        $gdFont = max(1, min(5, intdiv($cfg['size'], 16)));
        $tw = imagefontwidth($gdFont) * strlen($cfg['text']);
        $th = imagefontheight($gdFont);
        [$x, $y] = watermarkPosition($cfg['position'], $w, $h, $tw, $th, 6);
        imagestring($src, $gdFont, $x, $y, $cfg['text'], $color);
    }

    ob_start();
    $ok = @imagewebp($src, null, 82);
    $out = ob_get_clean();
    imagedestroy($src);

    return ($ok && is_string($out) && $out !== '') ? $out : $bytes;
}

function sanitizeSku(string $sku): string
{
    $sku = strtolower(trim($sku));
    $sku = preg_replace('/[^a-z0-9-]+/', '-', $sku) ?? '';
    $sku = trim(preg_replace('/-+/', '-', $sku) ?? '', '-');

    return $sku !== '' ? $sku : 'produk';
}

function fileName(string $sku, int $index, bool $thumb): string
{
    $base = $index <= 1 ? $sku : $sku.'-'.$index;

    return $thumb ? $base.'-thumb.webp' : $base.'.webp';
}

function baseUrl(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'img.uteparts.id';

    return 'https://'.$host.'/produk/';
}

function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function log_act(string $actor, string $action, string $sku = '', string $filename = ''): void
{
    $s = db()->prepare('INSERT INTO logs(actor,action,sku,filename,ip,created_at) VALUES(?,?,?,?,?,?)');
    $s->execute([$actor, $action, $sku, $filename, $_SERVER['REMOTE_ADDR'] ?? '-', date('Y-m-d H:i:s')]);
}

function cf_config(): array
{
    return [
        'zone' => trim(setting('cf_zone_id', '')),
        'token' => trim(setting('cf_api_token', '')),
    ];
}

function cf_purge_urls(array $urls): bool
{
    $cfg = cf_config();
    if ($cfg['zone'] === '' || $cfg['token'] === '' || $urls === []) {
        return false;
    }

    $payload = json_encode(['files' => array_values(array_unique($urls))]);
    $ch = curl_init('https://api.cloudflare.com/client/v4/zones/'.rawurlencode($cfg['zone']).'/purge_cache');
    if ($ch === false) {
        return false;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer '.$cfg['token'],
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $code >= 200 && $code < 300;
}

function tokenAuth(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (! preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
        return null;
    }
    $hash = hash('sha256', trim($m[1]));
    $s = db()->prepare('SELECT label FROM tokens WHERE hash=?');
    $s->execute([$hash]);
    $label = $s->fetchColumn();

    return $label === false ? null : (string) $label;
}

function currentTokenHash(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (! preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
        return null;
    }

    return hash('sha256', trim($m[1]));
}

function privateSignedUrl(string $path, string $key, int $ttl = 2592000): string
{
    $exp = time() + $ttl;
    $sig = hash_hmac('sha256', $path.'|'.$exp, $key);
    $host = $_SERVER['HTTP_HOST'] ?? 'img.uteparts.id';

    return 'https://'.$host.'/api/private-file?p='.rawurlencode($path)
        .'&e='.$exp.'&s='.$sig;
}

function verifyPrivateSignature(string $path, string $exp, string $sig): bool
{
    if ($exp < time()) {
        return false;
    }
    $s = db()->query('SELECT hash FROM tokens');
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $hash) {
        if (hash_equals(hash_hmac('sha256', $path.'|'.$exp, (string) $hash), $sig)) {
            return true;
        }
    }

    return false;
}

function storePrivateUpload(string $scope, string $bytes, string $actor): array
{
    if (strlen($bytes) < 16 || strlen($bytes) > 10 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file tidak valid (maks 10MB).');
    }
    if (@getimagesizefromstring($bytes) === false) {
        throw new RuntimeException('Isi file bukan gambar valid.');
    }
    $bytes = toWebP($bytes);
    $scope = strtolower(preg_replace('/[^a-z0-9-]+/', '-', $scope) ?: 'member');
    $name = $scope.'/'.bin2hex(random_bytes(16)).'.webp';
    if (! is_dir(PRIVATE_DIR.'/'.$scope)) {
        @mkdir(PRIVATE_DIR.'/'.$scope, 0770, true);
    }
    if (file_put_contents(PRIVATE_DIR.'/'.$name, $bytes) === false) {
        throw new RuntimeException('Gagal menulis file privat.');
    }
    log_act($actor, 'upload-private', $scope, $name);

    $path = 'private/'.$name;
    $key = currentTokenHash() ?? '';

    return [
        'path' => $path,
        'url' => $key !== '' ? privateSignedUrl($path, $key) : '',
        'name' => $name,
    ];
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $s = db()->prepare('SELECT * FROM users WHERE id=?');
    $s->execute([(int) $_SESSION['user_id']]);
    $row = $s->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function requireRole(string ...$roles): array
{
    $u = currentUser();
    if (! $u || ! in_array($u['role'], $roles, true)) {
        http_response_code(403);
        echo 'Akses ditolak. <a href="/panel">Login</a>';
        exit;
    }

    return $u;
}

function writeHotlink(): void
{
    $domains = array_filter(array_map('trim', explode(',', setting('allowed_domains', 'uteparts.id,www.uteparts.id,localhost,127.0.0.1'))));
    $lines = ['map $http_referer $ute_hotlink_ok {', '    default 0;', '    "" 1;'];
    foreach ($domains as $d) {
        $d = str_replace(['http://', 'https://', '/'], '', $d);
        if ($d === '') {
            continue;
        }
        $q = preg_quote($d, '/');
        $lines[] = '    ~^https?://(?:www\.)?'.$q.'(?::[0-9]+)?(/|$) 1;';
    }
    $lines[] = '}';
    @file_put_contents(HOTLINK_CONF, implode("\n", $lines)."\n");
    @shell_exec('sudo -n /usr/sbin/nginx -t >/dev/null 2>&1 && sudo -n /usr/sbin/nginx -s reload >/dev/null 2>&1');
}

function toWebP(string $bytes): string
{
    $info = @getimagesizefromstring($bytes);
    if ($info && ($info['mime'] ?? '') === 'image/webp') {
        return $bytes;
    }

    $image = @imagecreatefromstring($bytes);
    if (! $image) {
        throw new RuntimeException('Format gambar tidak dikenali.');
    }
    ob_start();
    $ok = @imagewebp($image, null, 82);
    $out = ob_get_clean();
    imagedestroy($image);
    if (! $ok || ! is_string($out) || $out === '') {
        throw new RuntimeException('Gagal mengonversi gambar ke WebP.');
    }

    return $out;
}

function makeThumb(string $bytes, int $max = 320): string
{
    $info = @getimagesizefromstring($bytes);
    if (! $info) {
        throw new RuntimeException('Format gambar tidak dikenali.');
    }

    $src = @imagecreatefromstring($bytes);
    if (! $src) {
        throw new RuntimeException('Format gambar tidak dikenali.');
    }

    $w = imagesx($src);
    $h = imagesy($src);
    if ($w < 1 || $h < 1) {
        imagedestroy($src);
        throw new RuntimeException('Dimensi gambar tidak valid.');
    }

    $scale = min($max / $w, $max / $h, 1.0);
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));

    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefill($dst, 0, 0, $transparent);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

    ob_start();
    $ok = @imagewebp($dst, null, 80);
    $out = ob_get_clean();
    imagedestroy($src);
    imagedestroy($dst);

    if (! $ok || ! is_string($out) || $out === '') {
        throw new RuntimeException('Gagal membuat thumbnail.');
    }

    return $out;
}

function storeUpload(string $sku, int $index, bool $thumb, string $bytes, string $actor): array
{
    if (strlen($bytes) < 16 || strlen($bytes) > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file tidak valid (maks 3MB).');
    }
    if (@getimagesizefromstring($bytes) === false) {
        throw new RuntimeException('Isi file bukan gambar valid.');
    }
    $bytes = toWebP($bytes);
    $bytes = applyWatermark($bytes);

    $name = fileName($sku, $index, $thumb);
    if (! is_dir(FILE_DIR)) {
        @mkdir(FILE_DIR, 0775, true);
    }
    if (file_put_contents(FILE_DIR.'/'.$name, $bytes) === false) {
        throw new RuntimeException('Gagal menulis file.');
    }

    // Full upload selalu menghasilkan thumbnail agar panel/ERP tidak 404.
    if (! $thumb) {
        $thumbBytes = makeThumb($bytes);
        $thumbName = fileName($sku, $index, true);
        @file_put_contents(FILE_DIR.'/'.$thumbName, $thumbBytes);
    }

    log_act($actor, 'upload', $sku, $name);

    $full = $thumb
        ? fileName($sku, $index, false)
        : $name;
    $thumbName = fileName($sku, $index, true);

    return [
        'url' => baseUrl().$full,
        'thumb' => baseUrl().$thumbName,
        'path' => 'produk/'.$full,
        'thumb_path' => 'produk/'.$thumbName,
        'name' => $name,
    ];
}

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// ---------------- API ----------------
if ($uri === '/api/private-file' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $path = (string) ($_GET['p'] ?? '');
    $exp = (string) ($_GET['e'] ?? '');
    $sig = (string) ($_GET['s'] ?? '');
    if (! preg_match('#^private/[a-z0-9-]+/[a-f0-9]{32}\.webp$#', $path)
        || ! verifyPrivateSignature($path, $exp, $sig)) {
        http_response_code(403);
        echo 'Akses ditolak.';
        exit;
    }
    $file = IMG_ROOT.'/'.$path;
    if (! is_file($file)) {
        http_response_code(404);
        echo 'File tidak ditemukan.';
        exit;
    }
    header('Content-Type: image/webp');
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
    exit;
}

if ($uri === '/api/upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $actor = tokenAuth();
    if ($actor === null) {
        json_out(['success' => false, 'message' => 'Token tidak valid.'], 401);
    }
    $bytes = file_get_contents('php://input');
    $isPrivate = (string) ($_SERVER['HTTP_X_PRIVATE'] ?? '0') === '1';
    try {
        if ($isPrivate) {
            $scope = (string) ($_SERVER['HTTP_X_SCOPE'] ?? 'member');
            json_out(['success' => true, 'data' => storePrivateUpload($scope, $bytes ?: '', 'token:'.$actor)]);
        }
        $sku = sanitizeSku((string) ($_SERVER['HTTP_X_SKU'] ?? ''));
        $index = max(1, (int) ($_SERVER['HTTP_X_INDEX'] ?? 1));
        $thumb = (string) ($_SERVER['HTTP_X_THUMB'] ?? '0') === '1';
        json_out(['success' => true, 'data' => storeUpload($sku, $index, $thumb, $bytes ?: '', 'token:'.$actor)]);
    } catch (Throwable $e) {
        json_out(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

if ($uri === '/api/files') {
    $actor = tokenAuth();
    if ($actor === null) {
        json_out(['success' => false, 'message' => 'Token tidak valid.'], 401);
    }
    $files = [];
    foreach (glob(FILE_DIR.'/*') ?: [] as $path) {
        if (! is_file($path)) {
            continue;
        }
        $name = basename($path);
        if (! preg_match('/\.(webp|jpe?g|png)$/i', $name)) {
            continue;
        }
        $base = preg_replace('/[_-]thumb$/', '', pathinfo($name, PATHINFO_FILENAME)) ?? '';
        $isThumb = str_ends_with(pathinfo($name, PATHINFO_FILENAME), '-thumb');
        $fullName = $isThumb ? $base.'.webp' : $name;
        $thumbName = $isThumb ? $name : (str_replace('.webp', '', $name).'-thumb.webp');
        $files[] = [
            'name' => $name,
            'url' => baseUrl().$fullName,
            'thumb' => baseUrl().$thumbName,
            'size' => filesize($path),
            'mtime' => date('Y-m-d H:i:s', filemtime($path) ?: time()),
        ];
    }
    json_out(['success' => true, 'data' => ['files' => $files, 'count' => count($files)]]);
}

if ($uri === '/api/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $actor = tokenAuth();
    if ($actor === null) {
        json_out(['success' => false, 'message' => 'Token tidak valid.'], 401);
    }

    $name = basename((string) ($_POST['name'] ?? ''));
    if ($name === '' || $name === '.' || $name === '..' || ! preg_match('/\.(webp|jpe?g|png)$/i', $name)) {
        json_out(['success' => false, 'message' => 'Nama file tidak valid.'], 422);
    }

    $path = FILE_DIR.'/'.$name;
    if (is_file($path)) {
        if (! @unlink($path)) {
            json_out(['success' => false, 'message' => 'Gagal menghapus file.'], 500);
        }
        log_act($actor, 'delete', '', $name);
    }

    json_out(['success' => true, 'message' => 'File dihapus.']);
}

// ---------------- Panel ----------------
if ($uri === '/logout') {
    session_destroy();
    header('Location: /panel');
    exit;
}

header('Content-Type: text/html; charset=utf-8');

if ($uri === '/' || $uri === '/panel') {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'login') {
            $s = db()->prepare('SELECT * FROM users WHERE username=?');
            $s->execute([(string) ($_POST['username'] ?? '')]);
            $u = $s->fetch(PDO::FETCH_ASSOC);
            if ($u && password_verify((string) ($_POST['password'] ?? ''), (string) $u['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $u['id'];
                header('Location: /panel');
                exit;
            }
            $err = 'Login gagal.';
        }
    }

    $user = currentUser();
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Img Host Panel</title>';
    echo '<style>body{font-family:system-ui;background:#0b1120;color:#e5e7eb;margin:0;padding:24px;max-width:1180px;margin:auto}h2{margin-top:0}card{display:block;background:#111827;border:1px solid #1f2937;border-radius:12px;padding:16px;margin-bottom:16px}card.ok{border-color:#1fbf8f}card.bad{border-color:#ef4444}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px}input,select,button{font:inherit;padding:8px;border-radius:8px;border:1px solid #374151;background:#1f2937;color:#e5e7eb}button,.ghost{background:#5b4fe9;cursor:pointer;color:white;border:none;padding:8px 12px;border-radius:8px}.ghost{background:#374151}button:hover{filter:brightness(1.15)}.inline{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0}table{width:100%;border-collapse:collapse;font-size:13px}td,th{padding:8px;border-bottom:1px solid #1f2937;text-align:left}tr:hover{background:#1f293755}a{color:#93c5fd;text-decoration:none}code.token{background:#0b1120;border:1px solid #374151;padding:4px 8px;border-radius:6px;word-break:break-all}.rows{max-height:220px;overflow:auto;margin-top:8px}.row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px solid #1f2937;font-size:12px}.muted{color:#9ca3af;font-size:12px}.search{width:100%;margin-bottom:8px}</style></head><body>';
    echo '<h2>img.uteparts.id — Panel Gambar</h2>';

    if (! $user) {
        echo '<card><form method="post"><input type="hidden" name="action" value="login"><input name="username" placeholder="Username" required> <input type="password" name="password" placeholder="Password" required> <button>Masuk</button></form>';
        if ($err !== '') {
            echo '<p style="color:#fca5a5">'.htmlspecialchars($err).'</p>';
        }
        echo '</card></body></html>';
        exit;
    }

    echo '<p>Login sebagai <b>'.htmlspecialchars((string) $user['username']).'</b> ('.htmlspecialchars((string) $user['role']).') · <a href="/logout">Keluar</a></p>';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string) ($_POST['action'] ?? '');
        $role = (string) $user['role'];
        try {
            if ($action === 'upload' && in_array($role, ['admin', 'uploader'], true)) {
                $sku = sanitizeSku((string) ($_POST['sku'] ?? ''));
                $index = max(1, (int) ($_POST['index'] ?? 1));
                $thumb = ! empty($_POST['thumb']);
                $bytes = '';
                if (! empty($_FILES['file']['tmp_name'])) {
                    $bytes = (string) file_get_contents($_FILES['file']['tmp_name']);
                }
                $res = storeUpload($sku, $index, $thumb, $bytes, (string) $user['username']);
                echo '<card style="border-color:#1fbf8f">Tersimpan: '.htmlspecialchars($res['url']).'</card>';
            } elseif ($action === 'delete' && in_array($role, ['admin', 'uploader'], true)) {
                $name = basename((string) ($_POST['name'] ?? ''));
                @unlink(FILE_DIR.'/'.$name);
                log_act((string) $user['username'], 'delete', '', $name);
                cf_purge_urls([baseUrl().$name]);
                echo '<card>Dihapus: '.htmlspecialchars($name).'</card>';
            } elseif ($action === 'delete_bulk' && in_array($role, ['admin', 'uploader'], true)) {
                $names = array_values(array_filter(array_map('basename', (array) ($_POST['names'] ?? [])), fn ($n) => $n !== '' && $n !== '.' && $n !== '..'));
                $deleted = 0;
                $purgeUrls = [];
                foreach ($names as $name) {
                    if (! preg_match('/\.(webp|jpe?g|png)$/i', $name)) {
                        continue;
                    }
                    $path = FILE_DIR.'/'.$name;
                    if (is_file($path) && @unlink($path)) {
                        log_act((string) $user['username'], 'delete', '', $name);
                        $purgeUrls[] = baseUrl().$name;
                        $deleted++;
                    }
                }
                if ($purgeUrls !== []) {
                    cf_purge_urls($purgeUrls);
                }
                echo '<card>Dihapus massal: '.$deleted.' file.</card>';
            } elseif ($action === 'save_watermark' && $role === 'admin') {
                set_setting('wm_enabled', ! empty($_POST['wm_enabled']) ? '1' : '0');
                set_setting('wm_text', trim((string) ($_POST['wm_text'] ?? '')));
                set_setting('wm_position', in_array($_POST['wm_position'] ?? '', ['tl', 'tr', 'bl', 'br', 'center'], true) ? (string) $_POST['wm_position'] : 'br');
                set_setting('wm_opacity', (string) max(0, min(100, (int) ($_POST['wm_opacity'] ?? 20))));
                set_setting('wm_size', (string) max(8, min(120, (int) ($_POST['wm_size'] ?? 28))));
                set_setting('wm_color', (string) ($_POST['wm_color'] ?? '#ffffff'));
                log_act((string) $user['username'], 'save-watermark');
                echo '<card class="ok">Pengaturan watermark disimpan.</card>';
            } elseif ($action === 'save_cf' && $role === 'admin') {
                set_setting('cf_zone_id', trim((string) ($_POST['cf_zone_id'] ?? '')));
                set_setting('cf_api_token', trim((string) ($_POST['cf_api_token'] ?? '')));
                echo '<card>Config Cloudflare disimpan.</card>';
            } elseif ($action === 'purge_cache' && $role === 'admin') {
                $urls = array_filter(array_map('trim', explode("\n", (string) ($_POST['purge_urls'] ?? ''))));
                if ($urls === []) {
                    // purge everything
                    $cfg = cf_config();
                    if ($cfg['zone'] !== '' && $cfg['token'] !== '') {
                        $ch = curl_init('https://api.cloudflare.com/client/v4/zones/'.rawurlencode($cfg['zone']).'/purge_cache');
                        curl_setopt_array($ch, [
                            CURLOPT_POST => true,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$cfg['token'], 'Content-Type: application/json'],
                            CURLOPT_POSTFIELDS => json_encode(['purge_everything' => true]),
                            CURLOPT_TIMEOUT => 20,
                        ]);
                        $resp = curl_exec($ch);
                        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                        curl_close($ch);
                        echo $code >= 200 && $code < 300 ? '<card class="ok">Cache Cloudflare di-purge (semua).</card>' : '<card class="bad">Gagal purge: HTTP '.$code.'</card>';
                    } else {
                        echo '<card class="bad">Config Cloudflare belum diisi.</card>';
                    }
                } else {
                    $ok = cf_purge_urls($urls);
                    echo $ok ? '<card class="ok">Purge URL terpilih selesai.</card>' : '<card class="bad">Gagal purge URL (config?)</card>';
                }
            } elseif ($action === 'save_domains' && $role === 'admin') {
                set_setting('allowed_domains', (string) ($_POST['domains'] ?? ''));
                writeHotlink();
                echo '<card>Domain hotlink disimpan.</card>';
            } elseif ($action === 'add_token' && $role === 'admin') {
                $token = bin2hex(random_bytes(24));
                $s = db()->prepare('INSERT INTO tokens(label,hash,created_at) VALUES(?,?,?)');
                $s->execute([(string) ($_POST['label'] ?? 'token'), hash('sha256', $token), date('Y-m-d H:i:s')]);
                $_SESSION['revealed_token'] = $token;
                echo '<card class="ok">Token baru: <code class="token">'.htmlspecialchars($token).'</code></card>';
            } elseif ($action === 'reveal_token' && $role === 'admin') {
                $s = db()->prepare('SELECT password FROM users WHERE id=?');
                $s->execute([(int) $user['id']]);
                $hash = (string) $s->fetchColumn();
                if (! password_verify((string) ($_POST['verify_password'] ?? ''), $hash)) {
                    echo '<card class="bad">Password salah. Token tidak ditampilkan.</card>';
                } else {
                    echo '<card class="ok">Token aktif (hash tersimpan):</card>';
                    $s = db()->query('SELECT label,hash,created_at FROM tokens ORDER BY id DESC LIMIT 20');
                    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $t) {
                        echo '<div class="row"><b>'.htmlspecialchars((string) $t['label']).'</b><code>'.htmlspecialchars((string) $t['hash']).'</code><span>'.htmlspecialchars((string) $t['created_at']).'</span></div>';
                    }
                }
            } elseif ($action === 'add_user' && $role === 'admin') {
                $s = db()->prepare('INSERT INTO users(username,password,role,created_at) VALUES(?,?,?,?)');
                $s->execute([
                    (string) ($_POST['username'] ?? ''),
                    password_hash((string) ($_POST['password'] ?? ''), PASSWORD_DEFAULT),
                    in_array($_POST['role'] ?? '', ['admin', 'uploader', 'viewer'], true) ? (string) $_POST['role'] : 'viewer',
                    date('Y-m-d H:i:s'),
                ]);
                echo '<card>User dibuat.</card>';
            }
        } catch (Throwable $e) {
            echo '<card style="color:#fca5a5">Gagal: '.htmlspecialchars($e->getMessage()).'</card>';
        }
    }

    echo '<card><h3>Upload manual</h3><form method="post" enctype="multipart/form-data">';
    echo '<input type="hidden" name="action" value="upload">';
    echo 'SKU <input name="sku" placeholder="039438" required> Index <input type="number" name="index" value="1" min="1" style="width:70px"> ';
    echo '<label><input type="checkbox" name="thumb" value="1"> thumbnail</label> <input type="file" name="file" accept="image/*" required> <button>Upload</button></form></card>';

    echo '<card><h3>Daftar file</h3>';
    echo '<form method="post" id="bulkDeleteForm" onsubmit="return confirm(\'Hapus file terpilih?\')">';
    echo '<input type="hidden" name="action" value="delete_bulk">';
    echo '<div class="inline" style="margin-bottom:8px">';
    echo '<button type="submit" class="ghost">Hapus Terpilih</button>';
    echo '<button type="button" class="ghost" onclick="selectAllFiles(true)">Pilih Semua</button>';
    echo '<button type="button" class="ghost" onclick="selectAllFiles(false)">Batal Pilih</button>';
    echo '</div>';
    echo '<input class="search" id="fileSearch" placeholder="Cari SKU / nama file..." oninput="filterFiles()">';
    echo '<table id="fileTable"><thead><tr><th style="width:32px"><input type="checkbox" id="selectAll" onchange="toggleAll(this.checked)"></th><th>Preview</th><th>Nama</th><th>URL</th><th>Ukuran</th><th></th></tr></thead><tbody>';
    foreach (glob(FILE_DIR.'/*') ?: [] as $path) {
        if (! is_file($path)) {
            continue;
        }
        $name = basename($path);
        echo '<tr><td><input type="checkbox" name="names[]" value="'.htmlspecialchars($name).'" class="file-cb"></td>';
        $v = (int) @filemtime($path);
        echo '<td><a href="/produk/'.rawurlencode($name).'?v='.$v.'" target="_blank"><img src="/produk/'.rawurlencode($name).'?v='.$v.'" alt="'.htmlspecialchars($name).'" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #1f2937" loading="lazy"></a></td>';
        echo '<td>'.htmlspecialchars($name).'</td><td><a href="/produk/'.rawurlencode($name).'" target="_blank">buka</a></td><td>'.(int) filesize($path).'</td><td>';
        if (in_array((string) $user['role'], ['admin', 'uploader'], true)) {
            echo '<button type="button" onclick="deleteOne(\''.addslashes($name).'\')">Hapus</button>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table><p class="muted" id="fileCount"></p></form>';
    echo '<form id="singleDeleteForm" method="post" style="display:none"><input type="hidden" name="action" value="delete"><input type="hidden" name="name" id="singleDeleteName"></form>';
    echo '<script>function toggleAll(v){document.querySelectorAll(".file-cb").forEach(function(c){c.checked=v;});}function selectAllFiles(v){toggleAll(v);}function deleteOne(name){if(confirm("Hapus "+name+"?")){document.getElementById("singleDeleteName").value=name;document.getElementById("singleDeleteForm").submit();}}function filterFiles(){var q=document.getElementById("fileSearch").value.toLowerCase();var rows=document.querySelectorAll("#fileTable tbody tr");var n=0;rows.forEach(function(r){var show=r.innerText.toLowerCase().indexOf(q)>-1;r.style.display=show?"":"none";if(show)n++;});document.getElementById("fileCount").textContent=n+" file";}filterFiles();</script>';

    if ($user['role'] === 'admin') {
        echo '<card><h3>Domain hotlink yang diizinkan</h3><form method="post"><input type="hidden" name="action" value="save_domains"><input name="domains" style="width:70%" value="'.htmlspecialchars(setting('allowed_domains', 'uteparts.id,www.uteparts.id,localhost,127.0.0.1')).'"><button>Simpan</button></form>';
        echo '<p style="font-size:12px">Pisahkan koma. Referer kosong (buka langsung) tetap diizinkan.</p></card>';

        $wm = watermarkSettings();
        echo '<card><h3>Watermark gambar</h3><form method="post" class="inline">';
        echo '<input type="hidden" name="action" value="save_watermark">';
        echo '<label><input type="checkbox" name="wm_enabled" value="1"'.($wm['enabled'] ? ' checked' : '').'> Aktif</label>';
        echo 'Teks <input name="wm_text" style="width:180px" value="'.htmlspecialchars($wm['text']).'" placeholder="UTE PARTS">';
        echo 'Posisi <select name="wm_position">';
        foreach (['tl' => 'Kiri atas', 'tr' => 'Kanan atas', 'bl' => 'Kiri bawah', 'br' => 'Kanan bawah', 'center' => 'Tengah'] as $k => $label) {
            echo '<option value="'.$k.'"'.($wm['position'] === $k ? ' selected' : '').'>'.$label.'</option>';
        }
        echo '</select>';
        echo 'Opacity <input type="number" name="wm_opacity" min="0" max="100" style="width:70px" value="'.$wm['opacity'].'">%';
        echo 'Ukuran <input type="number" name="wm_size" min="8" max="120" style="width:70px" value="'.$wm['size'].'">px';
        echo 'Warna <input type="color" name="wm_color" value="#'.htmlspecialchars($wm['color']).'">';
        echo '<button>Simpan Watermark</button></form>';
        echo '<p class="muted">Berlaku untuk upload baru (full + thumbnail). File lama tidak diubah. Kosongkan teks untuk menonaktifkan efek.</p></card>';

        echo '<card><h3>Token mesin</h3><form method="post" class="inline"><input type="hidden" name="action" value="add_token"><input name="label" placeholder="cloud-vps"><button>Buat token</button></form>';
        if (! empty($_SESSION['revealed_token'])) {
            echo '<div class="ok">Token baru: <code class="token">'.htmlspecialchars((string) $_SESSION['revealed_token']).'</code></div>';
            unset($_SESSION['revealed_token']);
        }
        echo '<form method="post" class="inline" onsubmit="return confirm(\'Tampilkan hash token aktif?\')"><input type="hidden" name="action" value="reveal_token"><input type="password" name="verify_password" placeholder="Password admin untuk verifikasi"><button class="ghost">Lihat token</button></form>';
        $s = db()->query('SELECT label,created_at FROM tokens ORDER BY id DESC LIMIT 20');
        echo '<div class="rows">';
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $t) {
            echo '<div class="row"><b>'.htmlspecialchars((string) $t['label']).'</b><span>'.htmlspecialchars((string) $t['created_at']).'</span></div>';
        }
        echo '</div></card>';
        echo '<card><h3>Akun</h3><form method="post"><input type="hidden" name="action" value="add_user"><input name="username" placeholder="username"> <input type="password" name="password" placeholder="password"> <select name="role"><option>uploader</option><option>viewer</option><option>admin</option></select> <button>Tambah</button></form>';
        $s = db()->query('SELECT username,role FROM users ORDER BY id');
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $u2) {
            echo '<div>'.htmlspecialchars((string) $u2['username']).' — '.htmlspecialchars((string) $u2['role']).'</div>';
        }
        echo '</card>';
    }

    if ($user['role'] === 'admin') {
        $cfZone = setting('cf_zone_id', '');
        $cfToken = setting('cf_api_token', '');
        echo '<card><h3>Cloudflare Cache (Purge)</h3>';
        echo '<form method="post" class="inline">';
        echo '<input type="hidden" name="action" value="save_cf">';
        echo 'Zone ID <input name="cf_zone_id" style="width:260px" value="'.htmlspecialchars($cfZone).'" placeholder="zone id"> ';
        echo 'API Token <input type="password" name="cf_api_token" style="width:260px" value="'.htmlspecialchars($cfToken).'" placeholder="token"> ';
        echo '<button>Simpan CF Config</button></form>';
        echo '<form method="post" class="inline" style="margin-top:8px" onsubmit="return confirm(\'Purge seluruh cache Cloudflare?\')">';
        echo '<input type="hidden" name="action" value="purge_cache">';
        echo '<textarea name="purge_urls" style="width:100%;min-height:60px" placeholder="Opsional: daftar URL per baris. Kosong = purge everything."></textarea><br>';
        echo '<button>Purge Cache</button></form>';
        echo '<p class="muted">Purge otomatis dijalankan saat hapus file tunggal/bulk jika config terisi.</p></card>';
    }

    echo '<card><h3>Log</h3>';
    $s = db()->query('SELECT * FROM logs ORDER BY id DESC LIMIT 30');
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $l) {
        echo '<div>'.htmlspecialchars((string) $l['created_at']).' · '.htmlspecialchars((string) $l['actor']).' · '.htmlspecialchars((string) $l['action']).' · '.htmlspecialchars((string) $l['filename']).'</div>';
    }
    echo '</card></body></html>';
    exit;
}

http_response_code(404);
echo 'Not found';
