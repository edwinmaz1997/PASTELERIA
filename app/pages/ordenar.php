<?php
defined('APP') || exit;
if ($post) {
    if (p('act') === 'original') { upd('users', ['nav' => ''], user()['id']); flash('Tu menú volvió al orden original.'); go(url('ordenar')); }
    $k = array_values(array_unique(array_intersect(explode(',', (string)p('nav')), array_keys(nav_items())))); if (!$k) fail('No se recibió el orden del menú.');
    upd('users', ['nav' => implode(',', $k)], user()['id']); flash('Orden guardado.'); go(url('ordenar'));
}
$N = nav_items(); $keys = array_keys($N); $keys = array_merge(nav_bottom($keys), array_values(array_diff($keys, nav_bottom($keys))));
page_top('Ordenar menú', '', '<a class="btn" href="' . url('perfil') . '">' . icon('back') . '<span>Mi cuenta</span></a>');
echo '<p class="mute" style="margin-bottom:14px;max-width:60ch">Arrastra desde las rayas o usa las flechas. Las primeras 4 son las que ves abajo en el celular. Solo cambia tu menú.</p><div class="panel ordw"><div class="ordl" id="ol">';
foreach ($keys as $k) echo '<div class="ordi" data-k="' . $k . '"><span class="grip" aria-hidden="true">' . icon('grip') . '</span>' . icon($N[$k][1]) . '<b>' . h($N[$k][0]) . '</b><button type="button" class="ib" data-mv="-1" aria-label="Subir ' . h($N[$k][0]) . '">' . icon('up') . '</button><button type="button" class="ib" data-mv="1" aria-label="Bajar ' . h($N[$k][0]) . '">' . icon('down') . '</button></div>';
echo '</div><div class="ordf"><form method="post" id="of">' . csrf_field() . '<input type="hidden" name="nav" value="' . implode(',', $keys) . '"><button class="btn pri">Guardar orden</button></form>' . (nav_saved() ? '<form method="post">' . csrf_field() . '<input type="hidden" name="act" value="original"><button class="btn">Volver al orden original</button></form>' : '') . '</div></div>';
page_end(['ordenar.js']);
