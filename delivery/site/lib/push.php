<?php
declare(strict_types=1);

/**
 * إشعارات الموبايل (Web Push) — PHP صافي من غير مكتبات.
 *
 * بيستخدم: openssl (مفاتيح P-256 + ECDH + AES-128-GCM + توقيع ES256)،
 * و hash_hkdf، و curl. كل ده موجود في أي استضافة PHP عادية.
 *
 * - مفاتيح VAPID بتتولّد لوحدها أول مرة وبتتحفظ في جدول app_kv.
 * - الجداول بتتعمل لوحدها لو مش موجودة (عشان الموقع اللي شغّال
 *   ميحتاجش حد يشغّل SQL بإيده بعد التحديث).
 * - الإرسال بيحصل بعد ما الصفحة تتبعت للمستخدم، فمش بيبطّأ أي حاجة.
 * - أي فشل هنا بيتسكت عليه: الإشعار جوّه التطبيق بيفضل موجود.
 *
 * المرجع: RFC 8291 (التشفير) و RFC 8292 (VAPID) و RFC 8188 (aes128gcm).
 */

const PUSH_TTL = 86400;          // لو الموبايل مقفول، الإشعار يستنى لحد يوم
const PUSH_MAX_SUBS = 8;         // أقصى عدد أجهزة لكل حساب

