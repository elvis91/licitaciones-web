><?php
// Landing page - lista todos los proyectos disponibles
$datos_dir = __DIR__ . '/datos';
$proyectos = [];

if (is_dir($datos_dir)) {
    foreach (glob($datos_dir . '/*.php') as $archivo) {
        $nog_id = basename($archivo, '.php');

        // Cargar variables del proyecto en scope aislado
        $proyecto_data = (function() use ($archivo) {
            require $archivo;
            return [
                'nog' => $nog ?? '',
                'titulo_hero' => $titulo_hero ?? '',
                'municipio' => $municipio ?? '',
                'departamento' => $departamento ?? '',
                'empresa' => $empresa ?? '',
                'monto' => $monto ?? '',
                'estatus' => $estatus ?? '',
                'fecha_inicio' => $fecha_inicio ?? '',
                'fecha_fin' => $fecha_fin ?? '',
            ];
        })();

        $proyecto_data['nog_id'] = $nog_id;
        $proyectos[] = $proyecto_data;
    }
}

// Ordenar por NOG descendente
usort($proyectos, function($a, $b) {
    return $b['nog_id'] <=> $a['nog_id'];
});
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>LicitacionesGT - Seguimiento de Obras Públicas</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #7c3aed;
            --bg-main: #0f172a;
            --text-secondary: #64748b;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        .hero {
            background: linear-gradient(135deg, #1e3a8a 0%, #312e81 100%);
            padding: 60px 24px;
            color: white;
            text-align: center;
        }
        .hero h1 {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 900;
            margin-bottom: 12px;
        }
        .hero p { opacity: 0.9; font-size: 1.1rem; max-width: 600px; margin: 0 auto; }
        .stats-bar {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin-top: 32px;
            flex-wrap: wrap;
        }
        .stat { text-align: center; }
        .stat-num { font-size: 2.5rem; font-weight: 800; }
        .stat-label { font-size: 0.85rem; opacity: 0.8; }
        .container { max-width: 1200px; margin: -30px auto 60px; padding: 0 24px; position: relative; z-index: 2; }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 20px;
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 12px rgba(15,23,42,0.06);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(15,23,42,0.12);
            border-color: var(--primary);
        }
        .card-nog {
            display: inline-block;
            padding: 4px 12px;
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            color: #1e40af;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 12px;
        }
        .card h3 { font-size: 1.1rem; font-weight: 700; margin-bottom: 8px; line-height: 1.3; }
        .card-meta { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 4px; }
        .card-monto { font-size: 1.2rem; font-weight: 800; color: var(--primary); margin-top: 12px; }
        .card-status {
            display: inline-block;
            padding: 4px 10px;
            background: #d1fae5;
            color: #065f46;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 8px;
        }
        .empty { text-align: center; padding: 60px; color: var(--text-secondary); }
        .footer {
            background: var(--bg-main);
            color: white;
            padding: 32px 24px;
            text-align: center;
            font-size: 0.85rem;
            opacity: 0.7;
        }
    </style>
</head>
<body>
    <section class="hero">
        <h1>LicitacionesGT</h1>
        <p>Plataforma de seguimiento y transparencia de obras públicas de Guatemala</p>
        <div class="stats-bar">
            <div class="stat">
                <div class="stat-num"><?php echo count($proyectos); ?></div>
                <div class="stat-label">Proyectos publicados</div>
            </div>
        </div>
    </section>

    <div class="container">
        <?php if (!empty($proyectos)): ?>
        <div class="grid">
            <?php foreach ($proyectos as $p): ?>
            <a class="card" href="https://nog<?php echo htmlspecialchars($p['nog_id']); ?>.licitacionesgt.com">
                <span class="card-nog">NOG <?php echo htmlspecialchars($p['nog']); ?></span>
                <h3><?php echo htmlspecialchars($p['titulo_hero']); ?></h3>
                <div class="card-meta"><?php echo htmlspecialchars($p['municipio']); ?>, <?php echo htmlspecialchars($p['departamento']); ?></div>
                <div class="card-meta"><?php echo htmlspecialchars($p['empresa']); ?></div>
                <div class="card-monto"><?php echo htmlspecialchars($p['monto']); ?></div>
                <?php if (!empty($p['estatus'])): ?>
                <span class="card-status"><?php echo htmlspecialchars($p['estatus']); ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty">
            <p>No hay proyectos publicados aún.</p>
        </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        &copy; <?php echo date('Y'); ?> LicitacionesGT - Desarrollado por Elvis Arévalo - Tecnosis
    </footer>
</body>
</html>
