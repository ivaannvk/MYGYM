<?php
// Reproductor directo para enlaces de vídeo locales desde PDF y WhatsApp
$v = trim($_GET['v'] ?? '');
$nombreEj = trim($_GET['ej'] ?? 'Video Demostrativo');

// Evitar traversal de directorios y validar ruta dentro de uploads/videos/
$filename = basename($v);
$localRelPath = 'uploads/videos/' . $filename;
$fullPath = __DIR__ . '/uploads/videos/' . $filename;
$existe = (!empty($filename) && file_exists($fullPath) && is_file($fullPath));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($nombreEj); ?> - Mi Gym</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .video-player-card {
            max-width: 780px;
            margin: 30px auto;
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 10px 28px rgba(0,0,0,0.08);
            text-align: center;
        }
        .video-player-card h2 {
            color: #1e3a8a;
            margin: 0 0 15px 0;
        }
        video {
            width: 100%;
            max-height: 70vh;
            border-radius: 12px;
            background: #000;
            box-shadow: 0 6px 18px rgba(0,0,0,0.18);
        }
    </style>
</head>
<body>

<header>
    <h1>Mi Gym - Vídeo del Ejercicio</h1>
</header>

<section>
    <div class="video-player-card">
        <h2>🎥 <?php echo htmlspecialchars($nombreEj); ?></h2>

        <?php if ($existe): ?>
            <video controls playsinline autoplay preload="metadata">
                <source src="<?php echo htmlspecialchars($localRelPath); ?>">
                Tu navegador no soporta la reproducción directa de este vídeo.
            </video>
            <div style="margin-top: 18px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="<?php echo htmlspecialchars($localRelPath); ?>" download class="boton" style="background: #2563eb;">📥 Descargar Vídeo</a>
                <button type="button" onclick="window.history.back()" class="boton cancelar">⬅️ Volver</button>
            </div>
        <?php else: ?>
            <p style="color: #dc2626; padding: 25px 0; font-weight: bold;">
                ⚠️ No se ha encontrado el archivo de vídeo solicitado.
            </p>
            <button type="button" onclick="window.history.back()" class="boton cancelar">⬅️ Volver</button>
        <?php endif; ?>
    </div>
</section>

</body>
</html>
