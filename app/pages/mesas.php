<?php
defined('APP') || exit;
page_top('Mesas', 'mesas', '<a class="btn pri keep" href="' . url('orden') . '">' . icon('bag') . '<span>Para llevar</span></a>');
echo '<div id="calls" class="calls" aria-live="polite"></div><div class="chips fit" data-title="Secciones" id="areas"></div><div id="floor"></div>';
page_end(['mesas.js']);
