<?php
include("php/conexion.php");
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Rutinas - Mi Gym</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .tabs-dias-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            align-items: center;
        }
        .tab-dia-btn {
            background: #e2e8f0;
            color: #334155;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: .2s;
        }
        .tab-dia-btn.activo {
            background: #2563eb;
            color: white;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        }
        .bloque-dia-contenido {
            display: none;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #1e3a8a;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
        }
        .bloque-dia-contenido.activo {
            display: block;
        }
        .bloque-ejercicio {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #2563eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
        }
        .header-ejercicio {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        .tabla-series-input th {
            background: #f1f5f9;
            color: #334155;
            font-size: 13px;
            padding: 8px;
        }
        .tabla-series-input td {
            padding: 6px;
        }
        .badge-serie {
            background: #2563eb;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
    </style>
</head>

<body>

<header>
    <h1>Gestor de Rutinas y Entrenamientos</h1>
    <p>Crea rutinas organizadas por días (Día 1: Pierna, Día 2: Torso...) con series, vídeos y envío por WhatsApp</p>
</header>

<nav>
    <a href="index.html">Inicio</a>
    <a href="musculatura.php">Rutinas</a>
    <a href="nutricion.php">Dietas</a>
    <a href="alimentos.php">Base de Alimentos</a>
    <a href="servicios.html">Servicios</a>
</nav>

<section>

    <h2>➕ Crear Nueva Rutina por Días para Cliente</h2>

    <form action="php/guardar_rutina.php" method="POST" enctype="multipart/form-data" class="form-entrenamiento">
        
        <div class="form-grid">
            <div class="form-group">
                <label for="cliente_nombre">Nombre del Cliente *</label>
                <input type="text" id="cliente_nombre" name="cliente_nombre" placeholder="Ej: Carlos López" required>
            </div>

            <div class="form-group">
                <label for="cliente_telefono">Teléfono / WhatsApp</label>
                <input type="text" id="cliente_telefono" name="cliente_telefono" placeholder="Ej: 600123456">
            </div>

            <div class="form-group">
                <label for="cliente_email">Correo Electrónico</label>
                <input type="email" id="cliente_email" name="cliente_email" placeholder="Ej: cliente@email.com">
            </div>

            <div class="form-group">
                <label for="titulo">Título / Objetivo de la Rutina *</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ej: Plan Semanal Hipertrofia (3 Días)" required>
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 25px;">
            <label for="notas">Notas / Indicaciones generales para el cliente</label>
            <textarea id="notas" name="notas" rows="2" placeholder="Ej: Calentar 10 min en elíptica antes de empezar. Mantener descanso estricto..." style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px;"></textarea>
        </div>

        <!-- Pestañas de Días de la Rutina -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <div>
                <h3 style="margin: 0; color: #1e3a8a;">📅 Días / Sesiones de la Rutina</h3>
                <small style="color: #64748b;">El cliente verá esta lista (Día 1: Pierna, Día 2: Pecho...) y podrá hacer clic para ver sus ejercicios y vídeos.</small>
            </div>
            <button type="button" onclick="agregarNuevoDiaRutina()" class="boton" style="background: #10b981;">➕ Añadir Día de Rutina</button>
        </div>

        <div class="tabs-dias-nav" id="contenedorTabsDias"></div>

        <!-- Contenedor de bloques de días -->
        <div id="contenedorDiasContenido"></div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn-guardar">💾 Guardar Rutina y Generar Enlaces</button>
        </div>
    </form>

    <hr style="margin: 40px 0; border: 0; border-top: 1px solid #e2e8f0;">

    <h2>📋 Rutinas de Clientes Creadas</h2>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Título de la Rutina</th>
                    <th>Contacto</th>
                    <th>Fecha</th>
                    <th style="text-align: center;">Acciones & Envío</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $sql = "SELECT * FROM rutinas ORDER BY id DESC";
            $resultado = $conexion->query($sql);

            if ($resultado && $resultado->num_rows > 0) {
                while ($fila = $resultado->fetch_assoc()) {
                    $idRutina = $fila["id"];
                    
                    $resDias = $conexion->query("SELECT COUNT(*) as num FROM rutina_dias WHERE rutina_id = $idRutina");
                    $numDias = $resDias ? intval($resDias->fetch_assoc()['num']) : 0;
                    if ($numDias === 0) $numDias = 1;

                    $resCount = $conexion->query("SELECT COUNT(*) as num FROM rutina_ejercicios WHERE rutina_id = $idRutina");
                    $numEj = $resCount ? $resCount->fetch_assoc()['num'] : 0;

                    $resCountSer = $conexion->query("SELECT COUNT(*) as num FROM rutina_series WHERE rutina_id = $idRutina");
                    $numSer = $resCountSer ? $resCountSer->fetch_assoc()['num'] : 0;

                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($fila["cliente_nombre"]) . "</strong><br><small style='color:#64748b;'>$numDias días • $numEj ejercicios ($numSer series)</small></td>";
                    echo "<td><a href='ver_rutina.php?id=" . urlencode($fila["id"]) . "' style='color:#1e3a8a; font-weight:bold; text-decoration:none;'>" . htmlspecialchars($fila["titulo"]) . "</a></td>";
                    echo "<td>";
                    if (!empty($fila["cliente_telefono"])) {
                        echo "📱 " . htmlspecialchars($fila["cliente_telefono"]) . "<br>";
                    }
                    if (!empty($fila["cliente_email"])) {
                        echo "✉️ " . htmlspecialchars($fila["cliente_email"]);
                    }
                    if (empty($fila["cliente_telefono"]) && empty($fila["cliente_email"])) {
                        echo "<span style='color:#94a3b8;'>Sin contacto</span>";
                    }
                    echo "</td>";
                    echo "<td>" . date("d/m/Y", strtotime($fila["fecha"])) . "</td>";
                    echo "<td style='text-align: center; white-space: nowrap;'>";
                    echo "<a href='ver_rutina.php?id=" . urlencode($fila["id"]) . "' class='boton' style='background:#2563eb;'>👁️ Ver / Enviar</a> ";
                    echo "<a href='editar_rutina.php?id=" . urlencode($fila["id"]) . "' class='boton editar'>✏️ Editar</a> ";
                    echo "<a href='php/eliminar_rutina.php?id=" . urlencode($fila["id"]) . "' class='boton eliminar' onclick='return confirm(\"¿Deseas eliminar la rutina de " . htmlspecialchars(addslashes($fila["cliente_nombre"])) . "?\")'>🗑️ Eliminar</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align: center; padding: 35px; color: #64748b;'>No hay rutinas creadas todavía. ¡Crea la primera para tu cliente arriba!</td></tr>";
            }
            $conexion->close();
            ?>
            </tbody>
        </table>
    </div>

</section>

<footer>
    <p style="text-align: center; padding: 25px; color: #777;">© 2026 Mi Gym</p>
</footer>

<script>
let contadorDias = 0;
let contadorEjerciciosGlobal = 0;

function escaparAttr(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function agregarNuevoDiaRutina(nombreDia = null, ejerciciosInit = null) {
    let diaIndex = contadorDias++;
    if (!nombreDia) {
        nombreDia = `Día ${diaIndex + 1}`;
    }

    let tabsCont = document.getElementById("contenedorTabsDias");
    let contentCont = document.getElementById("contenedorDiasContenido");

    // Pestaña del día
    let tabBtn = document.createElement("button");
    tabBtn.type = "button";
    tabBtn.className = "tab-dia-btn";
    tabBtn.id = `tab_btn_dia_${diaIndex}`;
    tabBtn.innerHTML = `🏋️ <span id="label_tab_${diaIndex}">${escaparAttr(nombreDia)}</span>`;
    tabBtn.onclick = function() { seleccionarDia(diaIndex); };
    tabsCont.appendChild(tabBtn);

    // Bloque del día
    let diaDiv = document.createElement("div");
    diaDiv.className = "bloque-dia-contenido";
    diaDiv.id = `dia_bloque_${diaIndex}`;

    diaDiv.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
            <div style="flex:1; min-width:250px;">
                <label><strong>Nombre del Día / Grupo Muscular *</strong></label>
                <input type="text" name="dias[${diaIndex}][nombre_dia]" value="${escaparAttr(nombreDia)}" placeholder="Ej: Día 1: Pierna, Día 2: Pecho y Tríceps..." oninput="actualizarLabelTab(${diaIndex}, this.value)" required style="margin:0; padding:10px; font-weight:bold; font-size:15px;">
            </div>
            <div style="display:flex; gap:10px; align-items:center; margin-top:20px;">
                <button type="button" onclick="agregarEjercicioADia(${diaIndex})" class="boton" style="background:#10b981;">➕ Añadir Ejercicio</button>
                <button type="button" onclick="eliminarDia(${diaIndex})" style="background:#dc2626; color:white; border:none; padding:10px 14px; border-radius:8px; cursor:pointer; font-weight:bold;">🗑️ Quitar Día</button>
            </div>
        </div>

        <div id="contenedorEjercicios_dia_${diaIndex}"></div>

        <div style="margin-top: 10px;">
            <button type="button" onclick="agregarEjercicioADia(${diaIndex})" class="boton" style="background:#0284c7;">➕ Añadir Otro Ejercicio a este Día</button>
        </div>
    `;

    contentCont.appendChild(diaDiv);

    if (ejerciciosInit && ejerciciosInit.length > 0) {
        ejerciciosInit.forEach(ej => {
            agregarEjercicioADia(diaIndex, ej.nombre, ej.descanso || '90s', ej.video_url || '', ej.series || null);
        });
    } else {
        agregarEjercicioADia(diaIndex, '', '90s', '', null);
    }

    seleccionarDia(diaIndex);
}

function actualizarLabelTab(diaIndex, valor) {
    let lbl = document.getElementById(`label_tab_${diaIndex}`);
    if (lbl) {
        lbl.textContent = valor || `Día ${diaIndex + 1}`;
    }
}

function seleccionarDia(diaIndex) {
    document.querySelectorAll(".tab-dia-btn").forEach(t => t.classList.remove("activo"));
    document.querySelectorAll(".bloque-dia-contenido").forEach(b => b.classList.remove("activo"));

    let targetTab = document.getElementById(`tab_btn_dia_${diaIndex}`);
    let targetBlock = document.getElementById(`dia_bloque_${diaIndex}`);

    if (targetTab && targetBlock) {
        targetTab.classList.add("activo");
        targetBlock.classList.add("activo");
    }
}

function eliminarDia(diaIndex) {
    let allBlocks = document.querySelectorAll(".bloque-dia-contenido");
    if (allBlocks.length > 1) {
        document.getElementById(`tab_btn_dia_${diaIndex}`).remove();
        document.getElementById(`dia_bloque_${diaIndex}`).remove();
        let firstRemaining = document.querySelector(".bloque-dia-contenido");
        if (firstRemaining) {
            let idFirst = firstRemaining.id.replace("dia_bloque_", "");
            seleccionarDia(parseInt(idFirst));
        }
    } else {
        alert("La rutina debe tener al menos un día.");
    }
}

function agregarEjercicioADia(diaIndex, nombreEj = '', descansoEj = '90s', videoUrl = '', seriesInit = null) {
    let ejIndex = contadorEjerciciosGlobal++;
    let cont = document.getElementById(`contenedorEjercicios_dia_${diaIndex}`);
    if (!cont) return;
    let numVisual = cont.children.length + 1;

    let card = document.createElement("div");
    card.className = "bloque-ejercicio";
    card.id = `ejercicio_bloque_${ejIndex}`;

    card.innerHTML = `
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">
            <span class="badge-numero-ejercicio" style="background: #1e3a8a; color: white; padding: 5px 14px; border-radius: 20px; font-weight: bold; font-size: 14px;">
                🏋️ Ejercicio <span class="num-ej-label">#${numVisual}</span>
            </span>
            <button type="button" onclick="eliminarEjercicio(${ejIndex}, ${diaIndex})" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:6px 12px; border-radius:8px; cursor:pointer; font-weight:bold; font-size:13px;">🗑️ Quitar Ejercicio</button>
        </div>

        <div class="header-ejercicio">
            <div style="flex: 1; display: flex; gap: 15px; flex-wrap: wrap;">
                <div style="flex: 2; min-width: 200px;">
                    <label><strong>Nombre del Ejercicio *</strong></label>
                    <input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][nombre]" value="${escaparAttr(nombreEj)}" placeholder="Ej: Sentadilla libre, Press banca..." required style="margin:0; padding:10px; font-weight:bold; font-size:15px;">
                </div>
                <div style="flex: 1; min-width: 140px;">
                    <label><strong>Descanso</strong></label>
                    <input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][descanso]" value="${escaparAttr(descansoEj)}" placeholder="Ej: 90s, 2 min" style="margin:0; padding:10px;">
                </div>
            </div>
        </div>

        <!-- Apartado específico para Video y Enlace del Ejercicio -->
        <input type="hidden" name="dias[${diaIndex}][ejercicios][${ejIndex}][file_key]" value="video_file_${ejIndex}">
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-left: 4px solid #3b82f6; border-radius: 10px; padding: 14px; margin: 12px 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                <label style="color: #1e40af; font-size: 14px; margin: 0; display: flex; align-items: center; gap: 6px;">
                    <strong>📹 Apartado de Vídeo y Enlace para este Ejercicio:</strong>
                </label>
                <span style="font-size: 12px; color: #2563eb; background: #dbeafe; padding: 3px 10px; border-radius: 12px; font-weight: 600;">Se mostrará a la derecha junto a Pautas / Notas</span>
            </div>
            <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-start;">
                <div style="flex: 1; min-width: 240px;">
                    <span style="font-size: 12px; font-weight: bold; color: #1e40af;">📁 Subir archivo de video (MP4, WEBM, MOV...):</span>
                    <input type="file" name="video_file_${ejIndex}" accept="video/*" onchange="mostrarInfoVideo(this, ${ejIndex})" style="margin: 4px 0 0 0; padding: 7px; font-size: 13px; background: white; border: 1px solid #cbd5e1; border-radius: 6px; width: 100%;">
                    <div id="info_video_${ejIndex}" style="font-size: 12px; color: #15803d; margin-top: 5px; font-weight: bold;"></div>
                </div>
                <div style="flex: 1; min-width: 240px;">
                    <span style="font-size: 12px; font-weight: bold; color: #1e40af;">🔗 O pegar enlace externo (Google Drive, YouTube...):</span>
                    <input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][video_url]" value="${escaparAttr(videoUrl)}" placeholder="https://drive.google.com/... o https://youtube.com/..." style="margin: 4px 0 0 0; padding: 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; width: 100%;">
                </div>
            </div>
        </div>

        <div style="background: #ffffff; border-radius: 8px; padding: 12px; margin-top: 10px; border: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <span style="font-weight: bold; color: #1e3a8a; font-size: 14px;">📊 Desglose de Series (Peso y Repeticiones por cada serie):</span>
                <button type="button" onclick="agregarSerieAEjercicio(${diaIndex}, ${ejIndex})" class="boton" style="background:#2563eb; padding:6px 12px; font-size:13px;">➕ Añadir Serie</button>
            </div>

            <table class="tabla-series-input" style="background:white; border-radius:6px; width:100%;">
                <thead>
                    <tr>
                        <th style="width: 80px; text-align:center;">Serie</th>
                        <th>Peso (kg / lbs)</th>
                        <th>Repeticiones</th>
                        <th>Pautas / Notas</th>
                        <th style="width: 50px; text-align:center;">Quitar</th>
                    </tr>
                </thead>
                <tbody id="tbody_series_${ejIndex}"></tbody>
            </table>
        </div>
    `;

    cont.appendChild(card);

    if (seriesInit && seriesInit.length > 0) {
        seriesInit.forEach(s => agregarSerieAEjercicio(diaIndex, ejIndex, s.peso, s.reps, s.nota));
    } else {
        agregarSerieAEjercicio(diaIndex, ejIndex, '70', '12', 'Aproximación');
        agregarSerieAEjercicio(diaIndex, ejIndex, '75', '10', 'Efectiva');
        agregarSerieAEjercicio(diaIndex, ejIndex, '80', '8', 'Al fallo');
    }
}

function agregarSerieAEjercicio(diaIndex, ejIndex, peso = '', reps = '10', nota = '') {
    let tbody = document.getElementById(`tbody_series_${ejIndex}`);
    if (!tbody) return;
    let numSerie = tbody.rows.length + 1;
    let tr = document.createElement("tr");

    tr.innerHTML = `
        <td style="text-align:center;"><span class="badge-serie">S${numSerie}</span></td>
        <td><input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][series][${numSerie}][peso]" value="${escaparAttr(peso)}" placeholder="Ej: 72.5" style="margin:0; padding:6px; text-align:center; font-weight:bold;"></td>
        <td><input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][series][${numSerie}][reps]" value="${escaparAttr(reps)}" placeholder="Ej: 8-10" required style="margin:0; padding:6px; text-align:center;"></td>
        <td><input type="text" name="dias[${diaIndex}][ejercicios][${ejIndex}][series][${numSerie}][nota]" value="${escaparAttr(nota)}" placeholder="Ej: RPE 8, Drop set..." style="margin:0; padding:6px;"></td>
        <td style="text-align:center;"><button type="button" onclick="eliminarSerieDeFila(this)" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 8px; border-radius:6px; cursor:pointer; font-weight:bold;">✕</button></td>
    `;
    tbody.appendChild(tr);
    renumerarSeries(tbody);
}

function eliminarSerieDeFila(btn) {
    let tbody = btn.closest("tbody");
    if (tbody.rows.length > 1) {
        btn.closest("tr").remove();
        renumerarSeries(tbody);
    } else {
        alert("El ejercicio debe tener al menos una serie.");
    }
}

function renumerarSeries(tbody) {
    for (let i = 0; i < tbody.rows.length; i++) {
        let badge = tbody.rows[i].querySelector(".badge-serie");
        if (badge) badge.textContent = `S${i + 1}`;
    }
}

function mostrarInfoVideo(input, ejIndex) {
    let info = document.getElementById(`info_video_${ejIndex}`);
    if (!info) return;
    if (input.files && input.files[0]) {
        let file = input.files[0];
        let sizeMb = (file.size / (1024 * 1024)).toFixed(1);
        info.innerHTML = `📹 Archivo seleccionado: <strong>${escaparAttr(file.name)}</strong> (${sizeMb} MB) listo para subir`;
    } else {
        info.innerHTML = "";
    }
}

function eliminarEjercicio(ejIndex, diaIndex) {
    let cont = document.getElementById(`contenedorEjercicios_dia_${diaIndex}`);
    if (cont && cont.children.length > 1) {
        document.getElementById(`ejercicio_bloque_${ejIndex}`).remove();
        renumerarEjerciciosDia(diaIndex);
    } else {
        alert("Cada día debe tener al menos un ejercicio.");
    }
}

function renumerarEjerciciosDia(diaIndex) {
    let cont = document.getElementById(`contenedorEjercicios_dia_${diaIndex}`);
    if (!cont) return;
    let labels = cont.querySelectorAll(".num-ej-label");
    labels.forEach((lbl, idx) => {
        lbl.textContent = `#${idx + 1}`;
    });
}

