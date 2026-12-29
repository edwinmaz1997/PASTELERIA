<?php
defined('APP') || exit;
function mes($k) { $M = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']; return $M[(int)substr($k, 5, 2) - 1] . ' ' . substr($k, 0, 4); }
/* Barras verticales de una serie; la etiqueta aparece al pasar o tocar. */
function vbars($data, $label, $fmt = 'money') {
    $max = $data ? max($data) : 0; if ($max <= 0) return '<p class="mute">Todavía no hay datos en este período.</p>';
    $k = array_keys($data); $o = '<div class="vb-top">Máximo: ' . $fmt($max) . '</div><div class="vb">';
    foreach ($data as $a => $v) $o .= '<div tabindex="0" data-tip="' . h($label($a) . ': ' . $fmt($v)) . '"><i style="height:' . round(max(0, $v) / $max * 100, 1) . '%"></i></div>';
    $o .= '</div><div class="vb-x"><span>' . h($label($k[0])) . '</span>'; if (count($k) > 1) $o .= '<span>' . h($label(end($k))) . '</span>';
    return $o . '</div>';
}
function hbars($rows, $fmt = 'money') {
    if (!$rows) return '<p class="mute">Todavía no hay datos en este período.</p>'; $max = max(array_map('floatval', $rows)) ?: 1; $o = '<div class="hb">';
    foreach ($rows as $n => $v) $o .= '<div><span title="' . h($n) . '">' . h($n) . '</span><i style="width:' . round(max(0, $v) / $max * 100, 1) . '%"></i><b>' . $fmt($v) . '</b></div>';
    return $o . '</div>';
}
