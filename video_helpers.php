<?php
/**
 * Normaliza rutas de vídeo locales y enlaces externos para que funcionen
 * tanto en el navegador como en enlaces clicables dentro de archivos PDF y WhatsApp.
 */
function resolverDatosVideo($rawUrl, $nombreEj = '') {
    $rawUrl = trim((string)$rawUrl);
    if ($rawUrl === '') {
        return [
            'raw' => '',
            'is_local' => false,
            'href_web' => '',
            'href_pdf' => ''
        ];
    }

    // 1. URL externa completa (http:// o https://)
    if (preg_match('#^https?://#i', $rawUrl)) {
        return [
            'raw' => $rawUrl,
            'is_local' => false,
            'href_web' => $rawUrl,
            'href_pdf' => $rawUrl
        ];
    }

    // 2. URL externa sin protocolo (ej: www.youtube.com/..., youtu.be/..., drive.google.com/...)
    if (preg_match('#^(www\.|youtube\.com|youtu\.be|drive\.google\.com|vimeo\.com|instagram\.com|tiktok\.com|dropbox\.com)#i', $rawUrl)) {
        $fullExternal = 'https://' . ltrim($rawUrl, '/');
        return [
            'raw' => $rawUrl,
            'is_local' => false,
            'href_web' => $fullExternal,
            'href_pdf' => $fullExternal
        ];
    }

    // 3. Archivo de vídeo local subido al servidor (uploads/videos/...)
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/paginaweb/ver_rutina.php'));
    $basePath = rtrim(preg_replace('#/php$#', '', $scriptDir), '/');
    if ($basePath === '.' || $basePath === '') {
        $basePath = '';
    }

    $relPath = ltrim(str_replace('\\', '/', $rawUrl), '/');
    $playerUrl = $scheme . '://' . $host . $basePath . '/ver_video.php?v=' . urlencode(basename($relPath));
    if ($nombreEj !== '') {
        $playerUrl .= '&ej=' . urlencode($nombreEj);
    }

    return [
        'raw' => $relPath,
        'is_local' => true,
        'href_web' => $relPath,
        'href_pdf' => $playerUrl
    ];
}

/**
 * Carga una rutina completa agrupada por días y con sus ejercicios y series.
 */
function cargarRutinaCompleta($conexion, $id) {
    $stmt = $conexion->prepare("SELECT * FROM rutinas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $rutina = $res->fetch_assoc();
    $stmt->close();

    if (!$rutina) {
        return null;
    }

    // Helper local para cargar series de un ejercicio
    $cargarSeries = function($ejId) use ($conexion) {
        $stmtS = $conexion->prepare("SELECT * FROM rutina_series WHERE ejercicio_id = ? ORDER BY num_serie ASC");
        $stmtS->bind_param("i", $ejId);
        $stmtS->execute();
        $resS = $stmtS->get_result();
        $seriesList = [];
        while ($s = $resS->fetch_assoc()) {
            $seriesList[] = $s;
        }
        $stmtS->close();
        return $seriesList;
    };

    // Cargar días de la rutina
    $dias = [];
    $stmtDias = $conexion->prepare("SELECT * FROM rutina_dias WHERE rutina_id = ? ORDER BY orden ASC, id ASC");
    $stmtDias->bind_param("i", $id);
    $stmtDias->execute();
    $resDias = $stmtDias->get_result();

    while ($d = $resDias->fetch_assoc()) {
        $diaId = $d['id'];
        $stmtEj = $conexion->prepare("SELECT * FROM rutina_ejercicios WHERE rutina_id = ? AND dia_id = ? ORDER BY id ASC");
        $stmtEj->bind_param("ii", $id, $diaId);
        $stmtEj->execute();
        $resEj = $stmtEj->get_result();
        $ejerciciosDia = [];
        while ($ej = $resEj->fetch_assoc()) {
            $ej['series_desglose'] = $cargarSeries($ej['id']);
            $ejerciciosDia[] = $ej;
        }
        $stmtEj->close();
        $d['ejercicios'] = $ejerciciosDia;
        $dias[] = $d;
    }
    $stmtDias->close();

    // Ejercicios huérfanos o de rutinas antiguas (sin dia_id)
    $stmtOrph = $conexion->prepare("SELECT * FROM rutina_ejercicios WHERE rutina_id = ? AND (dia_id IS NULL OR dia_id = 0) ORDER BY id ASC");
    $stmtOrph->bind_param("i", $id);
    $stmtOrph->execute();
    $resOrph = $stmtOrph->get_result();
    $ejerciciosSinDia = [];
    while ($ej = $resOrph->fetch_assoc()) {
        $ej['series_desglose'] = $cargarSeries($ej['id']);
        $ejerciciosSinDia[] = $ej;
    }
    $stmtOrph->close();

    if (count($ejerciciosSinDia) > 0) {
        if (count($dias) === 0) {
            $dias[] = [
                'id' => 0,
                'nombre_dia' => !empty($rutina['titulo']) ? $rutina['titulo'] : 'Día 1 - Rutina Principal',
                'orden' => 1,
                'ejercicios' => $ejerciciosSinDia
            ];
        } else {
            $dias[0]['ejercicios'] = array_merge($dias[0]['ejercicios'], $ejerciciosSinDia);
        }
    }

    return [
        'rutina' => $rutina,
        'dias' => $dias
    ];
}
?>
