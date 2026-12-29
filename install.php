<?php
/* Instalador: conecta la base de datos y crea el primer administrador. Se bloquea solo al terminar. */
define('INSTALLING', 1);
require __DIR__ . '/app/boot.php'; require __DIR__ . '/app/schema.php'; require __DIR__ . '/app/layout.php';
$file = ROOT . '/config/config.local.php'; $err = ''; $manual = '';
$ready = false;
if ($CFG) {
    try { db(); } catch (Throwable $e) { error_log($e); http_response_code(503); exit('La base de datos no responde. Intenta en unos minutos.'); } // ya configurado: nunca mostrar el instalador por una caída
    try { $ready = (bool)val("SELECT 1 FROM users WHERE role='super' LIMIT 1"); } catch (Throwable $e) {}
}
if ($ready) go('index.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        csrf_check();
        if (!$CFG) {
            $c = ['host' => p('host', 'localhost'), 'name' => p('db'), 'user' => p('user'), 'pass' => (string)($_POST['pass'] ?? '')];
            try { db_connect($c); } catch (Throwable $e) { error_log($e); fail('No se pudo conectar a la base de datos. Revisa nombre, usuario y contraseña, y que el usuario tenga todos los privilegios.'); }
            $CFG = ['db' => $c];
        }
        $em = mb_strtolower(p('email')); $pw = (string)p('password');
        $em = login_name($em);
        if (strlen($pw) < 8) fail('La contraseña debe tener al menos 8 caracteres.');
        $code = "<?php\nreturn " . var_export($CFG, true) . ";\n";
        if (!is_file($file) && !@file_put_contents($file, $code)) { $manual = $code; fail('No se pudo escribir config/config.local.php. Créalo en cPanel con el contenido de abajo y vuelve a intentar.'); }
        @chmod($file, 0640); if (!is_readable($file)) @chmod($file, 0644);
        migrate(); upload_dirs();
        ins('users', ['business_id' => null, 'name' => cut(p('name') ?: 'Administrador', 100), 'email' => $em, 'password' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'super', 'created_at' => date('Y-m-d H:i:s')]);
        flash('Instalación lista. Entra con tu correo y contraseña.'); go('index.php');
    } catch (UserError $e) { $err = $e->getMessage(); }
}
head('Instalar', '#b3123f', '#1f3d4d');
echo '<body class="gate"><div style="width:min(520px,100%)"><h1>Instalar el sistema</h1><p class="mute">Crea antes la base de datos y su usuario en cPanel, en MySQL Databases.</p><form method="post">' . csrf_field();
if ($err) echo '<div class="notice bad" role="alert" style="margin:0">' . h($err) . '</div>';
if ($manual) echo '<textarea rows="9" readonly>' . h($manual) . '</textarea>';
if (!$CFG || !is_file($file)) echo '<h2>Base de datos</h2>' . field('Servidor', 'host', p('host', 'localhost'), 'required') . field('Nombre de la base', 'db', p('db'), 'required') . field('Usuario', 'user', p('user'), 'required') . field('Contraseña', 'pass', '', 'type="password" autocomplete="off"');
echo '<h2>Tu cuenta de administrador</h2>' . field('Nombre', 'name', p('name'), 'required') . field('Usuario o correo', 'email', p('email'), 'autocapitalize="none" required') . field('Contraseña', 'password', '', 'type="password" minlength="8" autocomplete="new-password" required', 'Mínimo 8 caracteres') . '<button class="btn pri big">Instalar</button></form></div><script src="' . asset('app.js') . '"></script></body></html>';