function b64u_enc(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64u_dec(string $s): string {
    $s = strtr($s, '-_', '+/');
    return (string) base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
}

/** الجداول — بتتعمل مرة واحدة لو مش موجودة. */
function push_tables(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS app_kv (
        k  VARCHAR(40) PRIMARY KEY,
        v  TEXT NOT NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS push_subs (
        id          CHAR(32) PRIMARY KEY,
        user_id     CHAR(32) NOT NULL,
        ep_hash     CHAR(64) NOT NULL UNIQUE,
        endpoint    TEXT NOT NULL,
        p256dh      VARCHAR(120) NOT NULL,
        auth        VARCHAR(48) NOT NULL,
        ua          VARCHAR(160) NULL,
        created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_ok     DATETIME NULL,
        KEY (user_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/** المفتاح العام الخام (65 بايت) من مفتاح openssl. */
function push_raw_public($key): string {
    $d = openssl_pkey_get_details($key);
    if (!$d || empty($d['ec']['x']) || empty($d['ec']['y'])) throw new RuntimeException('ec details');
    return "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
}

/** مفتاح عام خام (65 بايت) ← PEM عشان openssl يقبله. */
function push_pem_from_raw(string $raw): string {
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

function push_new_key() {
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$k) throw new RuntimeException('openssl_pkey_new');
    return $k;
}

/** مفاتيح VAPID: [private PEM, public raw b64url]. بتتولّد مرة واحدة بس. */
function vapid_keys(): ?array {
    static $cache = null;
    if ($cache !== null) return $cache ?: null;
    try {
        push_tables();
        $pem = val("SELECT v FROM app_kv WHERE k = 'vapid_private'");
        if (!$pem) {
            $k = push_new_key();
            openssl_pkey_export($k, $out);
            q("INSERT IGNORE INTO app_kv (k, v) VALUES ('vapid_private', ?)", [$out]);
            $pem = val("SELECT v FROM app_kv WHERE k = 'vapid_private'");   // لو طلبين في نفس اللحظة
        }
        $priv = openssl_pkey_get_private((string) $pem);
        if (!$priv) throw new RuntimeException('vapid key');
        return $cache = [(string) $pem, b64u_enc(push_raw_public($priv))];
    } catch (Throwable $e) {
        error_log('push: ' . $e->getMessage());
        $cache = false;
        return null;
    }
}

function push_public_key(): ?string { return vapid_keys()[1] ?? null; }

/** توقيع ES256: openssl بيرجّع DER، و JWT محتاج R||S (64 بايت). */
function push_der_to_raw(string $der): string {
    $o = 2;                                   // SEQUENCE
    if (ord($der[1]) & 0x80) $o += ord($der[1]) & 0x7f;
    $parts = [];
    for ($i = 0; $i < 2; $i++) {
        $len = ord($der[$o + 1]);             // INTEGER
        $int = substr($der, $o + 2, $len);
        $parts[] = str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
        $o += 2 + $len;
    }
    return $parts[0] . $parts[1];
}

function push_vapid_header(string $endpoint): ?string {
    $keys = vapid_keys();
    if (!$keys) return null;
    $u = parse_url($endpoint);
    if (empty($u['scheme']) || empty($u['host'])) return null;
    $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
    $sub = abs_url('');
    if (!preg_match('#^https://#', $sub)) $sub = 'https://sekka.invalid/';   // VAPID لازم https أو mailto
    $h = b64u_enc(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
    $p = b64u_enc(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
    if (!openssl_sign("$h.$p", $sig, $keys[0], OPENSSL_ALGO_SHA256)) return null;
    return 'vapid t=' . "$h.$p." . b64u_enc(push_der_to_raw($sig)) . ', k=' . $keys[1];
}

/** تشفير الرسالة لجهاز واحد (RFC 8291، aes128gcm). */
function push_encrypt(string $payload, string $p256dh, string $auth): ?string {
    $uaPub = b64u_dec($p256dh);
    $authSecret = b64u_dec($auth);
    if (strlen($uaPub) !== 65 || $uaPub[0] !== "\x04" || strlen($authSecret) < 16) return null;

    $local = push_new_key();
    $asPub = push_raw_public($local);
    $peer  = openssl_pkey_get_public(push_pem_from_raw($uaPub));
    if (!$peer) return null;
    $shared = openssl_pkey_derive($peer, $local, 32);
    if ($shared === false || strlen($shared) !== 32) return null;

    $salt  = random_bytes(16);
    $ikm   = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $uaPub . $asPub, $authSecret);
    $cek   = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

    $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
    if ($cipher === false) return null;
    return $salt . pack('N', 4096) . chr(65) . $asPub . $cipher . $tag;
}

// ── الطابور: بيتجمّع أثناء الطلب ويتبعت بعد ما الصفحة توصل ─────────

function push_queue(string $userId, array $msg): void {
    static $registered = false;
    $GLOBALS['__push_q'][] = [$userId, $msg];
    if (!$registered) {
        $registered = true;
        register_shutdown_function('push_flush');
    }
}

function push_flush(): void {
    $q = $GLOBALS['__push_q'] ?? [];
    $GLOBALS['__push_q'] = [];
    if (!$q || !function_exists('curl_multi_init')) return;

    // نبعت الصفحة للمستخدم الأول، وبعدين نكلّم سيرفرات الإشعارات
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    ignore_user_abort(true);

    try {
        push_tables();
        if (!vapid_keys()) return;
        $byUser = [];
        foreach ($q as [$uid, $msg]) $byUser[$uid][] = $msg;
        $in = implode(',', array_fill(0, count($byUser), '?'));
        $subs = rows("SELECT id, user_id, endpoint, p256dh, auth FROM push_subs WHERE user_id IN ($in)", array_keys($byUser));
        if (!$subs) return;

        $mh = curl_multi_init();
        $handles = [];
        foreach ($subs as $s) {
            foreach ($byUser[$s['user_id']] as $msg) {
                $json = json_encode($msg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $body = push_encrypt((string) $json, $s['p256dh'], $s['auth']);
                $auth = push_vapid_header($s['endpoint']);
                if ($body === null || $auth === null) continue;
                $ch = curl_init($s['endpoint']);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 10,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/octet-stream',
                        'Content-Encoding: aes128gcm',
                        'TTL: ' . PUSH_TTL,
                        'Urgency: high',
                        'Authorization: ' . $auth,
                    ],
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[] = [$ch, $s['id']];
            }
        }
        do {
            $st = curl_multi_exec($mh, $running);
            if ($running) curl_multi_select($mh, 1.0);
        } while ($running && $st === CURLM_OK);

        foreach ($handles as [$ch, $sid]) {
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($code === 404 || $code === 410) {
                q('DELETE FROM push_subs WHERE id = ?', [$sid]);        // الجهاز لغى الاشتراك
            } elseif ($code >= 200 && $code < 300) {
                q('UPDATE push_subs SET last_ok = NOW() WHERE id = ?', [$sid]);
            } elseif ($code) {
                error_log("push: HTTP $code");
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    } catch (Throwable $e) {
        error_log('push: ' . $e->getMessage());
    }
}

// ── الاشتراك ─────────────────────────────────────────────────────

function push_subscribe(string $userId, string $endpoint, string $p256dh, string $auth): bool {
    if (!preg_match('#^https://[^\s]{10,}$#', $endpoint) || strlen($endpoint) > 1000) return false;
    if (strlen(b64u_dec($p256dh)) !== 65 || strlen(b64u_dec($auth)) < 16) return false;
    push_tables();
    $hash = hash('sha256', $endpoint);
    // لو الجهاز ده كان متسجّل لحساب تاني (حد سجّل خروج ودخل بحساب تاني)، ينقل للحساب الجديد
    q('DELETE FROM push_subs WHERE ep_hash = ?', [$hash]);
    q('INSERT INTO push_subs (id, user_id, ep_hash, endpoint, p256dh, auth, ua) VALUES (?,?,?,?,?,?,?)',
      [new_id(), $userId, $hash, $endpoint, $p256dh, $auth, mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160)]);
    // نحافظ على آخر 8 أجهزة بس
    $old = rows('SELECT id FROM push_subs WHERE user_id = ? ORDER BY created_at DESC LIMIT 100 OFFSET ' . PUSH_MAX_SUBS, [$userId]);
    foreach ($old as $o) q('DELETE FROM push_subs WHERE id = ?', [$o['id']]);
    return true;
}

function push_unsubscribe(string $userId, string $endpoint): void {
    push_tables();
    q('DELETE FROM push_subs WHERE user_id = ? AND ep_hash = ?', [$userId, hash('sha256', $endpoint)]);
}
