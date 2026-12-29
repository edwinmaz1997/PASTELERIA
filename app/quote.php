<?php
defined('APP') || exit; require_once __DIR__ . '/events.php'; require_once __DIR__ . '/fpdf/fpdf.php';
/* Cotización de un evento en PDF. La misma sirve como detalle cuando ya está confirmado. */
function pt($s) { mb_substitute_character('none'); return trim(mb_convert_encoding(str_replace(["\r", '−', "\u{2009}"], ['', '-', ' '], (string)$s), 'Windows-1252', 'UTF-8')); }
function quote_file($e, $S) { return ($e['status'] === 'pendiente' ? 'Cotizacion-' : 'Evento-') . $S['number'] . '.pdf'; }
/* Copia en JPG con fondo blanco: el PDF no admite WebP ni transparencias */
function pdf_jpg($path, $max, &$tmp) {
    if (!is_file($path) || !function_exists('imagecreatetruecolor')) return null; @ini_set('memory_limit', '384M'); $i = @getimagesize($path); $fn = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$i[2] ?? 0] ?? ''; if (!$fn || !function_exists($fn) || !($s = @$fn($path))) return null;
    $k = min(1, $max / max($i[0], $i[1])); $w = max(1, (int)($i[0] * $k)); $h = max(1, (int)($i[1] * $k)); $d = imagecreatetruecolor($w, $h); imagefill($d, 0, 0, imagecolorallocate($d, 255, 255, 255)); imagecopyresampled($d, $s, 0, 0, 0, 0, $w, $h, $i[0], $i[1]);
    $f = tempnam(sys_get_temp_dir(), 'cot'); $tmp[] = $f; return imagejpeg($d, $f, 82) ? [$f, $w, $h] : null;
}
class QuotePDF extends FPDF {
    public $foot = ''; public $rgb = [0, 0, 0];
    function Header() { $this->SetFillColor(...$this->rgb); $this->Rect(0, 0, $this->GetPageWidth(), 4, 'F'); }
    function Footer() { $this->SetY(-14); $this->SetFont('Helvetica', '', 8.5); $this->SetTextColor(100, 110, 125); $this->Cell(0, 5, $this->foot, 0, 0, 'L'); $this->SetX(16); $this->Cell(0, 5, pt('Página') . ' ' . $this->PageNo() . ' de {nb}', 0, 0, 'R'); }
    function room($h) { if ($this->GetY() + $h > $this->GetPageHeight() - 20) $this->AddPage(); }
    function title($t) { $this->room(20); $this->Ln(5); $this->SetFont('Helvetica', 'B', 12); $this->SetTextColor(27, 36, 51); $this->Cell(0, 7, pt($t), 0, 1); }
    /* Cuántos renglones ocupa un texto en un ancho dado */
    function rowsOf($w, $t) { $n = 0; foreach (explode("\n", $t) as $p) { $n++; $l = 0; $m = $w - 2 * $this->cMargin; foreach (explode(' ', $p) as $x) { $z = $this->GetStringWidth($x . ' '); if ($l + $z > $m && $l > 0) { $n++; $l = 0; } while ($z > $m) { $n++; $z -= $m; } $l += $z; } } return $n; }
}
function quote_pdf($e, $S) {
    global $B; $tmp = []; $q = $e['status'] === 'pendiente'; $c = $B['color']; $p = new QuotePDF('P', 'mm', 'Letter'); $p->rgb = [hexdec(substr($c, 1, 2)), hexdec(substr($c, 3, 2)), hexdec(substr($c, 5, 2))]; $ink = ink_color($c); $ik = [hexdec(substr($ink, 1, 2)), hexdec(substr($ink, 3, 2)), hexdec(substr($ink, 5, 2))];
    $p->foot = pt($B['name'] . '. Este documento no es una factura.'); $p->SetTitle(pt(($q ? 'Cotización ' : 'Evento ') . $S['number'])); $p->SetMargins(16, 14, 16); $p->SetAutoPageBreak(true, 20); $p->AliasNbPages(); $p->AddPage(); $W = $p->GetPageWidth() - 32; $dark = function () use ($p) { $p->SetTextColor(27, 36, 51); }; $gray = function () use ($p) { $p->SetTextColor(90, 100, 115); };
    try {
        $y = 14; $x = 16; if ($B['logo'] && ($l = pdf_jpg(ROOT . '/uploads/public/' . basename($B['logo']), 500, $tmp))) { $k = min(26 / $l[1], 26 / $l[2]); $p->Image($l[0], 16, $y, $l[1] * $k, $l[2] * $k, 'JPG'); $x = 16 + $l[1] * $k + 5; }
        $p->SetXY($x, $y + 1); $dark(); $p->SetFont('Helvetica', 'B', 15); $p->MultiCell(118 - $x, 6.5, pt($B['name']), 0, 'L'); $gray(); $p->SetFont('Helvetica', '', 9.5); foreach ([$B['address'], $B['phone'] ? 'Tel. ' . $B['phone'] : '', $B['nit'] ? 'NIT ' . $B['nit'] : ''] as $t) if ($t !== '') { $p->SetX($x); $p->MultiCell(118 - $x, 4.8, pt($t), 0, 'L'); } $y1 = $p->GetY();
        $p->SetXY(120, $y + 1); $p->SetTextColor(...$ik); $p->SetFont('Helvetica', 'B', 20); $p->Cell(0, 8, pt($q ? 'Cotización' : 'Detalle del evento'), 0, 1, 'R'); $gray(); $p->SetFont('Helvetica', '', 9.5); foreach (['No. ' . $S['number'], 'Fecha: ' . d($e['created_at']), $q && $e['valid_until'] ? 'Válida hasta: ' . d($e['valid_until']) : ''] as $t) if ($t !== '') { $p->SetX(120); $p->Cell(0, 5, pt($t), 0, 1, 'R'); }
        $p->SetY(max($y1, $p->GetY(), $y + 27) + 4); $p->SetDrawColor(215, 222, 231); $p->Line(16, $p->GetY(), 16 + $W, $p->GetY()); $p->Ln(4);
        $dark(); $p->SetFont('Helvetica', 'B', 14); $p->MultiCell(0, 7, pt($e['title']), 0, 'L'); $c = $S['customer_id'] ? row('SELECT name,nit,phone FROM customers WHERE id=?', [(int)$S['customer_id']]) : null;
        foreach (['Cliente' => $c['name'] ?? '', 'NIT' => $c['nit'] ?? '', 'Teléfono' => $e['phone'] ?: ($c['phone'] ?? ''), 'Fecha' => ucfirst(event_day($e['date'], true)) . ($e['time'] ? ', ' . substr($e['time'], 0, 5) : ''), 'Entrega' => EV_MODES_C[$e['mode']] ?? '', 'Lugar' => $e['address'], 'Personas' => $e['people'] ?: ''] as $k => $v) if ((string)$v !== '') { $p->SetFont('Helvetica', '', 10.5); $gray(); $p->Cell(24, 5.8, pt($k), 0, 0); $dark(); $p->MultiCell(0, 5.8, pt($v), 0, 'L'); }
        /* productos */
        $p->Ln(4); $cw = [18, $W - 18 - 32 - 34, 32, 34]; $head = function () use ($p, $cw, $dark) { $p->SetFillColor(238, 242, 247); $dark(); $p->SetFont('Helvetica', 'B', 10); foreach (['Cant.', 'Descripción', 'Precio', 'Total'] as $i => $t) $p->Cell($cw[$i], 8, pt($t), 0, $i === 3 ? 1 : 0, $i > 1 ? 'R' : 'L', true); }; $head(); $p->SetFont('Helvetica', '', 10.5);
        foreach ($S['items'] as $i) { $t = pt($i['name']); $hh = 5.6 * $p->rowsOf($cw[1], $t) + 2.6; if ($p->GetY() + $hh > $p->GetPageHeight() - 20) { $p->AddPage(); $head(); $p->SetFont('Helvetica', '', 10.5); } $y = $p->GetY() + 1.3; $p->SetXY(16, $y); $p->Cell($cw[0], 5.6, qty($i['qty'])); $p->MultiCell($cw[1], 5.6, $t, 0, 'L'); $y2 = max($p->GetY(), $y + 5.6); $p->SetXY(16 + $cw[0] + $cw[1], $y); $p->Cell($cw[2], 5.6, pt(money($i['price'])), 0, 0, 'R'); $p->Cell($cw[3], 5.6, pt(money($i['total'])), 0, 0, 'R'); $p->SetY($y2 + 1.3); $p->Line(16, $p->GetY(), 16 + $W, $p->GetY()); }
        $p->Ln(2); $T = []; if ($S['discount'] > 0 || $S['charges']) $T[] = ['Subtotal', $S['subtotal']]; if ($S['discount'] > 0) $T[] = ['Descuento', -$S['discount']]; foreach ($S['charges'] as $x) $T[] = [$x['name'], $x['amount']]; $T[] = ['Total', $S['total'], 1]; if (!$q) { $T[] = ['Pagado', $S['paid']]; $T[] = ['Pendiente', $S['left'], 2]; }
        $p->room(7 * count($T) + 4); foreach ($T as $t) { $b = $t[2] ?? 0; $p->SetFont('Helvetica', $b ? 'B' : '', $b === 1 ? 14 : 10.5); $p->Cell($W - 40, $b === 1 ? 9 : 6, pt($t[0]), 0, 0, 'R'); $p->Cell(40, $b === 1 ? 9 : 6, pt(money($t[1])), 0, 1, 'R'); }
        $plan = event_plan($e, cents($S['total']), cents($S['paid'])); $dues = array_filter($plan, function ($x) use ($q) { return $q ? $x['amount'] > 0 : $x['due'] > 0; });
        if (count($dues) > 1 || ($dues && !reset($dues)['rest'])) { $p->title('Pagos'); $p->SetFont('Helvetica', '', 10.5); foreach ($dues as $x) { $p->Cell($W - 40, 6, pt(ucfirst(event_day($x['date'])) . ($x['rest'] ? ', el día del evento' : '')), 0, 0); $p->Cell(40, 6, pt(money(($q ? $x['amount'] : $x['due']) / 100)), 0, 1, 'R'); } }
        if (trim($e['terms']) !== '') { $p->title('Condiciones'); $p->SetFont('Helvetica', '', 10.5); $p->MultiCell(0, 5.5, pt($e['terms']), 0, 'L'); }
        if (trim((string)$B['bank_info']) !== '' && $S['left'] > 0) { $p->title('Datos para el pago'); $p->SetFont('Helvetica', '', 10.5); $p->MultiCell(0, 5.5, pt($B['bank_info']), 0, 'L'); }
        /* imágenes: dos por fila */
        $G = []; foreach (event_images($e['id']) as $x) if ($l = pdf_jpg(ROOT . '/uploads/private/' . $x['file'], 1000, $tmp)) $G[] = $l;
        if ($G) { $bw = ($W - 6) / 2; $bh = 74; foreach (array_chunk($G, 2) as $n => $r) { // todas en un cuadro del mismo tamaño, completas y centradas
            $p->room($bh + ($n ? 6 : 19)); if (!$n) { $p->title('Imágenes'); $p->Ln(1); } $y = $p->GetY(); $p->SetFillColor(241, 244, 248);
            foreach ($r as $i => $l) { $x = 16 + $i * ($bw + 6); $k = min($bw / $l[1], $bh / $l[2]); $p->Rect($x, $y, $bw, $bh, 'F'); $p->Image($l[0], $x + ($bw - $l[1] * $k) / 2, $y + ($bh - $l[2] * $k) / 2, $l[1] * $k, $l[2] * $k, 'JPG'); } $p->SetY($y + $bh + 6); } }
        return $p->Output('S');
    } finally { foreach ($tmp as $f) @unlink($f); }
}
