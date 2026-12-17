<?php
@ini_set('upload_max_filesize', '500M');
@ini_set('post_max_size', '1000M');
@ini_set('max_execution_time', '600');
@ini_set('memory_limit', '512M');

include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = isset($_POST["id"]) ? intval($_POST["id"]) : 0;
    $cliente_nombre = trim($_POST["cliente_nombre"] ?? '');
    $cliente_telefono = trim($_POST["cliente_telefono"] ?? '');
    $cliente_email = trim($_POST["cliente_email"] ?? '');
    $titulo = trim($_POST["titulo"] ?? 'Rutina Personalizada');
    $notas = trim($_POST["notas"] ?? '');

    $dias_data = $_POST["dias"] ?? [];

    // Compatibilidad con envíos planos antiguos sin agrupación por días
    if (count($dias_data) === 0 && !empty($_POST["ejercicios"])) {
        $dias_data = [
            [
                'nombre_dia' => !empty($titulo) ? $titulo : 'Día 1 - Rutina Principal',
                'ejercicios' => $_POST["ejercicios"]
            ]
        ];
    }

    if (!empty($cliente_nombre) && count($dias_data) > 0) {
        if ($id > 0) {
            // Actualizar rutina
            $stmt = $conexion->prepare("UPDATE rutinas SET cliente_nombre = ?, cliente_telefono = ?, cliente_email = ?, titulo = ?, notas = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $cliente_nombre, $cliente_telefono, $cliente_email, $titulo, $notas, $id);
            $stmt->execute();
            $stmt->close();

            // Eliminar series, ejercicios y días previos
            $stmtDelS = $conexion->prepare("DELETE FROM rutina_series WHERE rutina_id = ?");
            $stmtDelS->bind_param("i", $id);
            $stmtDelS->execute();
            $stmtDelS->close();

            $stmtDelE = $conexion->prepare("DELETE FROM rutina_ejercicios WHERE rutina_id = ?");
            $stmtDelE->bind_param("i", $id);
            $stmtDelE->execute();
            $stmtDelE->close();

            $stmtDelD = $conexion->prepare("DELETE FROM rutina_dias WHERE rutina_id = ?");
            $stmtDelD->bind_param("i", $id);
            $stmtDelD->execute();
            $stmtDelD->close();

            $rutina_id = $id;
        } else {
            // Insertar nueva rutina
            $stmt = $conexion->prepare("INSERT INTO rutinas (cliente_nombre, cliente_telefono, cliente_email, titulo, notas) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $cliente_nombre, $cliente_telefono, $cliente_email, $titulo, $notas);
            $stmt->execute();
            $rutina_id = $stmt->insert_id;
            $stmt->close();
        }

        // Insertar días, ejercicios y sus series
        $stmtDia = $conexion->prepare("INSERT INTO rutina_dias (rutina_id, nombre_dia, orden) VALUES (?, ?, ?)");
        $stmtEj = $conexion->prepare("INSERT INTO rutina_ejercicios (rutina_id, dia_id, ejercicio, series, repeticiones, peso, descanso, video_url, notas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtSer = $conexion->prepare("INSERT INTO rutina_series (ejercicio_id, rutina_id, num_serie, peso, repeticiones, notas) VALUES (?, ?, ?, ?, ?, ?)");

        $ordenDia = 1;
        foreach ($dias_data as $dData) {
            $nombreDia = trim($dData["nombre_dia"] ?? "Día $ordenDia");
            if (empty($nombreDia)) {
                $nombreDia = "Día $ordenDia";
            }

            $stmtDia->bind_param("isi", $rutina_id, $nombreDia, $ordenDia);
            $stmtDia->execute();
            $dia_id = $stmtDia->insert_id;

            $ejercicios_data = $dData["ejercicios"] ?? [];
            foreach ($ejercicios_data as $ejIndex => $ejData) {
                $nombreEj = trim($ejData["nombre"] ?? '');
                if (!empty($nombreEj)) {
                    $descanso = trim($ejData["descanso"] ?? '90s');
                    $notasEj = trim($ejData["notas"] ?? '');
                    $seriesList = $ejData["series"] ?? [];
                    $numSeries = count($seriesList);

                    // Gestión del video (archivo subido o enlace web/Drive/YouTube)
                    $videoFinal = trim($ejData["video_url"] ?? '');
                    if (empty($videoFinal) && !empty($ejData["video_url_existente"])) {
                        $videoFinal = trim($ejData["video_url_existente"]);
                    }

                    $fileKey = !empty($ejData["file_key"]) ? $ejData["file_key"] : ("video_file_" . $ejIndex);
                    if ((!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) && isset($_FILES["video_file_" . $ejIndex])) {
                        $fileKey = "video_file_" . $ejIndex;
                    }

                    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                        $fileTmp = $_FILES[$fileKey]['tmp_name'];
                        $fileName = $_FILES[$fileKey]['name'];
                        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        $allowedExts = ['mp4', 'webm', 'mov', 'avi', 'mkv', 'm4v'];

                        if (in_array($fileExt, $allowedExts)) {
                            $uploadDir = __DIR__ . '/../uploads/videos/';
                            if (!file_exists($uploadDir)) {
                                @mkdir($uploadDir, 0777, true);
                            }
                            $newFileName = 'ejercicio_' . time() . '_' . rand(1000, 9999) . '.' . $fileExt;
                            $destPath = $uploadDir . $newFileName;
                            if (move_uploaded_file($fileTmp, $destPath)) {
                                $videoFinal = 'uploads/videos/' . $newFileName;
                            }
                        }
                    }

                    // Representación resumen para compatibilidad
                    $firstSer = !empty($seriesList) ? reset($seriesList) : null;
                    $repsResumen = $firstSer["reps"] ?? '10';
                    $pesoResumen = $firstSer["peso"] ?? '0';

                    $stmtEj->bind_param("iisisssss", $rutina_id, $dia_id, $nombreEj, $numSeries, $repsResumen, $pesoResumen, $descanso, $videoFinal, $notasEj);
                    $stmtEj->execute();
                    $ejercicio_id = $stmtEj->insert_id;

                    // Insertar cada serie individual
                    $num = 1;
                    foreach ($seriesList as $ser) {
                        $pesoSerie = trim($ser["peso"] ?? '0');
                        $repsSerie = trim($ser["reps"] ?? '10');
                        $notaSerie = trim($ser["nota"] ?? '');

                        $stmtSer->bind_param("iiisss", $ejercicio_id, $rutina_id, $num, $pesoSerie, $repsSerie, $notaSerie);
                        $stmtSer->execute();
                        $num++;
                    }
                }
            }
            $ordenDia++;
        }

        $stmtDia->close();
        $stmtEj->close();
        $stmtSer->close();
    }
}

$conexion->close();
header("Location: ../musculatura.php");
exit();
?>
