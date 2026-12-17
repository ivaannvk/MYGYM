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

// Helper para construir texto WhatsApp de un listado de días
function construirTextoWhatsAppRutina($rutina, $diasLista) {
    $texto = "🏋️ *PLAN DE ENTRENAMIENTO - MI GYM*\n";
    $texto .= "━━━━━━━━━━━━━━━━━━━━\n";
    $texto .= "👤 *Cliente:* " . $rutina['cliente_nombre'] . "\n";
    $texto .= "📋 *Rutina:* " . $rutina['titulo'] . "\n";
    $texto .= "📅 *Fecha:* " . date("d/m/Y", strtotime($rutina['fecha'])) . "\n\n";

    foreach ($diasLista as $d) {
        $texto .= "━━━━━━━━━━━━━━━━━━━━\n";
        $texto .= "📌 *" . mb_strtoupper($d['nombre_dia'], 'UTF-8') . "*\n\n";

        $num = 1;
        foreach ($d['ejercicios'] ?? [] as $ej) {
            $desc = !empty($ej['descanso']) ? " (Descanso: " . $ej['descanso'] . ")" : "";
            $texto .= "*" . $num . ". " . $ej['ejercicio'] . "*" . $desc . "\n";

            if (!empty($ej['series_desglose']) && count($ej['series_desglose']) > 0) {
                foreach ($ej['series_desglose'] as $s) {
                    $pesoTxt = (!empty($s['peso']) && $s['peso'] !== '0') ? $s['peso'] . "kg" : "Peso corporal";
                    $notaTxt = !empty($s['notas']) ? " [" . $s['notas'] . "]" : "";
                    $texto .= "   • *Serie " . $s['num_serie'] . ":* " . $pesoTxt . " x " . $s['repeticiones'] . " reps" . $notaTxt . "\n";
                }
            } else {
                $texto .= "   • " . $ej['series'] . " series x " . $ej['repeticiones'] . " reps (" . $ej['peso'] . "kg)\n";
            }

            if (!empty($ej['video_url'])) {
                $vInfo = resolverDatosVideo($ej['video_url'], $ej['ejercicio']);
                $texto .= "   🎥 *Video:* " . $vInfo['href_pdf'] . "\n";
            }
            $texto .= "\n";
            $num++;
        }
    }

    if (!empty($rutina['notas'])) {
        $texto .= "━━━━━━━━━━━━━━━━━━━━\n";
        $texto .= "📝 *Indicaciones/Notas:*\n" . $rutina['notas'] . "\n";
    }
    $texto .= "━━━━━━━━━━━━━━━━━━━━\n";
    $texto .= "¡A darlo todo en cada serie! 💪🔥";
    return $texto;
}

$textoWA = construirTextoWhatsAppRutina($rutina, $dias);

// Formatear teléfono para enlace WhatsApp
$telefonoLimpio = preg_replace('/[^0-9]/', '', $rutina['cliente_telefono']);
if (strlen($telefonoLimpio) === 9 && in_array(substr($telefonoLimpio, 0, 1), ['6', '7'])) {
    $telefonoLimpio = '34' . $telefonoLimpio;
}

$linkWhatsApp = "https://api.whatsapp.com/send?phone=" . urlencode($telefonoLimpio) . "&text=" . urlencode($textoWA);

