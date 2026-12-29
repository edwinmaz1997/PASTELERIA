<?php
defined('APP') || exit;
page_top('Mesas', 'mesas', '<a class="btn" href="' . url('orden', ['tipo' => 'llevar']) . '">' . icon('bag') . '<span>Para llevar</span></a>' . (user()['role'] !== 'mesero' ? '<a class="btn pri" href="' . url('orden') . '">' . icon('cart') . '<span>Venta rápida</span></a>' : ''));
echo '<div id="calls" class="calls" aria-live="polite"></div><div class="chips" id="areas"></div><div id="floor"></div>';
page_end(['mesas.js']);
