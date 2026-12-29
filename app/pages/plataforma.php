<?php
defined('APP') || exit;
if ($post) {
    if (p('name') === '') fail('Escribe el nombre del sistema.');
    foreach (['name' => 40, 'currency' => 5, 'bank' => 1000, 'phone' => 40] as $k => $l) pset_save($k, cut(p($k), $l));
    pset_save('grace_days', (string)(int)num(p('grace_days'), 0, 60)); pset_save('color', hexcolor(p('color'), '#b3123f')); pset_save('color2', hexcolor(p('color2'), '#1f3d4d'));
    if ($f = upload('logo', 'public', 512)) { drop_file(pset('logo')); pset_save('logo', $f); }
    flash('Ajustes guardados.'); go(url('plataforma'));
}
page_top('Ajustes', 'plataforma');
echo '<form method="post" enctype="multipart/form-data" class="panel form" style="max-width:760px">' . csrf_field() . field('Nombre del sistema', 'name', pset('name', 'Mesa Lista'), 'required') . file_f('Logo', 'logo', 'image/jpeg,image/png,image/webp', '', img(pset('logo'))) . field('Color principal', 'color', pset('color', '#b3123f'), 'type="color"') . field('Color del menú', 'color2', pset('color2', '#1f3d4d'), 'type="color"') . field('Moneda', 'currency', pset('currency', 'Q'), 'required maxlength="5"') . field('WhatsApp de soporte', 'phone', pset('phone')) . field('Días de gracia', 'grace_days', pset('grace_days', 3), 'type="number" min="0" max="60"', 'Días que un negocio sigue funcionando después de vencer') . area_f('Cuentas para pagar la membresía', 'bank', pset('bank'), 'placeholder="Banco, tipo de cuenta, número y nombre"') . '<div class="wide"><button class="btn pri">Guardar</button></div></form>';
page_end();