// Enlace Mailto
$asuntoEmail = "Tu Plan de Entrenamiento - " . $rutina['titulo'];
$linkEmail = "mailto:" . urlencode($rutina['cliente_email']) . "?subject=" . urlencode($asuntoEmail) . "&body=" . urlencode($textoWA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rutina de <?php echo htmlspecialchars($rutina['cliente_nombre']); ?> - Mi Gym</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .ficha-plan {
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            margin: 30px auto;
            max-width: 900px;
        }
        .ficha-header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 15px;
        }
        .ficha-titulo {
            font-size: 28px;
            color: #1e3a8a;
            margin-bottom: 5px;
        }
        .ficha-cliente {
            font-size: 18px;
            color: #475569;
        }
        .acciones-envio {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }
        .btn-wa {
            background: #25D366;
            color: white;
            padding: 11px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: .2s;
            font-size: 14px;
        }
        .btn-wa:hover { background: #1ebe5d; }
        .btn-email {
            background: #0284c7;
            color: white;
            padding: 11px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: .2s;
            font-size: 14px;
        }
        .btn-email:hover { background: #0369a1; }
        .btn-pdf-dl {
            background: #dc2626;
            color: white;
            padding: 11px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: .2s;
            font-size: 14px;
        }
        .btn-pdf-dl:hover { background: #b91c1c; }
        .btn-print {
            background: #475569;
            color: white;
            padding: 11px 18px;
            border-radius: 8px;
            border: none;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: .2s;
            font-size: 14px;
        }
        .btn-print:hover { background: #334155; }

        /* LISTA DE RUTINAS POR DÍAS (CLIC PARA VER) */
        .dia-rutina-card {
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            margin-bottom: 16px;
            overflow: hidden;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            transition: .2s;
        }
        .dia-rutina-card.abierto {
            border-color: #2563eb;
            box-shadow: 0 8px 22px rgba(37, 99, 235, 0.12);
        }
        .dia-rutina-header {
            width: 100%;
            background: #f8fafc;
            border: none;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            cursor: pointer;
            text-align: left;
            transition: .2s;
            color: #0f172a;
        }
        .dia-rutina-header:hover {
            background: #eff6ff;
        }
        .dia-rutina-card.abierto .dia-rutina-header {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            color: white;
        }
        .dia-rutina-title {
            font-size: 18px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .dia-rutina-meta {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }
        .badge-ej-count {
            background: #dbeafe;
            color: #1e40af;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 700;
        }
        .dia-rutina-card.abierto .badge-ej-count {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .badge-clic-ver {
            background: #2563eb;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 13px;
        }
        .dia-rutina-card.abierto .badge-clic-ver {
            background: white;
            color: #1e3a8a;
        }
        .dia-rutina-body {
            display: none;
            padding: 20px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
        }
        .dia-rutina-card.abierto .dia-rutina-body {
            display: block;
        }

        .ejercicio-card-view {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #2563eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 18px;
        }
        .ejercicio-card-view h4 {
            color: #1e3a8a;
            font-size: 20px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .btn-video-badge {
            background: #e11d48;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: .2s;
        }
        .btn-video-badge:hover {
            background: #be123c;
            transform: scale(1.04);
        }
        .link-video-directo {
            font-size: 12px;
            color: #2563eb;
            font-weight: 600;
            text-decoration: underline;
            display: inline-block;
            word-break: break-all;
        }
        .video-ejercicio-box {
            margin-top: 15px;
            padding: 15px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            border-radius: 12px;
        }

        @media print {
            header, nav, footer, .acciones-envio, .btn-volver, .video-ejercicio-box, .btn-video-badge, .controles-lista-dias, .badge-clic-ver, .btn-wa-dia {
                display: none !important;
            }
            .dia-rutina-body {
                display: block !important;
            }
            .dia-rutina-card {
                border: 1px solid #cbd5e1;
                box-shadow: none;
                page-break-inside: avoid;
            }
            .dia-rutina-header {
                background: #eff6ff !important;
                color: #1e3a8a !important;
            }
            .video-pdf-print {
                display: block !important;
            }
            body {
                background: white;
                color: black;
            }
            .ficha-plan {
                box-shadow: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<header>
    <h1>Mi Gym - Plataforma de Entrenamiento</h1>
</header>

<nav>
    <a href="index.html">Inicio</a>
    <a href="musculatura.php">Rutinas</a>
    <a href="nutricion.php">Dietas</a>
    <a href="alimentos.php">Base de Alimentos</a>
    <a href="servicios.html">Servicios</a>
</nav>

<section>
    <div style="max-width: 900px; margin: 0 auto 20px auto;" class="btn-volver">
        <a href="musculatura.php" class="boton cancelar">⬅️ Volver a Rutinas</a>
    </div>

    <div class="ficha-plan">
        <div class="acciones-envio">
            <a href="<?php echo $linkWhatsApp; ?>" target="_blank" class="btn-wa">
                📲 Enviar por WhatsApp
            </a>
            <a href="<?php echo $linkEmail; ?>" class="btn-email">
                ✉️ Enviar por Email
            </a>
            <a href="descargar_rutina_pdf.php?id=<?php echo intval($rutina['id']); ?>" class="btn-pdf-dl" target="_blank">
                📥 Descargar PDF (Enlaces Activos)
            </a>
            <button onclick="window.print()" class="btn-print">
                🖨️ Imprimir / Guardar PDF
            </button>
        </div>

        <div class="ficha-header">
            <div>
                <h2 class="ficha-titulo">🏋️ <?php echo htmlspecialchars($rutina['titulo']); ?></h2>
                <p class="ficha-cliente"><strong>Cliente:</strong> <?php echo htmlspecialchars($rutina['cliente_nombre']); ?></p>
                <?php if (!empty($rutina['cliente_telefono'])): ?>
                    <p style="color: #64748b; font-size: 14px;"><strong>Teléfono:</strong> <?php echo htmlspecialchars($rutina['cliente_telefono']); ?></p>
                <?php endif; ?>
                <?php if (!empty($rutina['cliente_email'])): ?>
                    <p style="color: #64748b; font-size: 14px;"><strong>Email:</strong> <?php echo htmlspecialchars($rutina['cliente_email']); ?></p>
                <?php endif; ?>
            </div>
            <div style="text-align: right; color: #64748b; font-size: 14px;">
                <p><strong>Fecha:</strong> <?php echo date("d/m/Y", strtotime($rutina['fecha'])); ?></p>
                <p style="margin-top: 5px; color: #2563eb; font-weight: bold;">Mi Gym Training</p>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
            <div>
                <h3 style="color: #1e3a8a; margin: 0;">📋 Lista de Rutinas por Días</h3>
                <small style="color: #64748b;">Haz clic en cualquier día para ver los ejercicios, series, repeticiones y vídeos.</small>
            </div>
            <div class="controles-lista-dias" style="display: flex; gap: 8px;">
                <button type="button" onclick="expandirTodosDias(true)" class="boton" style="background: #2563eb; padding: 6px 12px; font-size: 12px;">📂 Abrir Todos</button>
                <button type="button" onclick="expandirTodosDias(false)" class="boton" style="background: #64748b; padding: 6px 12px; font-size: 12px;">📁 Cerrar Todos</button>
            </div>
        </div>

        <?php if (count($dias) > 0): ?>
            <?php $globalVideoIdx = 1; ?>
            <?php foreach ($dias as $dIdx => $dia): ?>
                <?php
                $ejerciciosDia = $dia['ejercicios'] ?? [];
                $numEjsDia = count($ejerciciosDia);
                $textoWADia = construirTextoWhatsAppRutina($rutina, [$dia]);
                $linkWADia = "https://api.whatsapp.com/send?phone=" . urlencode($telefonoLimpio) . "&text=" . urlencode($textoWADia);
                ?>
                <div class="dia-rutina-card" id="dia_card_<?php echo $dIdx; ?>">
                    <button type="button" class="dia-rutina-header" onclick="toggleDiaRutina(<?php echo $dIdx; ?>)">
                        <span class="dia-rutina-title">
                            <span>📅</span>
                            <span><?php echo htmlspecialchars($dia['nombre_dia']); ?></span>
                        </span>
                        <span class="dia-rutina-meta">
                            <span class="badge-ej-count"><?php echo $numEjsDia; ?> <?php echo $numEjsDia === 1 ? 'ejercicio' : 'ejercicios'; ?></span>
                            <span class="badge-clic-ver" id="badge_ver_dia_<?php echo $dIdx; ?>">👁️ Clic para ver ▾</span>
                        </span>
                    </button>

                    <div class="dia-rutina-body" id="dia_body_<?php echo $dIdx; ?>">
                        <div class="btn-wa-dia" style="display: flex; justify-content: flex-end; margin-bottom: 14px;">
                            <a href="<?php echo $linkWADia; ?>" target="_blank" class="boton" style="background: #25D366; font-size: 13px; padding: 6px 14px;">
                                📲 Enviar solo <?php echo htmlspecialchars($dia['nombre_dia']); ?> por WhatsApp
                            </a>
                        </div>

                        <?php if ($numEjsDia > 0): ?>
                            <?php $i = 1; foreach ($ejerciciosDia as $ej): ?>
                                <?php
                                $vidId = $globalVideoIdx++;
                                $vInfo = resolverDatosVideo($ej['video_url'] ?? '', $ej['ejercicio']);
                                ?>
                                <div class="ejercicio-card-view">
                                    <h4>
                                        <span>
                                            <?php echo $i; ?>. <?php echo htmlspecialchars($ej['ejercicio']); ?>
                                        </span>
                                        <?php if (!empty($ej['descanso'])): ?>
                                            <span style="font-size: 14px; font-weight: normal; background: #e0e7ff; color: #3730a3; padding: 4px 12px; border-radius: 20px;">⏱️ Descanso: <?php echo htmlspecialchars($ej['descanso']); ?></span>
                                        <?php endif; ?>
                                    </h4>

                                    <table style="background: white; border-radius: 8px; margin-top: 10px;">
                                        <thead>
                                            <tr>
                                                <th style="width: 90px; text-align: center;">Serie</th>
                                                <th>Peso</th>
                                                <th>Repeticiones</th>
                                                <th>Pautas / Notas</th>
                                                <th style="width: 185px; text-align: center;">🎥 Vídeo / Enlace</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $numSeries = (!empty($ej['series_desglose'])) ? count($ej['series_desglose']) : 1;
                                            if (!empty($ej['series_desglose']) && count($ej['series_desglose']) > 0):
                                                foreach ($ej['series_desglose'] as $sIdx => $s):
                                            ?>
                                                    <tr>
                                                        <td style="text-align: center;"><strong style="background: #2563eb; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;">Serie <?php echo $s['num_serie']; ?></strong></td>
                                                        <td><strong><?php echo htmlspecialchars(!empty($s['peso']) && $s['peso'] !== '0' ? $s['peso'] . ' kg' : 'Peso corporal'); ?></strong></td>
                                                        <td><?php echo htmlspecialchars($s['repeticiones']); ?> reps</td>
                                                        <td><span style="color: #64748b;"><?php echo htmlspecialchars(!empty($s['notas']) ? $s['notas'] : '-'); ?></span></td>

                                                        <?php if ($sIdx === 0): ?>
                                                            <td rowspan="<?php echo $numSeries; ?>" style="text-align: center; vertical-align: middle; background: #f8fafc; border-left: 1px solid #e2e8f0; padding: 10px;">
                                                                <?php if (!empty($vInfo['raw'])): ?>
                                                                    <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" onclick="event.preventDefault(); toggleVideo(<?php echo $vidId; ?>);" class="btn-video-badge" title="Ver vídeo demostrativo de este ejercicio">
                                                                        🎥 Ver Vídeo
                                                                    </a>
                                                                    <div style="margin-top: 6px;">
                                                                        <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" class="link-video-directo" title="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>">
                                                                            🔗 Abrir enlace al vídeo
                                                                        </a>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <span style="color: #94a3b8; font-size: 12px; font-style: italic;">Sin enlace</span>
                                                                <?php endif; ?>
                                                            </td>
                                                        <?php endif; ?>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td style="text-align: center;"><strong style="background: #2563eb; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;"><?php echo $ej['series']; ?> series</strong></td>
                                                    <td><strong><?php echo htmlspecialchars($ej['peso']); ?> kg</strong></td>
                                                    <td><?php echo htmlspecialchars($ej['repeticiones']); ?> reps</td>
                                                    <td><span style="color: #64748b;">-</span></td>
                                                    <td style="text-align: center; vertical-align: middle; background: #f8fafc; border-left: 1px solid #e2e8f0; padding: 10px;">
                                                        <?php if (!empty($vInfo['raw'])): ?>
                                                            <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" onclick="event.preventDefault(); toggleVideo(<?php echo $vidId; ?>);" class="btn-video-badge">
                                                                🎥 Ver Vídeo
                                                            </a>
                                                            <div style="margin-top: 6px;">
                                                                <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" class="link-video-directo">
                                                                    🔗 Abrir enlace al vídeo
                                                                </a>
                                                            </div>
                                                        <?php else: ?>
                                                            <span style="color: #94a3b8; font-size: 12px; font-style: italic;">Sin enlace</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>

                                    <?php if (!empty($vInfo['raw'])): ?>
                                        <!-- Reproductor de Video Desplegable debajo del ejercicio -->
                                        <div id="video_box_<?php echo $vidId; ?>" class="video-ejercicio-box" style="display: none;">
                                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                                <strong style="color: #9f1239; font-size: 14px;">🎬 Video Demostrativo: <?php echo htmlspecialchars($ej['ejercicio']); ?></strong>
                                                <button type="button" onclick="toggleVideo(<?php echo $vidId; ?>)" style="background: none; border: none; font-size: 18px; cursor: pointer; color: #9f1239; font-weight: bold;">✕</button>
                                            </div>
                                            <?php if ($vInfo['is_local']): ?>
                                                <video controls playsinline preload="metadata" style="width: 100%; max-width: 520px; max-height: 320px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); display: block; margin: 0 auto; background: #000;">
                                                    <source src="<?php echo htmlspecialchars($vInfo['href_web']); ?>">
                                                    Tu navegador no soporta reproducción de video.
                                                </video>
                                            <?php else: ?>
                                                <p style="margin: 0; color: #881337;">
                                                    🔗 Enlace al video externo:
                                                    <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" style="color: #e11d48; font-weight: bold; text-decoration: underline;">
                                                        Abrir video en Google Drive / YouTube ➔
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Visible exclusivamente al imprimir en PDF desde el navegador -->
                                        <div class="video-pdf-print" style="display: none; font-size: 12px; color: #2563eb; margin-top: 8px; word-break: break-all;">
                                            🎥 <strong>Enlace al vídeo:</strong> <a href="<?php echo htmlspecialchars($vInfo['href_pdf']); ?>" target="_blank" style="color: #2563eb; text-decoration: underline;"><?php echo htmlspecialchars($vInfo['href_pdf']); ?></a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php $i++; endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; padding: 15px; color: #64748b;">No hay ejercicios registrados en este día.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; padding: 20px; color: #64748b;">No hay días o ejercicios registrados en esta rutina.</p>
        <?php endif; ?>

        <?php if (!empty($rutina['notas'])): ?>
            <div style="background: #f8fafc; border-left: 4px solid #2563eb; padding: 18px; border-radius: 8px; margin-top: 20px;">
                <h4 style="color: #1e3a8a; margin-bottom: 8px;">📝 Indicaciones y Notas:</h4>
                <p style="white-space: pre-line; color: #334155; font-size: 15px;"><?php echo htmlspecialchars($rutina['notas']); ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<footer>
    <p style="text-align: center; padding: 25px; color: #777;">© 2026 Mi Gym - Planes de Entrenamiento Personalizados</p>
</footer>

<script>
function toggleDiaRutina(dIdx) {
    let card = document.getElementById(`dia_card_${dIdx}`);
    let badge = document.getElementById(`badge_ver_dia_${dIdx}`);
    if (!card) return;

    let estaAbierto = card.classList.contains("abierto");
    if (estaAbierto) {
        card.classList.remove("abierto");
        if (badge) badge.textContent = "👁️ Clic para ver ▾";
    } else {
        card.classList.add("abierto");
        if (badge) badge.textContent = "🔼 Ocultar";
    }
}

function expandirTodosDias(abrir) {
    document.querySelectorAll(".dia-rutina-card").forEach((card, idx) => {
        let badge = document.getElementById(`badge_ver_dia_${idx}`);
        if (abrir) {
            card.classList.add("abierto");
            if (badge) badge.textContent = "🔼 Ocultar";
        } else {
            card.classList.remove("abierto");
            if (badge) badge.textContent = "👁️ Clic para ver ▾";
        }
    });
}

function toggleVideo(index) {
    let box = document.getElementById(`video_box_${index}`);
    if (box) {
        if (box.style.display === "none" || box.style.display === "") {
            box.style.display = "block";
            let vid = box.querySelector("video");
            if (vid) vid.play();
        } else {
            let vid = box.querySelector("video");
            if (vid) vid.pause();
            box.style.display = "none";
        }
    }
}
</script>

</body>
</html>
