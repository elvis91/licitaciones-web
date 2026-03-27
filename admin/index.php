<?php
// ============================================
// PANEL ADMIN - Gestión de contratos
// ============================================
session_start();

// Configuración - CAMBIAR EN PRODUCCIÓN
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'cambiar_en_produccion_2026');

$datos_dir = realpath(__DIR__ . '/../datos');
$imagenes_dir = realpath(__DIR__ . '/../imagenes');
$mensaje = '';
$error = '';

// Login
if (isset($_POST['login'])) {
    if ($_POST['user'] === ADMIN_USER && $_POST['pass'] === ADMIN_PASS) {
        $_SESSION['admin_auth'] = true;
    } else {
        $error = 'Credenciales incorrectas';
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$autenticado = $_SESSION['admin_auth'] ?? false;

// Procesar nuevo contrato
if ($autenticado && isset($_POST['guardar_contrato'])) {
    $nog_id = preg_replace('/[^0-9]/', '', $_POST['nog_id'] ?? '');
    $codigo_php = $_POST['codigo_php'] ?? '';

    if (empty($nog_id)) {
        $error = 'El NOG es obligatorio';
    } elseif (empty($codigo_php)) {
        $error = 'El código PHP es obligatorio';
    } else {
        // Validar que el código PHP es seguro (solo variables, no funciones peligrosas)
        $patrones_peligrosos = ['exec(', 'shell_exec(', 'system(', 'passthru(', 'eval(', 'base64_decode(', 'file_get_contents(', 'curl_', 'fopen(', 'unlink(', 'rmdir('];
        $es_seguro = true;
        foreach ($patrones_peligrosos as $patron) {
            if (stripos($codigo_php, $patron) !== false) {
                $es_seguro = false;
                $error = "Código rechazado: contiene función no permitida ($patron)";
                break;
            }
        }

        if ($es_seguro) {
            // Asegurar que empieza con <?php
            if (strpos(trim($codigo_php), '<?php') !== 0) {
                $codigo_php = "<?php\n" . $codigo_php;
            }

            $archivo_destino = $datos_dir . '/' . $nog_id . '.php';
            $existia = file_exists($archivo_destino);

            if (file_put_contents($archivo_destino, $codigo_php) !== false) {
                // Crear directorio de imágenes
                $img_dir = $imagenes_dir . '/' . $nog_id;
                if (!is_dir($img_dir)) {
                    mkdir($img_dir, 0755, true);
                }
                $mensaje = $existia
                    ? "Contrato NOG $nog_id actualizado correctamente."
                    : "Contrato NOG $nog_id creado. Sitio activo en: nog{$nog_id}.licitacionesgt.com";
            } else {
                $error = 'Error al guardar el archivo.';
            }
        }
    }
}

// Eliminar contrato
if ($autenticado && isset($_POST['eliminar_contrato'])) {
    $nog_id = preg_replace('/[^0-9]/', '', $_POST['nog_id'] ?? '');
    $archivo = $datos_dir . '/' . $nog_id . '.php';
    if (file_exists($archivo)) {
        unlink($archivo);
        $mensaje = "Contrato NOG $nog_id eliminado.";
    }
}

// Listar contratos existentes
$contratos = [];
if (is_dir($datos_dir)) {
    foreach (glob($datos_dir . '/*.php') as $archivo) {
        $nog_id = basename($archivo, '.php');
        $info = (function() use ($archivo) {
            require $archivo;
            return [
                'titulo_hero' => $titulo_hero ?? 'Sin título',
                'municipio' => $municipio ?? '',
                'monto' => $monto ?? '',
                'estatus' => $estatus ?? '',
            ];
        })();
        $info['nog_id'] = $nog_id;
        $info['fecha_archivo'] = date('d/m/Y H:i', filemtime($archivo));

        // Contar imágenes
        $img_dir = $imagenes_dir . '/' . $nog_id;
        $total_imgs = 0;
        if (is_dir($img_dir)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($img_dir));
            foreach ($iterator as $file) {
                if ($file->isFile() && in_array(strtolower($file->getExtension()), ['jpg','jpeg','png','webp','gif'])) {
                    $total_imgs++;
                }
            }
        }
        $info['total_imagenes'] = $total_imgs;

        $contratos[] = $info;
    }
}
usort($contratos, fn($a, $b) => $b['nog_id'] <=> $a['nog_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin - LicitacionesGT</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2563eb; --success: #10b981; --danger: #ef4444; --border: #e2e8f0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; color: #0f172a; }
        .topbar {
            background: #0f172a; color: white; padding: 16px 24px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .topbar h1 { font-size: 1.1rem; }
        .topbar a { color: rgba(255,255,255,0.7); text-decoration: none; font-size: 0.9rem; }
        .container { max-width: 1000px; margin: 24px auto; padding: 0 24px; }
        .card { background: white; border-radius: 12px; padding: 24px; border: 1px solid var(--border); margin-bottom: 24px; }
        h2 { font-size: 1.2rem; margin-bottom: 16px; }
        .msg { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 0.9rem; }
        .msg-ok { background: #d1fae5; color: #065f46; }
        .msg-err { background: #fee2e2; color: #991b1b; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: #475569; }
        input[type="text"], input[type="password"], textarea {
            width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px;
            font-family: inherit; font-size: 0.9rem; margin-bottom: 16px;
        }
        textarea { min-height: 300px; font-family: 'Consolas', monospace; font-size: 0.8rem; resize: vertical; }
        input:focus, textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        .btn {
            padding: 10px 20px; border: none; border-radius: 8px; font-weight: 600;
            font-size: 0.9rem; cursor: pointer; transition: all 0.2s;
        }
        .btn-primary { background: var(--primary); color: white; }
        .btn-danger { background: var(--danger); color: white; font-size: 0.8rem; padding: 6px 12px; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.85rem; }
        th { font-weight: 600; color: #475569; font-size: 0.75rem; text-transform: uppercase; }
        .badge { padding: 3px 8px; border-radius: 999px; font-size: 0.75rem; font-weight: 600; background: #d1fae5; color: #065f46; }
        .link { color: var(--primary); text-decoration: none; font-weight: 600; }
        .login-box { max-width: 400px; margin: 80px auto; }
        .help { font-size: 0.8rem; color: #64748b; margin-top: 8px; line-height: 1.5; }
        .row { display: flex; gap: 16px; }
        .row > * { flex: 1; }
    </style>
</head>
<body>

<?php if (!$autenticado): ?>
<div class="container">
    <div class="login-box card">
        <h2>Admin - LicitacionesGT</h2>
        <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post">
            <label>Usuario</label>
            <input type="text" name="user" required autofocus>
            <label>Contraseña</label>
            <input type="password" name="pass" required>
            <button type="submit" name="login" class="btn btn-primary">Ingresar</button>
        </form>
    </div>
</div>

<?php else: ?>
<div class="topbar">
    <h1>Admin - LicitacionesGT</h1>
    <div>
        <a href="https://licitacionesgt.com" target="_blank" style="margin-right: 20px;">Ver sitio</a>
        <a href="?logout=1">Cerrar sesión</a>
    </div>
</div>

<div class="container">
    <?php if ($mensaje): ?><div class="msg msg-ok"><?php echo htmlspecialchars($mensaje); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="msg msg-err"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

    <!-- NUEVO CONTRATO -->
    <div class="card">
        <h2>Agregar / Actualizar Contrato</h2>
        <form method="post">
            <div class="row">
                <div>
                    <label>Número NOG (solo números)</label>
                    <input type="text" name="nog_id" placeholder="28359127" required pattern="[0-9]+">
                </div>
            </div>

            <label>Código PHP (pegado de Claude)</label>
            <textarea name="codigo_php" placeholder="<?php
// Pega aquí el código generado por Claude con los datos del contrato...
$nog = '28359127';
$numero_contrato = '01-2026';
// ..."></textarea>

            <p class="help">
                Pega el código PHP completo generado por Claude al extraer el contrato PDF.
                Debe incluir todas las variables ($nog, $titulo_hero, $renglones_detallados, etc.).
                El sitio estará activo inmediatamente en <strong>nog[NUMERO].licitacionesgt.com</strong>
            </p>

            <button type="submit" name="guardar_contrato" class="btn btn-primary">Guardar contrato</button>
        </form>
    </div>

    <!-- CONTRATOS EXISTENTES -->
    <div class="card">
        <h2>Contratos publicados (<?php echo count($contratos); ?>)</h2>
        <?php if (!empty($contratos)): ?>
        <table>
            <thead>
                <tr>
                    <th>NOG</th>
                    <th>Proyecto</th>
                    <th>Municipio</th>
                    <th>Monto</th>
                    <th>Fotos</th>
                    <th>Modificado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contratos as $c): ?>
                <tr>
                    <td><a class="link" href="https://nog<?php echo $c['nog_id']; ?>.licitacionesgt.com" target="_blank"><?php echo $c['nog_id']; ?></a></td>
                    <td><?php echo htmlspecialchars($c['titulo_hero']); ?></td>
                    <td><?php echo htmlspecialchars($c['municipio']); ?></td>
                    <td><?php echo htmlspecialchars($c['monto']); ?></td>
                    <td><?php echo $c['total_imagenes']; ?></td>
                    <td><?php echo $c['fecha_archivo']; ?></td>
                    <td>
                        <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar NOG <?php echo $c['nog_id']; ?>?')">
                            <input type="hidden" name="nog_id" value="<?php echo $c['nog_id']; ?>">
                            <button type="submit" name="eliminar_contrato" class="btn btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color: #64748b; text-align: center; padding: 24px;">No hay contratos publicados.</p>
        <?php endif; ?>
    </div>

    <!-- INSTRUCCIONES RÁPIDAS -->
    <div class="card">
        <h2>Cómo agregar un nuevo contrato</h2>
        <ol style="padding-left: 20px; font-size: 0.9rem; line-height: 2;">
            <li>Sube el PDF del contrato a Claude con el prompt de extracción</li>
            <li>Copia todo el código PHP que Claude genera</li>
            <li>Ingresa el NOG y pega el código arriba</li>
            <li>Click en "Guardar contrato" — el sitio se activa al instante</li>
            <li>Para fotos: sube imágenes por FTP/File Manager a <code>/imagenes/[NOG]/[YYYY-MM-DD]/</code></li>
        </ol>
    </div>
</div>
<?php endif; ?>

</body>
</html>
