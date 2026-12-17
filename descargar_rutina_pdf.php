<?php
include("php/conexion.php");
include("php/video_helpers.php");

$id = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
if ($id <= 0) {
    header("Location: musculatura.php");
    exit();
}

$datos = cargarRutinaCompleta($conexion, $id);
if (!$datos) {
    header("Location: musculatura.php");
    exit();
}

$rutina = $datos['rutina'];
$dias = $datos['dias'];

if (ob_get_level()) {
    ob_end_clean();
}

class RutinaPDF {
    private $pages = [];
    private $pageLinks = [];
    private $currentPage = 0;
    private $currentStream = '';
    private $pageWidth = 595.28;  // A4
    private $pageHeight = 841.89; // A4
    private $leftMargin = 45;
    private $rightMargin = 45;
    private $topMargin = 45;
    private $bottomMargin = 50;
    private $y = 795;

    public function __construct() {
        $this->addPage();
    }

    public function addPage() {
        if ($this->currentPage > 0) {
            $this->pages[$this->currentPage] = $this->currentStream;
        }
        $this->currentPage++;
        $this->currentStream = '';
        $this->pageLinks[$this->currentPage] = [];
        $this->y = $this->pageHeight - $this->topMargin;
        $this->drawFooter();
    }

    private function drawFooter() {
        $this->currentStream .= "q\n";
        $this->currentStream .= "0.5 0.5 0.5 rg\n";
        $this->currentStream .= "BT /F1 8.5 Tf 45 30 Td (Mi Gym - Plan de Entrenamiento Personalizado) Tj ET\n";
        $this->currentStream .= "0.8 0.8 0.8 RG 0.5 w 45 42 m 550 42 l S\n";
        $this->currentStream .= "Q\n";
    }

    private function escapeText($text) {
        $text = str_replace(
            ['á','é','í','ó','ú','Á','É','Í','Ó','Ú','ñ','Ñ','ü','Ü','¿','¡','•'],
            ['a','e','i','o','u','A','E','I','O','U','n','N','u','U','?','!','-'],
            (string)$text
        );
        if (function_exists('iconv')) {
            $conv = @iconv("UTF-8", "ISO-8859-1//TRANSLIT//IGNORE", $text);
            if ($conv !== false) {
                $text = $conv;
            }
        }
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        return $text;
    }

