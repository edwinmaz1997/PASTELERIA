<?php
defined('APP') || exit;
$err = '';
if ($post) {
    $em = mb_strtolower(cut(p('email'), 150)); $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $since = date('Y-m-d H:i:s', time() - 900);
    $n = max((int)val('SELECT COUNT(*) FROM login_attempts WHERE ip=? AND created_at>?', [$ip, $since]) / 4, (int)val('SELECT COUNT(*) FROM login_attempts WHERE email=? AND created_at>?', [$em, $since]));
    if ($n >= 8) $err = 'Demasiados intentos. Espera 15 minutos.';
    else {
        $u = row('SELECT * FROM users WHERE email=? AND active=1', [$em]);
        /* Sin usuario se compara igual, para no revelar por el tiempo de respuesta cuáles existen */
        $good = password_verify((string)p('password'), $u ? $u['password'] : '$2y$10$abcdefghijklmnopqrstuuW1bN5yQkq1m0sQkz7Yf5v0eJ5pB9E6i'); if ($u && $good) {
            session_regenerate_id(true); if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) { $u['password'] = password_hash((string)p('password'), PASSWORD_DEFAULT); upd('users', ['password' => $u['password']], $u['id']); }
            $_SESSION = ['uid' => $u['id'], 'pv' => pass_mark($u)]; if ($https && pset('https_host') !== ($_SERVER['HTTP_HOST'] ?? '')) pset_save('https_host', $_SERVER['HTTP_HOST'] ?? '');
            q('DELETE FROM login_attempts WHERE email=? OR created_at<?', [$em, date('Y-m-d H:i:s', time() - 86400)]);
            upd('users', ['last_login' => date('Y-m-d H:i:s')], $u['id']); go('index.php');
        }
        ins('login_attempts', ['ip' => $ip, 'email' => $em, 'created_at' => date('Y-m-d H:i:s')]);
        $err = 'Usuario o contraseña incorrectos.';
    }
}
$name = pset('name', 'Mesa Lista');
head('Entrar | ' . $name, pset('color', '#b3123f'), pset('color2', '#1f3d4d'));
echo '<body class="gate"><div><span class="mark">' . (pset('logo') ? '<img src="' . h(img(pset('logo'))) . '" alt="">' : h(mb_substr($name, 0, 1))) . '</span><h1>' . h($name) . '</h1><p class="mute">Entra con tu cuenta</p><form method="post">' . csrf_field();
if ($err) echo '<div class="notice bad" role="alert" style="margin:0">' . h($err) . '</div>';
echo field('Usuario o correo', 'email', p('email'), 'autocapitalize="none" autocorrect="off" spellcheck="false" autocomplete="username" required autofocus') . field('Contraseña', 'password', '', 'type="password" autocomplete="current-password" required') . '<button class="btn pri big">Entrar</button></form></div><script src="' . asset('app.js') . '"></script></body></html>';