// Cargar 3 días de ejemplo por defecto (Día 1 Pierna, Día 2 Pecho y Tríceps, Día 3 Espalda y Bíceps)
window.onload = function() {
    agregarNuevoDiaRutina("Día 1: Pierna", [
        {
            nombre: "Sentadilla libre trasera",
            descanso: "120s",
            series: [
                { peso: "80", reps: "10", nota: "RPE 7.5" },
                { peso: "90", reps: "8", nota: "RPE 8.5" },
                { peso: "100", reps: "6", nota: "RPE 9" }
            ]
        },
        {
            nombre: "Prensa de piernas inclinada",
            descanso: "90s",
            series: [
                { peso: "140", reps: "12", nota: "Control en bajada" },
                { peso: "160", reps: "10", nota: "RPE 8.5" },
                { peso: "180", reps: "8", nota: "Al fallo" }
            ]
        },
        {
            nombre: "Curl femoral tumbado",
            descanso: "60s",
            series: [
                { peso: "40", reps: "12", nota: "Pausa 1s" },
                { peso: "45", reps: "10", nota: "RPE 9" },
                { peso: "45", reps: "10", nota: "Al fallo" }
            ]
        }
    ]);

    agregarNuevoDiaRutina("Día 2: Pecho y Tríceps", [
        {
            nombre: "Press de banca plano con barra",
            descanso: "90s",
            series: [
                { peso: "70", reps: "12", nota: "Aproximación" },
                { peso: "75", reps: "10", nota: "RPE 8" },
                { peso: "80", reps: "8", nota: "RPE 9" }
            ]
        },
        {
            nombre: "Press inclinado con mancuernas",
            descanso: "90s",
            series: [
                { peso: "26", reps: "10", nota: "RPE 8" },
                { peso: "28", reps: "8", nota: "RPE 9" },
                { peso: "30", reps: "8", nota: "Al fallo" }
            ]
        },
        {
            nombre: "Extensión de tríceps en polea",
            descanso: "60s",
            series: [
                { peso: "25", reps: "12", nota: "Codos fijos" },
                { peso: "30", reps: "10", nota: "Al fallo" }
            ]
        }
    ]);

    agregarNuevoDiaRutina("Día 3: Espalda y Bíceps", [
        {
            nombre: "Remo con barra inclinado",
            descanso: "90s",
            series: [
                { peso: "60", reps: "10", nota: "RPE 8" },
                { peso: "65", reps: "8", nota: "RPE 8.5" },
                { peso: "70", reps: "6", nota: "Al fallo" }
            ]
        },
        {
            nombre: "Jalón al pecho agarre prono",
            descanso: "90s",
            series: [
                { peso: "55", reps: "12", nota: "Retracción escapular" },
                { peso: "60", reps: "10", nota: "RPE 9" }
            ]
        },
        {
            nombre: "Curl de bíceps con barra Z",
            descanso: "60s",
            series: [
                { peso: "25", reps: "12", nota: "Sin balanceo" },
                { peso: "30", reps: "10", nota: "Al fallo" }
            ]
        }
    ]);

    seleccionarDia(0);
};
</script>

</body>
</html>