    private function escapeUri($uri) {
        $uri = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], trim((string)$uri));
        return $uri;
    }

    public function checkPageBreak($requiredSpace = 30) {
        if (($this->y - $requiredSpace) < $this->bottomMargin) {
            $this->addPage();
        }
    }

    public function addHeader($titulo, $cliente, $telefono, $email, $fecha) {
        // Banda superior azul
        $this->currentStream .= "0.12 0.23 0.54 rg 45 735 505 62 re f\n";
        $this->currentStream .= "1 1 1 rg\n";
        $this->currentStream .= sprintf("BT /F2 16 Tf 58 773 Td (%s) Tj ET\n", $this->escapeText($titulo));
        $this->currentStream .= sprintf("BT /F1 10 Tf 58 753 Td (Cliente: %s  |  Fecha: %s) Tj ET\n", $this->escapeText($cliente), $this->escapeText($fecha));

        $contacto = [];
        if ($telefono !== '') $contacto[] = "Tel: " . $telefono;
        if ($email !== '') $contacto[] = "Email: " . $email;
        if (!empty($contacto)) {
            $this->currentStream .= sprintf("BT /F1 9 Tf 58 740 Td (%s) Tj ET\n", $this->escapeText(implode("  |  ", $contacto)));
        }

        $this->y = 715;
    }

    public function addDayBanner($nombreDia, $numEjercicios) {
        $this->checkPageBreak(55);
        $this->y -= 6;
        $this->currentStream .= sprintf("0.93 0.96 1 rg 45 %.2f 505 24 re f\n", $this->y - 6);
        $this->currentStream .= sprintf("0.15 0.39 0.92 rg 45 %.2f 4 24 re f\n", $this->y - 6);
        $this->currentStream .= sprintf("0.12 0.23 0.54 rg BT /F2 12 Tf 56 %.2f Td (%s (%d ejercicios)) Tj ET\n",
            $this->y + 2,
            $this->escapeText($nombreDia),
            $numEjercicios
        );
        $this->y -= 24;
    }

    public function addExerciseHeader($num, $nombre, $descanso) {
        $this->checkPageBreak(65);
        $this->y -= 4;
        $texto = $num . ". " . $nombre;
        if (!empty($descanso)) {
            $texto .= "   [Descanso: " . $descanso . "]";
        }
        $this->currentStream .= sprintf("0.06 0.09 0.16 rg BT /F2 11 Tf 45 %.2f Td (%s) Tj ET\n",
            $this->y,
            $this->escapeText($texto)
        );
        $this->y -= 15;
    }

    public function addSeriesHeader() {
        $this->checkPageBreak(22);
        $this->currentStream .= sprintf("0.95 0.96 0.98 rg 45 %.2f 505 15 re f\n", $this->y - 3);
        $this->currentStream .= "0.20 0.25 0.33 rg\n";
        $this->currentStream .= sprintf("BT /F2 9 Tf 52 %.2f Td (Serie) Tj ET\n", $this->y + 1);
        $this->currentStream .= sprintf("BT /F2 9 Tf 125 %.2f Td (Peso) Tj ET\n", $this->y + 1);
        $this->currentStream .= sprintf("BT /F2 9 Tf 215 %.2f Td (Repeticiones) Tj ET\n", $this->y + 1);
        $this->currentStream .= sprintf("BT /F2 9 Tf 315 %.2f Td (Pautas / Notas) Tj ET\n", $this->y + 1);
        $this->y -= 16;
    }

    public function addSeriesRow($serie, $peso, $reps, $notas) {
        $this->checkPageBreak(18);
        $this->currentStream .= "0.20 0.25 0.33 rg\n";
        $this->currentStream .= sprintf("BT /F2 9 Tf 52 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText($serie));
        $this->currentStream .= sprintf("BT /F1 9 Tf 125 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText($peso));
        $this->currentStream .= sprintf("BT /F1 9 Tf 215 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText($reps));
        $this->currentStream .= sprintf("BT /F1 9 Tf 315 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText(mb_substr($notas, 0, 42)));
        $this->currentStream .= sprintf("0.88 0.90 0.93 RG 0.5 w 45 %.2f m 550 %.2f l S\n", $this->y - 4, $this->y - 4);
        $this->y -= 15;
    }

    public function addVideoLink($url) {
        if (empty($url)) return;
        $this->checkPageBreak(26);

        $label = "Ver Video Demostrativo (Haz clic aqui): ";
        $shortUrl = strlen($url) > 62 ? substr($url, 0, 59) . "..." : $url;

        // Botón/enlace visual azul con subrayado
        $x = 45;
        $yText = $this->y - 1;
        $this->currentStream .= sprintf("0.88 0.11 0.28 rg BT /F2 9 Tf %.2f %.2f Td (VIDEO:) Tj ET\n", $x, $yText);
        $this->currentStream .= sprintf("0.15 0.39 0.92 rg BT /F2 9 Tf %.2f %.2f Td (%s) Tj ET\n", $x + 38, $yText, $this->escapeText($label . $shortUrl));
        // Subrayado bajo el enlace
        $this->currentStream .= sprintf("0.15 0.39 0.92 RG 0.6 w %.2f %.2f m 545 %.2f l S\n", $x + 38, $yText - 2, $yText - 2);

        // Anotación PDF real /Link clicable sobre toda la línea del enlace
        $this->pageLinks[$this->currentPage][] = [
            'rect' => [$x, $yText - 4, 548, $yText + 11],
            'uri' => $url
        ];

        $this->y -= 18;
    }

    public function addSpace($px = 8) {
        $this->y -= $px;
    }

    public function addNotes($notas) {
        $this->checkPageBreak(45);
        $this->y -= 8;
        $this->currentStream .= sprintf("0.12 0.23 0.54 rg BT /F2 11 Tf 45 %.2f Td (Indicaciones y Notas Generales:) Tj ET\n", $this->y);
        $this->y -= 16;

        $lines = explode("\n", str_replace("\r", "", $notas));
        foreach ($lines as $rawLine) {
            $words = explode(' ', trim($rawLine));
            $line = '';
            foreach ($words as $w) {
                if (strlen($line . ' ' . $w) > 92) {
                    $this->checkPageBreak(16);
                    $this->currentStream .= sprintf("0.20 0.25 0.33 rg BT /F1 9.5 Tf 45 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText($line));
                    $this->y -= 13;
                    $line = $w;
                } else {
                    $line = ($line === '') ? $w : ($line . ' ' . $w);
                }
            }
            if ($line !== '') {
                $this->checkPageBreak(16);
                $this->currentStream .= sprintf("0.20 0.25 0.33 rg BT /F1 9.5 Tf 45 %.2f Td (%s) Tj ET\n", $this->y, $this->escapeText($line));
                $this->y -= 13;
            }
        }
    }

    public function output($filename = 'Rutina_MiGym.pdf') {
        $this->pages[$this->currentPage] = $this->currentStream;
        $numPages = count($this->pages);

        // Asignar IDs de objetos PDF secuenciales para Catalog, Pages, Page, Content y Annots
        $nextId = 3;
        $pageObjIds = [];
        $contentObjIds = [];
        $annotObjIds = [];

        for ($p = 1; $p <= $numPages; $p++) {
            $pageObjIds[$p] = $nextId++;
            $contentObjIds[$p] = $nextId++;
            $annotObjIds[$p] = [];
            foreach ($this->pageLinks[$p] as $idx => $lnk) {
                $annotObjIds[$p][$idx] = $nextId++;
            }
        }
        $totalObjects = $nextId - 1;

        $out = "%PDF-1.4\n";
        $out .= "%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        // 1. Catalog
        $offsets[1] = strlen($out);
        $out .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

        // 2. Pages
        $kids = [];
        for ($p = 1; $p <= $numPages; $p++) {
            $kids[] = $pageObjIds[$p] . " 0 R";
        }
        $offsets[2] = strlen($out);
        $out .= "2 0 obj\n<< /Type /Pages /Count $numPages /Kids [ " . implode(' ', $kids) . " ] >>\nendobj\n";

        // Páginas, contenidos y anotaciones clicables
        for ($p = 1; $p <= $numPages; $p++) {
            $pObj = $pageObjIds[$p];
            $cObj = $contentObjIds[$p];

            $annotsStr = '';
            if (!empty($annotObjIds[$p])) {
                $refs = [];
                foreach ($annotObjIds[$p] as $aId) {
                    $refs[] = $aId . " 0 R";
                }
                $annotsStr = " /Annots [ " . implode(' ', $refs) . " ]";
            }

            $offsets[$pObj] = strlen($out);
            $out .= "$pObj 0 obj\n";
            $out .= "<< /Type /Page /Parent 2 0 R /MediaBox [ 0 0 $this->pageWidth $this->pageHeight ]";
            $out .= " /Contents $cObj 0 R" . $annotsStr;
            $out .= " /Resources << /Font << ";
            $out .= "/F1 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> ";
            $out .= "/F2 << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> ";
            $out .= ">> >> >>\nendobj\n";

            $stream = $this->pages[$p];
            $streamLen = strlen($stream);
            $offsets[$cObj] = strlen($out);
            $out .= "$cObj 0 obj\n<< /Length $streamLen >>\nstream\n" . $stream . "\nendstream\nendobj\n";

            foreach ($this->pageLinks[$p] as $idx => $lnk) {
                $aId = $annotObjIds[$p][$idx];
                $r = $lnk['rect'];
                $escUri = $this->escapeUri($lnk['uri']);
                $offsets[$aId] = strlen($out);
                $out .= "$aId 0 obj\n";
                $out .= sprintf("<< /Type /Annot /Subtype /Link /Rect [ %.2f %.2f %.2f %.2f ] /Border [ 0 0 0 ] /A << /S /URI /URI (%s) >> >>\n",
                    $r[0], $r[1], $r[2], $r[3], $escUri
                );
                $out .= "endobj\n";
            }
        }

        // XRef
        $startxref = strlen($out);
        $out .= "xref\n0 " . ($totalObjects + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $totalObjects; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size " . ($totalObjects + 1) . " /Root 1 0 R >>\nstartxref\n$startxref\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($out));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        echo $out;
        exit;
    }
}

$pdf = new RutinaPDF();
$pdf->addHeader(
    $rutina['titulo'],
    $rutina['cliente_nombre'],
    $rutina['cliente_telefono'] ?? '',
    $rutina['cliente_email'] ?? '',
    date("d/m/Y", strtotime($rutina['fecha']))
);

foreach ($dias as $dia) {
    $ejercicios = $dia['ejercicios'] ?? [];
    $pdf->addDayBanner($dia['nombre_dia'], count($ejercicios));

    $num = 1;
    foreach ($ejercicios as $ej) {
        $pdf->addExerciseHeader($num, $ej['ejercicio'], $ej['descanso'] ?? '');
        $pdf->addSeriesHeader();

        if (!empty($ej['series_desglose'])) {
            foreach ($ej['series_desglose'] as $s) {
                $pesoTxt = (!empty($s['peso']) && $s['peso'] !== '0') ? $s['peso'] . ' kg' : 'Peso corporal';
                $pdf->addSeriesRow(
                    'Serie ' . $s['num_serie'],
                    $pesoTxt,
                    $s['repeticiones'] . ' reps',
                    !empty($s['notas']) ? $s['notas'] : '-'
                );
            }
        } else {
            $pdf->addSeriesRow(
                $ej['series'] . ' series',
                $ej['peso'] . ' kg',
                $ej['repeticiones'] . ' reps',
                '-'
            );
        }

        if (!empty($ej['video_url'])) {
            $vInfo = resolverDatosVideo($ej['video_url'], $ej['ejercicio']);
            $pdf->addVideoLink($vInfo['href_pdf']);
        }

        $pdf->addSpace(6);
        $num++;
    }
}

if (!empty($rutina['notas'])) {
    $pdf->addNotes($rutina['notas']);
}

$conexion->close();
$nombreArchivo = 'Rutina_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $rutina['cliente_nombre']) . '.pdf';
$pdf->output($nombreArchivo);
?>
