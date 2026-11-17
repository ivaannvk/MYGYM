<?php
include("php/conexion.php");

// Obtener lista de alimentos de la base de datos
$resAlimentos = $conexion->query("SELECT * FROM alimentos ORDER BY nombre ASC");
$listaAlimentos = [];
while ($a = $resAlimentos->fetch_assoc()) {
    $listaAlimentos[] = $a;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Dietas - Mi Gym</title>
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
            background: #10b981;
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        .bloque-dia-contenido {
            display: none;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #10b981;
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 25px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
        }
        .bloque-dia-contenido.activo {
            display: block;
        }
        .resumen-flotante {
            background: #f0fdf4;
            border: 2px solid #86efac;
            border-radius: 12px;
            padding: 15px 20px;
            margin: 15px 0 20px 0;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 15px;
            text-align: center;
        }
        .resumen-flotante h4 { margin: 0 0 5px 0; color: #166534; font-size: 13px; }
        .resumen-flotante span { font-size: 22px; font-weight: bold; color: #15803d; }

        /* ESTILOS PARA APARTADOS DE COMIDAS / TOMAS INDIVIDUALES */
        .card-toma {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 5px solid #059669;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 22px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.02);
            transition: .2s;
        }
        .card-toma:hover {
            border-color: #94a3b8;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .header-toma {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 12px;
        }
        .badge-subtotal-toma {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>

<body>

<header>
    <h1>Gestor de Dietas y Nutrición</h1>
    <p>Diseña dietas con múltiples días u opciones de menú (Día 1, Día 2, etc.) y compártelas con tus clientes</p>
</header>

<nav>
    <a href="index.html">Inicio</a>
    <a href="musculatura.php">Rutinas</a>
    <a href="nutricion.php">Dietas</a>
    <a href="alimentos.php">Base de Alimentos</a>
    <a href="servicios.html">Servicios</a>
</nav>

<section>

    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;">
        <h2>➕ Crear Plan Nutricional Multi-Día</h2>
        <a href="alimentos.php" class="boton" style="background:#0284c7;">🥑 Base de Alimentos</a>
    </div>

    <form action="php/guardar_dieta.php" method="POST" class="form-entrenamiento">
        
        <div class="form-grid">
            <div class="form-group">
                <label for="cliente_nombre">Nombre del Cliente *</label>
                <input type="text" id="cliente_nombre" name="cliente_nombre" placeholder="Ej: Laura Martínez" required>
            </div>

            <div class="form-group">
                <label for="cliente_telefono">Teléfono / WhatsApp</label>
                <input type="text" id="cliente_telefono" name="cliente_telefono" placeholder="Ej: 600987654">
            </div>

            <div class="form-group">
                <label for="cliente_email">Correo Electrónico</label>
                <input type="email" id="cliente_email" name="cliente_email" placeholder="Ej: laura@email.com">
            </div>

            <div class="form-group">
                <label for="titulo">Título del Plan / Objetivo *</label>
                <input type="text" id="titulo" name="titulo" placeholder="Ej: Plan Definición 1800 kcal (3 Opciones de Menú)" required>
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 25px;">
            <label for="notas">Pautas / Recomendaciones para el cliente</label>
            <textarea id="notas" name="notas" rows="2" placeholder="Ej: Puedes alternar entre las opciones de menú según tus preferencias. Beber 2.5L de agua al día..." style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px;"></textarea>
        </div>

        <!-- Pestañas de Días / Opciones -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
            <h3>📅 Días y Opciones de Menú</h3>
            <button type="button" onclick="agregarNuevoDia()" class="boton" style="background: #10b981;">➕ Añadir Día / Opción de Menú</button>
        </div>

        <div class="tabs-dias-nav" id="contenedorTabsDias"></div>

        <!-- Contenedor de contenidos de cada día -->
        <div id="contenedorDiasContenido"></div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn-guardar" style="background: #10b981;">💾 Guardar Dieta Completa y Generar Enlaces</button>
        </div>
    </form>

    <hr style="margin: 40px 0; border: 0; border-top: 1px solid #e2e8f0;">

    <h2>📋 Planes Nutricionales Creados</h2>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Título del Plan</th>
                    <th>Opciones / Días</th>
                    <th>Contacto</th>
                    <th>Fecha</th>
                    <th style="text-align: center;">Acciones & Envío</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $sql = "SELECT * FROM dietas ORDER BY id DESC";
            $resultado = $conexion->query($sql);

            if ($resultado && $resultado->num_rows > 0) {
                while ($fila = $resultado->fetch_assoc()) {
                    $idDieta = $fila["id"];
                    
                    // Contar días u opciones
                    $resCountDias = $conexion->query("SELECT COUNT(*) as num FROM dieta_dias WHERE dieta_id = $idDieta");
                    $numDias = $resCountDias ? $resCountDias->fetch_assoc()['num'] : 1;
                    if ($numDias == 0) $numDias = 1;

                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($fila["cliente_nombre"]) . "</strong></td>";
                    echo "<td><strong>" . htmlspecialchars($fila["titulo"]) . "</strong></td>";
                    echo "<td>";
                    echo "<span style='background:#dcfce7; color:#166534; padding:4px 10px; border-radius:12px; font-weight:bold; font-size:13px;'>📅 $numDias opción(es) / día(s)</span><br>";
                    echo "<div style='font-size:12px; color:#334155; margin-top:5px; line-height:1.4;'>";
                    echo "<strong style='color:#15803d;'>🔥 " . round($fila["total_calorias"]) . " kcal</strong><br>";
                    echo "<span style='color:#475569;'>🥩 P: <strong>" . round($fila["total_proteinas"], 1) . "g</strong> | 🍚 HC: <strong>" . round($fila["total_carbos"], 1) . "g</strong> | 🥑 G: <strong>" . round($fila["total_grasas"], 1) . "g</strong></span>";
                    echo "</div>";
                    echo "</td>";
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
                    echo "<a href='ver_dieta.php?id=" . urlencode($fila["id"]) . "' class='boton' style='background:#10b981;'>👁️ Ver / Enviar</a> ";
                    echo "<a href='editar_dieta.php?id=" . urlencode($fila["id"]) . "' class='boton editar'>✏️ Editar</a> ";
                    echo "<a href='php/eliminar_dieta.php?id=" . urlencode($fila["id"]) . "' class='boton eliminar' onclick='return confirm(\"¿Deseas eliminar la dieta de " . htmlspecialchars(addslashes($fila["cliente_nombre"])) . "?\")'>🗑️ Eliminar</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align: center; padding: 35px; color: #64748b;'>No hay planes de nutrición creados todavía. ¡Crea el primero para tu cliente arriba!</td></tr>";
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
const listaAlimentosGlobal = <?php echo json_encode($listaAlimentos); ?>;
let contadorDias = 0;
let contadorTomas = 0;
let globalComidaIndex = 0;

function agregarNuevoDia(nombreDia = null, comidasInit = null) {
    let diaIndex = contadorDias++;
    if (!nombreDia) {
        nombreDia = `Día ${diaIndex + 1} (Opción ${diaIndex + 1})`;
    }

    let tabsCont = document.getElementById("contenedorTabsDias");
    let contentCont = document.getElementById("contenedorDiasContenido");

    // Botón de la pestaña
    let tabBtn = document.createElement("button");
    tabBtn.type = "button";
    tabBtn.className = "tab-dia-btn";
    tabBtn.id = `tab_btn_dia_${diaIndex}`;
    tabBtn.innerHTML = `📅 <span id="label_tab_${diaIndex}">${nombreDia}</span>`;
    tabBtn.onclick = function() { seleccionarDia(diaIndex); };
    tabsCont.appendChild(tabBtn);

    // Contenedor del contenido del día
    let diaDiv = document.createElement("div");
    diaDiv.className = "bloque-dia-contenido";
    diaDiv.id = `dia_bloque_${diaIndex}`;

    diaDiv.innerHTML = `
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
            <div style="flex:1; min-width:250px;">
                <label><strong>Nombre del Día / Opción *</strong></label>
                <input type="text" name="dias[${diaIndex}][nombre_dia]" value="${nombreDia}" placeholder="Ej: Día 1 - Opción A, Día de Entreno..." oninput="actualizarLabelTab(${diaIndex}, this.value)" required style="margin:0; padding:10px; font-weight:bold; font-size:15px;">
            </div>
            <div>
                <button type="button" onclick="eliminarDia(${diaIndex})" style="background:#dc2626; color:white; border:none; padding:8px 14px; border-radius:8px; cursor:pointer; font-weight:bold; margin-top:20px;">🗑️ Quitar este Día / Opción</button>
            </div>
        </div>

        <!-- TOTALES DEL DÍA EN CABECERA -->
        <div class="resumen-flotante" id="resumen_dia_${diaIndex}">
            <div><h4>🔥 Calorías Totales</h4><span id="totKcal_${diaIndex}">0</span> kcal</div>
            <div><h4>🥩 Proteínas</h4><span id="totProt_${diaIndex}">0</span> g</div>
            <div><h4>🍚 Carbohidratos</h4><span id="totCarb_${diaIndex}">0</span> g</div>
            <div><h4>🥑 Grasas</h4><span id="totGras_${diaIndex}">0</span> g</div>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
            <div>
                <strong style="color:#065f46; font-size: 16px;">🍴 Apartados de Comida (Desayuno, Comida, Merienda, Cena...):</strong>
                <p style="margin:2px 0 0 0; font-size:13px; color:#64748b;">Cada apartado contiene sus propios alimentos para una lectura ordenada y clara.</p>
            </div>
            <button type="button" onclick="agregarTomaADia(${diaIndex})" class="boton" style="background:#0284c7; padding:7px 16px; font-size:13px;">➕ Añadir Nueva Toma / Comida</button>
        </div>

        <!-- Contenedor donde se insertan los bloques de cada toma -->
        <div id="contenedor_tomas_dia_${diaIndex}"></div>

        <div style="margin: 15px 0 25px 0;">
            <button type="button" onclick="agregarTomaADia(${diaIndex})" class="boton" style="background:#0284c7; padding:8px 18px; font-size:13px;">➕ Añadir Otra Toma / Comida a este Día</button>
        </div>

        <!-- TABLA RESUMEN INFERIOR -->
        <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 14px 20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; margin-top:15px;">
            <span style="font-weight: bold; color: #166534; font-size: 14px;">SUMA TOTAL DE ESTE MENÚ COMPLETO:</span>
            <div style="display:flex; gap:20px; font-weight:bold; color:#15803d; font-size:14px; flex-wrap:wrap;">
                <span>🔥 <span id="tfootKcal_${diaIndex}">0</span> kcal</span>
                <span>🥩 P: <span id="tfootProt_${diaIndex}">0</span>g</span>
                <span>🍚 C: <span id="tfootCarb_${diaIndex}">0</span>g</span>
                <span>🥑 G: <span id="tfootGras_${diaIndex}">0</span>g</span>
            </div>
        </div>
    `;

    contentCont.appendChild(diaDiv);

    if (comidasInit && comidasInit.length > 0) {
        // Agrupar alimentos por tipo de comida
        let tomasMap = {};
        comidasInit.forEach(c => {
            let t = c.tipo || 'Comida';
            if (!tomasMap[t]) tomasMap[t] = [];
            tomasMap[t].push(c);
        });

        for (let t in tomasMap) {
            let tId = agregarTomaADia(diaIndex, t);
            tomasMap[t].forEach(item => {
                agregarAlimentoAToma(diaIndex, tId, item.alimento, item.gramos);
            });
        }
    } else {
        // Estructura limpia por defecto: Desayuno, Comida y Cena
        let idDes = agregarTomaADia(diaIndex, 'Desayuno');
        agregarAlimentoAToma(diaIndex, idDes, 'Avena', 60);
        agregarAlimentoAToma(diaIndex, idDes, 'Huevo entero', 120);

        let idCom = agregarTomaADia(diaIndex, 'Comida');
        agregarAlimentoAToma(diaIndex, idCom, 'Pechuga de pollo', 200);
        agregarAlimentoAToma(diaIndex, idCom, 'Arroz blanco', 150);

        let idCen = agregarTomaADia(diaIndex, 'Cena');
        agregarAlimentoAToma(diaIndex, idCen, 'Atún al natural', 150);
        agregarAlimentoAToma(diaIndex, idCen, 'Aceite de oliva virgen extra', 10);
    }

    seleccionarDia(diaIndex);
}

function agregarTomaADia(diaIndex, nombreToma = 'Comida') {
    let tomaId = contadorTomas++;
    let contTomas = document.getElementById(`contenedor_tomas_dia_${diaIndex}`);
    if (!contTomas) return null;

    let iconMap = {
        'Desayuno': '🥞',
        'Media mañana': '🥪',
        'Comida': '🥗',
        'Merienda': '🍎',
        'Cena': '🍲',
        'Snack / Pre-entreno': '⚡'
    };
    let icon = iconMap[nombreToma] || '🍴';
    let esPersonalizado = !['Desayuno','Media mañana','Comida','Merienda','Cena','Snack / Pre-entreno'].includes(nombreToma);

    let card = document.createElement("div");
    card.className = "card-toma";
    card.id = `toma_bloque_${diaIndex}_${tomaId}`;

    card.innerHTML = `
        <div class="header-toma">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span id="toma_icon_${diaIndex}_${tomaId}" style="font-size: 22px;">${icon}</span>
                <label style="font-weight: 800; font-size: 15px; color: #065f46; margin: 0;">Apartado / Toma:</label>
                <select class="select-nombre-toma" onchange="cambiarNombreToma(${diaIndex}, ${tomaId}, this.value)" style="margin:0; padding:6px 12px; font-weight:bold; font-size:14px; border:1px solid #10b981; border-radius:8px; background:white; color:#065f46; cursor:pointer;">
                    <option value="Desayuno" ${nombreToma === 'Desayuno' ? 'selected' : ''}>🥞 Desayuno</option>
                    <option value="Media mañana" ${nombreToma === 'Media mañana' ? 'selected' : ''}>🥪 Media mañana</option>
                    <option value="Comida" ${nombreToma === 'Comida' ? 'selected' : ''}>🥗 Comida</option>
                    <option value="Merienda" ${nombreToma === 'Merienda' ? 'selected' : ''}>🍎 Merienda</option>
                    <option value="Cena" ${nombreToma === 'Cena' ? 'selected' : ''}>🍲 Cena</option>
                    <option value="Snack / Pre-entreno" ${nombreToma === 'Snack / Pre-entreno' ? 'selected' : ''}>⚡ Snack / Pre-entreno</option>
                    <option value="Personalizado" ${esPersonalizado ? 'selected' : ''}>✏️ Otro nombre...</option>
                </select>
                <input type="text" id="toma_custom_${diaIndex}_${tomaId}" value="${nombreToma}" placeholder="Nombre de la toma" oninput="cambiarNombreTomaCustom(${diaIndex}, ${tomaId}, this.value)" style="display: ${esPersonalizado ? 'inline-block' : 'none'}; width: 140px; margin: 0; padding: 6px; font-weight: bold; border-radius: 6px; border: 1px solid #cbd5e1;">

                <span class="badge-subtotal-toma" id="subtotal_toma_${diaIndex}_${tomaId}">
                    0 kcal | P: 0g | C: 0g | G: 0g
                </span>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="agregarAlimentoAToma(${diaIndex}, ${tomaId})" class="boton" style="background: #10b981; padding: 6px 14px; font-size: 13px;">➕ Añadir Alimento</button>
                <button type="button" onclick="eliminarToma(${diaIndex}, ${tomaId})" style="background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: bold;">🗑️ Quitar Toma</button>
            </div>
        </div>

        <div class="tabla-contenedor" style="margin: 0;">
            <table style="background: white; border-radius: 8px; width: 100%;">
                <thead>
                    <tr>
                        <th>Alimento</th>
                        <th style="width: 100px;">Gramos (g)</th>
                        <th style="width: 95px;">Calorías</th>
                        <th style="width: 85px;">Proteínas</th>
                        <th style="width: 85px;">Carbos</th>
                        <th style="width: 85px;">Grasas</th>
                        <th style="width: 45px; text-align: center;">✕</th>
                    </tr>
                </thead>
                <tbody id="tbody_alimentos_${diaIndex}_${tomaId}"></tbody>
            </table>
        </div>
    `;

    contTomas.appendChild(card);
    return tomaId;
}

function cambiarNombreToma(diaIndex, tomaId, val) {
    let customInput = document.getElementById(`toma_custom_${diaIndex}_${tomaId}`);
    let iconSpan = document.getElementById(`toma_icon_${diaIndex}_${tomaId}`);
    let iconMap = {
        'Desayuno': '🥞',
        'Media mañana': '🥪',
        'Comida': '🥗',
        'Merienda': '🍎',
        'Cena': '🍲',
        'Snack / Pre-entreno': '⚡'
    };

    let nombreFinal = val;
    if (val === 'Personalizado') {
        customInput.style.display = 'inline-block';
        nombreFinal = customInput.value.trim() || 'Comida';
        if (iconSpan) iconSpan.textContent = '🍴';
    } else {
        customInput.style.display = 'none';
        if (iconSpan) iconSpan.textContent = iconMap[val] || '🍴';
    }

    actualizarHiddenInputsToma(diaIndex, tomaId, nombreFinal);
}

function cambiarNombreTomaCustom(diaIndex, tomaId, val) {
    actualizarHiddenInputsToma(diaIndex, tomaId, val.trim() || 'Comida');
}

function actualizarHiddenInputsToma(diaIndex, tomaId, nombre) {
    let tbody = document.getElementById(`tbody_alimentos_${diaIndex}_${tomaId}`);
    if (!tbody) return;
    let inputs = tbody.querySelectorAll(".input-comida-tipo");
    inputs.forEach(inp => {
        inp.value = nombre;
    });
}

function agregarAlimentoAToma(diaIndex, tomaId, alimentoSel = '', gramos = 100) {
    let tbody = document.getElementById(`tbody_alimentos_${diaIndex}_${tomaId}`);
    if (!tbody) return;

    let comId = globalComidaIndex++;
    let tr = document.createElement("tr");
    tr.className = "fila-alimento";

    // Obtener el nombre de la toma para este bloque
    let selToma = document.querySelector(`#toma_bloque_${diaIndex}_${tomaId} .select-nombre-toma`);
    let customInput = document.getElementById(`toma_custom_${diaIndex}_${tomaId}`);
    let valorToma = 'Comida';
    if (selToma) {
        if (selToma.value === 'Personalizado') {
            valorToma = customInput ? (customInput.value.trim() || 'Comida') : 'Comida';
        } else {
            valorToma = selToma.value;
        }
    }

    let opciones = '<option value="">-- Seleccionar alimento --</option>';
    listaAlimentosGlobal.forEach(a => {
        let sel = (a.nombre === alimentoSel) ? 'selected' : '';
        opciones += `<option value="${a.nombre}" data-kcal="${a.calorias}" data-prot="${a.proteinas}" data-carb="${a.carbohidratos}" data-gras="${a.grasas}" ${sel}>${a.nombre} (${a.calorias} kcal/100g)</option>`;
    });

    tr.innerHTML = `
        <td>
            <input type="hidden" name="dias[${diaIndex}][comidas][${comId}][comida_tipo]" class="input-comida-tipo" value="${valorToma}">
            <select name="dias[${diaIndex}][comidas][${comId}][alimento_nombre]" onchange="actualizarValoresFila(this, ${diaIndex}, ${tomaId})" style="margin:0; padding:6px; font-weight:500;" required>
                ${opciones}
            </select>
        </td>
        <td>
            <input type="number" name="dias[${diaIndex}][comidas][${comId}][gramos]" value="${gramos}" min="1" oninput="actualizarValoresFila(this, ${diaIndex}, ${tomaId})" required style="margin:0; padding:6px; text-align:center; font-weight:bold;">
        </td>
        <td><input type="number" step="0.1" name="dias[${diaIndex}][comidas][${comId}][calorias]" value="0" readonly style="margin:0; padding:6px; background:#f1f5f9; border:none; font-weight:bold; text-align:center;"></td>
        <td><input type="number" step="0.1" name="dias[${diaIndex}][comidas][${comId}][proteinas]" value="0" readonly style="margin:0; padding:6px; background:#f1f5f9; border:none; text-align:center;"></td>
        <td><input type="number" step="0.1" name="dias[${diaIndex}][comidas][${comId}][carbohidratos]" value="0" readonly style="margin:0; padding:6px; background:#f1f5f9; border:none; text-align:center;"></td>
        <td><input type="number" step="0.1" name="dias[${diaIndex}][comidas][${comId}][grasas]" value="0" readonly style="margin:0; padding:6px; background:#f1f5f9; border:none; text-align:center;"></td>
        <td style="text-align: center;"><button type="button" onclick="eliminarFilaAlimento(this, ${diaIndex}, ${tomaId})" style="background:#fee2e2; color:#dc2626; border:none; padding:4px 8px; border-radius:6px; cursor:pointer; font-weight:bold;">✕</button></td>
    `;

    tbody.appendChild(tr);

    let selElem = tr.querySelector("select[name*='alimento_nombre']");
    actualizarValoresFila(selElem, diaIndex, tomaId);
}

function eliminarFilaAlimento(btn, diaIndex, tomaId) {
    btn.closest("tr").remove();
    calcularSubtotalToma(diaIndex, tomaId);
    calcularTotalesDia(diaIndex);
}

function eliminarToma(diaIndex, tomaId) {
    let contTomas = document.getElementById(`contenedor_tomas_dia_${diaIndex}`);
    if (contTomas.children.length > 1) {
        document.getElementById(`toma_bloque_${diaIndex}_${tomaId}`).remove();
        calcularTotalesDia(diaIndex);
    } else {
        alert("Cada día debe tener al menos una toma o apartado de comida.");
    }
}

function actualizarValoresFila(elemento, diaIndex, tomaId) {
    let row = elemento.closest("tr");
    if (!row) return;

    let select = row.querySelector("select[name*='alimento_nombre']");
    let gramosInput = row.querySelector("input[name*='gramos']");
    let kcalInput = row.querySelector("input[name*='calorias']");
    let protInput = row.querySelector("input[name*='proteinas']");
    let carbInput = row.querySelector("input[name*='carbohidratos']");
    let grasInput = row.querySelector("input[name*='grasas']");

    let opt = select ? select.selectedOptions[0] : null;
    let gramos = parseFloat(gramosInput ? gramosInput.value : 0) || 0;

    if (opt && opt.dataset.kcal !== undefined && select.value !== '') {
        let k100 = parseFloat(opt.dataset.kcal) || 0;
        let p100 = parseFloat(opt.dataset.prot) || 0;
        let c100 = parseFloat(opt.dataset.carb) || 0;
        let g100 = parseFloat(opt.dataset.gras) || 0;

        kcalInput.value = (k100 * gramos / 100).toFixed(1);
        protInput.value = (p100 * gramos / 100).toFixed(1);
        carbInput.value = (c100 * gramos / 100).toFixed(1);
        grasInput.value = (g100 * gramos / 100).toFixed(1);
    } else {
        kcalInput.value = 0;
        protInput.value = 0;
        carbInput.value = 0;
        grasInput.value = 0;
    }

    calcularSubtotalToma(diaIndex, tomaId);
    calcularTotalesDia(diaIndex);
}

function calcularSubtotalToma(diaIndex, tomaId) {
    let tbody = document.getElementById(`tbody_alimentos_${diaIndex}_${tomaId}`);
    let badge = document.getElementById(`subtotal_toma_${diaIndex}_${tomaId}`);
    if (!tbody || !badge) return;

    let tKcal = 0, tProt = 0, tCarb = 0, tGras = 0;
    for (let row of tbody.rows) {
        let k = parseFloat(row.querySelector("input[name*='calorias']")?.value) || 0;
        let p = parseFloat(row.querySelector("input[name*='proteinas']")?.value) || 0;
        let c = parseFloat(row.querySelector("input[name*='carbohidratos']")?.value) || 0;
        let g = parseFloat(row.querySelector("input[name*='grasas']")?.value) || 0;
        tKcal += k; tProt += p; tCarb += c; tGras += g;
    }

    badge.innerHTML = `🔥 <strong>${Math.round(tKcal)} kcal</strong> | 🥩 ${tProt.toFixed(1)}g | 🍚 ${tCarb.toFixed(1)}g | 🥑 ${tGras.toFixed(1)}g`;
}

function calcularTotalesDia(diaIndex) {
    let diaDiv = document.getElementById(`dia_bloque_${diaIndex}`);
    if (!diaDiv) return;

    let totalKcal = 0, totalProt = 0, totalCarb = 0, totalGras = 0;
    let allRows = diaDiv.querySelectorAll(".fila-alimento");

    allRows.forEach(row => {
        let k = parseFloat(row.querySelector("input[name*='calorias']")?.value) || 0;
        let p = parseFloat(row.querySelector("input[name*='proteinas']")?.value) || 0;
        let c = parseFloat(row.querySelector("input[name*='carbohidratos']")?.value) || 0;
        let g = parseFloat(row.querySelector("input[name*='grasas']")?.value) || 0;
        totalKcal += k; totalProt += p; totalCarb += c; totalGras += g;
    });

    let kSpan = document.getElementById(`totKcal_${diaIndex}`);
    let pSpan = document.getElementById(`totProt_${diaIndex}`);
    let cSpan = document.getElementById(`totCarb_${diaIndex}`);
    let gSpan = document.getElementById(`totGras_${diaIndex}`);

    if (kSpan) kSpan.textContent = Math.round(totalKcal);
    if (pSpan) pSpan.textContent = totalProt.toFixed(1);
    if (cSpan) cSpan.textContent = totalCarb.toFixed(1);
    if (gSpan) gSpan.textContent = totalGras.toFixed(1);

    let fk = document.getElementById(`tfootKcal_${diaIndex}`);
    let fp = document.getElementById(`tfootProt_${diaIndex}`);
    let fc = document.getElementById(`tfootCarb_${diaIndex}`);
    let fg = document.getElementById(`tfootGras_${diaIndex}`);

    if (fk) fk.textContent = Math.round(totalKcal);
    if (fp) fp.textContent = totalProt.toFixed(1);
    if (fc) fc.textContent = totalCarb.toFixed(1);
    if (fg) fg.textContent = totalGras.toFixed(1);
}

function actualizarLabelTab(diaIndex, valor) {
    let lbl = document.getElementById(`label_tab_${diaIndex}`);
    if (lbl) {
        lbl.textContent = valor || `Día ${diaIndex + 1}`;
    }
}

function seleccionarDia(diaIndex) {
    let allTabs = document.querySelectorAll(".tab-dia-btn");
    allTabs.forEach(t => t.classList.remove("activo"));

    let allBlocks = document.querySelectorAll(".bloque-dia-contenido");
    allBlocks.forEach(b => b.classList.remove("activo"));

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
        alert("La dieta debe tener al menos un día u opción de menú.");
    }
}

window.onload = function() {
    agregarNuevoDia("Día 1 (Opción A - Pollo y Arroz)", [
        { tipo: 'Desayuno', alimento: 'Avena', gramos: 60 },
        { tipo: 'Desayuno', alimento: 'Huevo entero', gramos: 120 },
        { tipo: 'Comida', alimento: 'Pechuga de pollo', gramos: 200 },
        { tipo: 'Comida', alimento: 'Arroz blanco', gramos: 150 },
        { tipo: 'Cena', alimento: 'Atún al natural', gramos: 150 },
        { tipo: 'Cena', alimento: 'Aceite de oliva virgen extra', gramos: 10 }
    ]);

    agregarNuevoDia("Día 2 (Opción B - Ternera y Patata)", [
        { tipo: 'Desayuno', alimento: 'Queso fresco batido 0%', gramos: 250 },
        { tipo: 'Desayuno', alimento: 'Nueces', gramos: 25 },
        { tipo: 'Comida', alimento: 'Ternera magra', gramos: 200 },
        { tipo: 'Comida', alimento: 'Patata cocida', gramos: 250 },
        { tipo: 'Cena', alimento: 'Salmón', gramos: 180 },
        { tipo: 'Cena', alimento: 'Plátano', gramos: 120 }
    ]);
};
</script>

</body>
</html>
