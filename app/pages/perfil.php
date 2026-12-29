<?php
defined('APP') || exit;
$u = user();
if ($post) {
    $n = cut(p('name'), 100); if ($n === '') fail('Escribe tu nombre.'); $d = ['name' => $n];
    if (p('new') !== '') { if (!password_verify((string)p('old'), $u['password'])) fail('La contraseña actual no es correcta.'); if (strlen(p('new')) < 8) fail('La nueva contraseña debe tener al menos 8 caracteres.'); $d['password'] = password_hash(p('new'), PASSWORD_DEFAULT); }
    upd('users', $d, $u['id']); if (isset($d['password'])) { session_regenerate_id(true); $_SESSION['pv'] = pass_mark($d); } flash('Cuenta guardada.'); go(url('perfil'));
}
page_top('Mi cuenta', '');
if ($B) echo '<a class="panel lrow" style="max-width:620px;margin-bottom:14px" href="' . url('manual') . '"><span class="thumb">' . icon('ask') . '</span><div class="m"><strong>Manual de uso</strong><small>Cómo hacer todo lo que tu usuario tiene permitido</small></div>' . icon('next') . '</a>';
if ($B && is_owner()) echo '<a class="panel lrow" style="max-width:620px;margin-bottom:14px" href="' . url('ordenar') . '"><span class="thumb">' . icon('swap') . '</span><div class="m"><strong>Ordenar menú</strong><small>Elige el orden y qué opciones ves abajo en el celular</small></div>' . icon('next') . '</a>';
echo '<form method="post" class="panel form" style="max-width:620px">' . csrf_field() . field('Nombre', 'name', $u['name'], 'required') . field('Usuario para entrar', 'x', $u['email'], 'disabled') . '<h3>Cambiar contraseña</h3>' . field('Contraseña actual', 'old', '', 'type="password" autocomplete="current-password"') . field('Nueva contraseña', 'new', '', 'type="password" minlength="8" autocomplete="new-password"', 'Mínimo 8 caracteres') . '<div class="wide"><button class="btn pri">Guardar</button></div></form>';
echo '<form method="post" action="index.php" style="margin-top:14px">' . csrf_field() . '<input type="hidden" name="act" value="salir"><button class="btn bad">' . icon('logout') . 'Cerrar sesión</button></form>';
page_end();
