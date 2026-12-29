<?php
defined('APP') || exit;
/* Avisos al personal: campanita, sonido y notificaciones del dispositivo (Web Push, sin servicios externos de pago). */
/* tipo => [permiso que debe tener quien lo recibe, icono] */
const ALERT_KINDS = ['mesero' => ['mesas', 'bell'], 'cuenta' => ['mesas', 'receipt'], 'pedido' => ['mesas', 'bag'], 'voucher' => ['cobrar', 'clip'], 'listo' => ['mesas', 'chef'], 'evento' => ['eventos', 'cal']];

function user_can($u, $perm) {
    if ($u['role'] === 'propietario' || $u['role'] === 'super') return true;
    static $c = []; $r = (int)$u['role_id'];
    if (!isset($c[$r])) { $c[$r] = []; foreach (explode(',', (string)val('SELECT perms FROM roles WHERE id=?', [$r])) as $f) if (isset(FUNCS[$f])) $c[$r] = array_merge($c[$r], FUNCS[$f][2]); }
    return in_array($perm, $c[$r], true);
}
/* Crea el aviso. El envío a los teléfonos sale al terminar la respuesta, para no hacer esperar al cliente. */
function notify($kind, $title, $body, $order_id = null, $mesa_id = null, $call_id = null) {
    global $B, $PUSHQ;
    if (in_array($kind, ['pedido', 'listo', 'voucher'], true) && $order_id) alerts_done('kind=? AND order_id=?', [$kind, $order_id]);
    $id = ins('alerts', ['business_id' => $B['id'], 'kind' => $kind, 'title' => cut($title, 120), 'body' => cut($body, 200), 'order_id' => $order_id, 'mesa_id' => $mesa_id, 'call_id' => $call_id, 'user_id' => user()['id'] ?? null, 'created_at' => date('Y-m-d H:i:s')]);
    if (!isset($PUSHQ)) { $PUSHQ = []; register_shutdown_function('push_flush'); }
    $PUSHQ[] = ['kind' => $kind, 'biz' => $B['id'], 'by' => $kind === 'listo' ? (user()['id'] ?? 0) : 0, 'msg' => ['id' => $id, 'title' => cut($title, 120), 'body' => cut($body, 200), 'url' => $kind === 'evento' ? 'index.php?p=eventos&o=' . $order_id : ($order_id ? 'index.php?p=orden&id=' . $order_id : 'index.php?p=mesas'), 'icon' => $B['logo'] ? img($B['logo']) : 'assets/icon.png']];
}
function alerts_done($where, $a) { global $B; q("UPDATE alerts SET done=1 WHERE business_id=? AND done=0 AND ($where)", array_merge([$B['id']], $a)); }
/* La mesa o el pedido se cerró: ya no hay nada que atender ahí */
function close_calls($o) { if ($o['mesa_id']) q('UPDATE calls SET done=1 WHERE mesa_id=?', [$o['mesa_id']]); alerts_done('order_id=? OR (mesa_id IS NOT NULL AND mesa_id=?)', [$o['id'], (int)$o['mesa_id']]); }
function alerts_feed() {
    global $B; $k = []; foreach (ALERT_KINDS as $n => $x) if (can($x[0])) $k[] = $n; if (!$k) return ['pending' => [], 'recent' => [], 'last' => 0];
    $in = implode(',', array_fill(0, count($k), '?')); $c = 'id,kind,title,body,order_id,call_id,created_at,TIMESTAMPDIFF(MINUTE,created_at,NOW()) mins'; $since = date('Y-m-d H:i:s', time() - 18 * 3600); $a = array_merge([$B['id'], $since], $k);
    $f = function ($r) { $r['icon'] = ALERT_KINDS[$r['kind']][1]; $r['mins'] = max(0, (int)$r['mins']); $r['id'] = (int)$r['id']; return $r; };
    return ['pending' => array_map($f, rows("SELECT $c FROM alerts WHERE business_id=? AND created_at>? AND done=0 AND kind IN ($in) ORDER BY id DESC LIMIT 60", $a)), 'recent' => array_map($f, rows("SELECT $c FROM alerts WHERE business_id=? AND created_at>? AND done=1 AND kind IN ($in) ORDER BY id DESC LIMIT 15", $a)), 'last' => (int)val("SELECT COALESCE(MAX(id),0) FROM alerts WHERE business_id=? AND created_at>? AND kind IN ($in)", $a)];
}

/* ---------- Web Push (RFC 8291 y 8292) ---------- */
function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function unb64u($s) { return base64_decode(strtr((string)$s, '-_', '+/')); }
function ec_raw($key) { $d = openssl_pkey_get_details($key)['ec']; return "\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT); }
function ec_new() { return openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']); }
/* Llaves de la instalación; se crean una sola vez */
function vapid() {
    static $v = null; if ($v) return $v; $s = json_decode((string)val("SELECT v FROM settings WHERE k='vapid'"), true); if ($s) return $v = $s;
    if (!function_exists('openssl_pkey_derive') || !function_exists('curl_multi_init') || !($k = @ec_new()) || !@openssl_pkey_export($k, $pem)) return null;
    q("INSERT IGNORE INTO settings (k,v) VALUES ('vapid',?)", [json_encode(['pem' => $pem, 'pub' => b64u(ec_raw($k))])]); return $v = json_decode((string)val("SELECT v FROM settings WHERE k='vapid'"), true);
}
function push_encrypt($text, $p256, $auth) {
    $ua = unb64u($p256); $au = unb64u($auth); if (strlen($ua) !== 65 || strlen($au) !== 16) return null;
    $peer = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $ua), 64, "\n") . "-----END PUBLIC KEY-----\n"); $k = ec_new(); if (!$peer || !$k) return null;
    $me = ec_raw($k); $z = openssl_pkey_derive($peer, $k, 32); if (!$z) return null; $salt = random_bytes(16);
    $ikm = hash_hkdf('sha256', str_pad($z, 32, "\0", STR_PAD_LEFT), 32, "WebPush: info\0" . $ua . $me, $au);
    $c = openssl_encrypt($text . "\x02", 'aes-128-gcm', hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt), OPENSSL_RAW_DATA, hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt), $tag);
    return $salt . pack('N', 4096) . chr(65) . $me . $c . $tag;
}
function vapid_auth($endpoint) {
    $v = vapid(); $u = parse_url($endpoint); $h = b64u('{"typ":"JWT","alg":"ES256"}') . '.' . b64u(json_encode(['aud' => 'https://' . $u['host'], 'exp' => time() + 43200, 'sub' => 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')], JSON_UNESCAPED_SLASHES));
    openssl_sign($h, $der, $v['pem'], OPENSSL_ALGO_SHA256); $p = 3; $o = ''; if (ord($der[1]) > 128) $p++;
    foreach ([0, 1] as $_) { $n = ord($der[$p]); $o .= str_pad(ltrim(substr($der, $p + 1, $n), "\0"), 32, "\0", STR_PAD_LEFT); $p += $n + 2; }
    return 'vapid t=' . $h . '.' . b64u($o) . ', k=' . $v['pub'];
}
/* Solo servidores de notificaciones de los navegadores */
function push_host_ok($e) { $u = parse_url((string)$e); return ($u['scheme'] ?? '') === 'https' && !isset($u['port']) && preg_match('/(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com)$/', $u['host'] ?? ''); }
function push_flush() {
    global $PUSHQ; if (!$PUSHQ) return; $q = $PUSHQ; $PUSHQ = [];
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    try {
        ignore_user_abort(true); if (!vapid()) return; $mh = curl_multi_init(); $hs = [];
        foreach ($q as $x) foreach (rows('SELECT s.*, u.role, u.role_id FROM push_subs s JOIN users u ON u.id=s.user_id WHERE s.business_id=? AND u.active=1 AND u.business_id=s.business_id AND u.id<>?', [$x['biz'], $x['by']]) as $s) {
            if (!user_can($s, ALERT_KINDS[$x['kind']][0]) || !push_host_ok($s['endpoint']) || !($body = push_encrypt(json_encode($x['msg'], JSON_UNESCAPED_UNICODE), $s['p256dh'], $s['auth']))) continue;
            $c = curl_init($s['endpoint']); curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_HTTPHEADER => ['Content-Type: application/octet-stream', 'Content-Encoding: aes128gcm', 'TTL: 600', 'Urgency: high', 'Authorization: ' . vapid_auth($s['endpoint'])]]);
            curl_multi_add_handle($mh, $c); $hs[] = [$c, $s['id']];
        }
        do { $st = curl_multi_exec($mh, $on); if ($on) curl_multi_select($mh, 1); } while ($on && $st === CURLM_OK);
        foreach ($hs as $h) { $code = curl_getinfo($h[0], CURLINFO_HTTP_CODE); if ($code === 404 || $code === 410) q('DELETE FROM push_subs WHERE id=?', [$h[1]]); elseif ($code >= 400 || !$code) error_log('Push ' . $code . ' ' . substr((string)curl_multi_getcontent($h[0]), 0, 200) . curl_error($h[0])); curl_multi_remove_handle($mh, $h[0]); }
    } catch (Throwable $e) { error_log($e); }
}
