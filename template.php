<?php
// ============================================
// TEMPLATE DE PROYECTO - licitacionesgt.com
// Las variables ($nog, $titulo_hero, etc.) vienen
// precargadas desde /datos/{nog_id}.php via index.php
// ============================================

// Ajustar path de imágenes al NOG dinámico
$baseDir = __DIR__ . '/imagenes/' . $nog_id;
$baseUrl = '/imagenes/' . rawurlencode($nog_id);

// =========================
// FUNCIÓN HELPER PARA PARSEAR MONTOS GUATEMALTECOS
// =========================
function parsearMontoGT($monto) {
    if (empty($monto)) return 0.0;
    $limpio = preg_replace('/^Q\.?\s*/', '', trim($monto));
    $limpio = str_replace(',', '', $limpio);
    return (float) $limpio;
}

function formatearMontoGT($monto) {
    $numero = is_numeric($monto) ? $monto : parsearMontoGT($monto);
    return 'Q.' . number_format($numero, 2, '.', ',');
}

// =========================
// CALCULAR TOTALES POR CATEGORÍA
// =========================
$totales_categoria = [];
$monto_total_num = parsearMontoGT($monto_total);

foreach ($renglones_detallados as $rd) {
    $categoria = $rd['categoria'];
    $subtotal_num = parsearMontoGT($rd['subtotal']);
    if (!isset($totales_categoria[$categoria])) {
        $totales_categoria[$categoria] = 0;
    }
    $totales_categoria[$categoria] += $subtotal_num;
}

$categorias_json = [];
foreach ($totales_categoria as $cat => $total) {
    $porcentaje = $monto_total_num > 0 ? ($total / $monto_total_num) * 100 : 0;
    $categorias_json[] = [
        'categoria' => $cat,
        'monto' => $total,
        'porcentaje' => round($porcentaje, 1)
    ];
}

usort($categorias_json, function($a, $b) {
    return $b['monto'] <=> $a['monto'];
});

$monto_maximo = $categorias_json[0]['monto'] ?? 1;
foreach ($categorias_json as &$cat) {
    $cat['barra_porcentaje'] = round(($cat['monto'] / $monto_maximo) * 100, 1);
}
unset($cat);

// =========================
// CALCULAR FINANCIAMIENTO
// =========================
$financiamiento_data = [
    ['entidad' => 'Consejo Departamental', 'monto' => parsearMontoGT($aporte_consejo_departamental)],
    ['entidad' => 'Municipalidad', 'monto' => parsearMontoGT($aporte_municipal)],
    ['entidad' => 'Comunidad', 'monto' => parsearMontoGT($aporte_comunidad)],
];

$financiamiento_filtrado = $financiamiento_data;
$total_financiamiento = array_sum(array_column($financiamiento_filtrado, 'monto'));
foreach ($financiamiento_filtrado as &$f) {
    $f['porcentaje'] = $total_financiamiento > 0 ? round(($f['monto'] / $total_financiamiento) * 100, 1) : 0;
}
unset($f);

usort($financiamiento_filtrado, function($a, $b) {
    return $b['monto'] <=> $a['monto'];
});

// =========================
// CARGA DE GALERÍAS
// =========================
$galerias = [];
$ext_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'm4v'];
$ext_video = ['mp4', 'mov', 'webm', 'm4v'];

if (is_dir($baseDir)) {
    $carpetas = scandir($baseDir);
    foreach ($carpetas as $carpeta) {
        if ($carpeta === '.' || $carpeta === '..') continue;
        $rutaGaleria = $baseDir . '/' . $carpeta;
        if (!is_dir($rutaGaleria)) continue;

        $files = scandir($rutaGaleria);
        $imagenesGaleria = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $rutaArchivo = $rutaGaleria . '/' . $file;
            if (!is_file($rutaArchivo)) continue;
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, $ext_permitidas, true)) continue;

            $imagenesGaleria[] = [
                'nombre' => $file,
                'url' => $baseUrl . '/' . rawurlencode($carpeta) . '/' . rawurlencode($file),
                'mtime' => filemtime($rutaArchivo),
                'tipo' => in_array($ext, $ext_video, true) ? 'video' : 'imagen',
            ];
        }

        if (empty($imagenesGaleria)) continue;

        usort($imagenesGaleria, function ($a, $b) {
            return $b['mtime'] <=> $a['mtime'];
        });

        $descripcion_archivo = $rutaGaleria . '/descripcion.txt';
        $descripcion_reporte = file_exists($descripcion_archivo)
            ? trim(file_get_contents($descripcion_archivo))
            : 'Registro fotográfico del avance de obra';

        $fecha_legible = $carpeta;
        $dt = DateTime::createFromFormat('Y-m-d', $carpeta);
        if ($dt !== false) {
            $fecha_legible = $dt->format('d/m/Y');
        }

        $galerias[] = [
            'id' => preg_replace('/[^a-zA-Z0-9_-]/', '-', $carpeta),
            'carpeta' => $carpeta,
            'fecha_obj' => $dt ?: null,
            'fecha' => $fecha_legible,
            'descripcion' => $descripcion_reporte,
            'imagenes' => $imagenesGaleria,
        ];
    }

    usort($galerias, function ($a, $b) {
        if ($a['fecha_obj'] && $b['fecha_obj']) {
            return $b['fecha_obj'] <=> $a['fecha_obj'];
        }
        return ($b['imagenes'][0]['mtime'] ?? 0) <=> ($a['imagenes'][0]['mtime'] ?? 0);
    });
}

$total_publicaciones = count($galerias);
$total_fotos = array_sum(array_map(function($g) { return count($g['imagenes']); }, $galerias));

$hoy = new DateTime();
$fecha_inicio_dt = new DateTime($fecha_inicio);
$fecha_fin_dt = new DateTime($fecha_fin);
$dias_totales = $fecha_inicio_dt->diff($fecha_fin_dt)->days;
$dias_transcurridos = max(0, min($fecha_inicio_dt->diff($hoy)->days, $dias_totales));
$porcentaje_tiempo = $dias_totales > 0 ? round(($dias_transcurridos / $dias_totales) * 100, 1) : 0;

$ultima_actualizacion = null;
if (!empty($galerias)) {
    $ultima_fecha = reset($galerias)['fecha_obj'];
    if ($ultima_fecha) {
        $ultima_actualizacion = $hoy->diff($ultima_fecha)->days;
    }
}

$lightboxData = [];
foreach ($galerias as $g) {
    $lightboxData[] = array_map(function ($img) { return $img['url']; }, $g['imagenes']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Proyecto NOG <?php echo htmlspecialchars($nog); ?> - Seguimiento de Obra</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="navbar-inner">
    <div class="brand">
      <div class="brand-icon">&#x1F3D7;&#xFE0F;</div>
      <div class="brand-text">
        <h1>NOG <?php echo htmlspecialchars($nog); ?></h1>
        <p><?php echo htmlspecialchars($municipio); ?></p>
      </div>
    </div>
    <div class="nav-links">
      <a href="#timeline">Timeline</a>
      <a href="#ubicacion">Ubicación</a>
      <a href="#galerias">Galerías</a>
      <a href="#financiero">Financiero</a>
      <a href="#renglones">Renglones</a>
      <a href="#info">Información</a>
    </div>
    <div class="nav-badge">
      <span>&#x25CF;</span>
      <span><?php echo htmlspecialchars($estatus); ?></span>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <div class="hero-badge">&#x1F4CB; Contrato <?php echo htmlspecialchars($numero_contrato); ?></div>
    <div class="hero-content">
      <h2 class="hero-title"><?php echo htmlspecialchars($titulo_hero); ?></h2>
      <p class="hero-subtitle"><?php echo htmlspecialchars($ubicacion); ?></p>
      <div class="hero-meta">
        <span class="hero-meta-item">&#x1F477; <strong><?php echo htmlspecialchars($empresa); ?></strong></span>
        <span class="hero-meta-item">&#x1F4B0; <strong><?php echo htmlspecialchars($monto); ?></strong></span>
        <span class="hero-meta-item">&#x23F1;&#xFE0F; <strong><?php echo htmlspecialchars($plazo); ?></strong></span>
      </div>
    </div>
    <div class="hero-stats">
      <div class="stat-box"><span class="stat-value"><?php echo $total_publicaciones; ?></span><span class="stat-label">Reportes</span></div>
      <div class="stat-box"><span class="stat-value"><?php echo $total_fotos; ?></span><span class="stat-label">Fotografías</span></div>
      <div class="stat-box"><span class="stat-value"><?php echo $dias_transcurridos; ?></span><span class="stat-label">Días transcurridos</span></div>
      <div class="stat-box"><span class="stat-value"><?php echo $porcentaje_tiempo; ?>%</span><span class="stat-label">Tiempo del proyecto</span></div>
      <?php if ($ultima_actualizacion !== null): ?>
      <div class="stat-box"><span class="stat-value"><?php echo $ultima_actualizacion; ?>d</span><span class="stat-label">Última actualización</span></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- MAIN -->
<main class="main">

  <!-- TIMELINE -->
  <section id="timeline" class="card">
    <div class="section-header">
      <span class="section-icon">&#x1F4CA;</span>
      <h3 class="section-title">Línea de Tiempo del Proyecto</h3>
      <p class="section-subtitle">Visualización del progreso y publicaciones realizadas</p>
    </div>
    <div class="timeline-container">
      <div class="timeline-bar-wrapper">
        <div class="timeline-bar">
          <div class="timeline-progress" style="width: 0%"></div>
        </div>
        <div class="timeline-point" style="left: 0%">
          <div class="timeline-tooltip">Inicio: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?></div>
        </div>
        <?php foreach ($galerias as $gIndex => $gal): ?>
          <?php if ($gal['fecha_obj']): ?>
            <?php
              $dias_desde_inicio = $fecha_inicio_dt->diff($gal['fecha_obj'])->days;
              $posicion = $dias_totales > 0 ? min(100, ($dias_desde_inicio / $dias_totales) * 100) : 0;
              $total_fotos_pub = count($gal['imagenes']);
            ?>
            <div class="timeline-point has-photos" style="left: <?php echo $posicion; ?>%" data-galeria="<?php echo $gIndex; ?>">
              <div class="timeline-tooltip"><?php echo htmlspecialchars($gal['fecha']); ?><br><?php echo $total_fotos_pub; ?> foto<?php echo $total_fotos_pub > 1 ? 's' : ''; ?></div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
        <div class="timeline-point" style="left: <?php echo $porcentaje_tiempo; ?>%; border-color: #f59e0b; background: #f59e0b;">
          <div class="timeline-tooltip">Hoy: <?php echo date('d/m/Y'); ?></div>
        </div>
        <div class="timeline-point" style="left: 100%">
          <div class="timeline-tooltip">Fin: <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></div>
        </div>
      </div>
      <div class="timeline-labels">
        <span><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?></span>
        <span>Hoy (Día <?php echo $dias_transcurridos; ?> de <?php echo $dias_totales; ?>)</span>
        <span><?php echo date('d/m/Y', strtotime($fecha_fin)); ?></span>
      </div>
      <div class="timeline-info">
        &#x23F1;&#xFE0F; <strong>Plazo contractual:</strong> <?php echo htmlspecialchars($plazo); ?> desde el <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?>.
        Fecha estimada de terminación: <strong><?php echo date('d/m/Y', strtotime($fecha_fin)); ?></strong>
      </div>
    </div>
  </section>

  <!-- MAPA -->
  <section id="ubicacion" class="card">
    <div class="section-header">
      <span class="section-icon">&#x1F4CD;</span>
      <h3 class="section-title">Ubicación del Proyecto</h3>
      <p class="section-subtitle"><?php echo htmlspecialchars($ubicacion); ?></p>
    </div>
    <div id="map"></div>
    <div class="map-disclaimer">
      &#x26A0;&#xFE0F; <strong>Nota:</strong> La ubicación mostrada es aproximada. El proyecto se ejecuta en <?php echo htmlspecialchars($ubicacion); ?>.
    </div>
  </section>

  <!-- GALERÍAS -->
  <section id="galerias">
    <div class="card" style="padding-bottom: 16px;">
      <div class="section-header">
        <span class="section-icon">&#x1F4F8;</span>
        <h3 class="section-title">Galería de Avances</h3>
        <p class="section-subtitle">Documentación fotográfica del progreso de la obra</p>
      </div>
      <?php if (!empty($galerias)): ?>
      <div class="gallery-controls">
        <div class="gallery-info">
          Mostrando <strong><span id="countShowing">10</span></strong> de <strong><?php echo $total_publicaciones; ?></strong> publicaciones
        </div>
        <div class="gallery-filter">
          <label for="filterSelect">&#x1F4C5; Filtrar:</label>
          <select id="filterSelect" class="filter-select">
            <option value="10">Últimas 10</option>
            <option value="last-month">Último mes</option>
            <option value="last-3-months">Últimos 3 meses</option>
            <option value="last-6-months">Últimos 6 meses</option>
            <option value="year-2025">Todo 2025</option>
            <option value="year-2024">Todo 2024</option>
            <option value="all">Todas las publicaciones</option>
          </select>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($galerias)): ?>
      <div class="timeline-galerias" id="galeriasContainer">
        <?php foreach ($galerias as $gIndex => $gal): ?>
          <?php
            $primera = $gal['imagenes'][0];
            $total = count($gal['imagenes']);
            $is_even = $gIndex % 2 === 0;
            $data_date = $gal['fecha_obj'] ? $gal['fecha_obj']->format('Y-m-d') : '';
          ?>
          <div class="timeline-galeria-item galeria-item" data-index="<?php echo $gIndex; ?>" data-date="<?php echo $data_date; ?>" style="display: <?php echo $gIndex < 10 ? 'block' : 'none'; ?>">
            <div class="timeline-dot-vertical"></div>
            <article class="galeria-card <?php echo $is_even ? 'card-left' : 'card-right'; ?>">
              <div class="galeria-preview" data-galeria="<?php echo $gIndex; ?>" data-index="0">
                <?php if (($primera['tipo'] ?? 'imagen') === 'video'): ?>
                <video src="<?php echo htmlspecialchars($primera['url']); ?>#t=0.1" muted preload="metadata" playsinline style="width:100%;height:100%;object-fit:cover;display:block;"></video>
                <?php else: ?>
                <img src="<?php echo htmlspecialchars($primera['url']); ?>" alt="Reporte <?php echo htmlspecialchars($gal['fecha']); ?>" loading="lazy">
                <?php endif; ?>
                <span class="galeria-count"><?php echo (($primera['tipo'] ?? 'imagen') === 'video') ? '&#x1F3AC;' : '&#x1F4F7;'; ?> <?php echo $total; ?></span>
              </div>
              <div class="galeria-body">
                <span class="galeria-date">&#x1F4C5; <?php echo htmlspecialchars($gal['fecha']); ?></span>
                <h4 class="galeria-title">Reporte de Avance</h4>
                <p class="galeria-desc"><?php echo htmlspecialchars($gal['descripcion']); ?></p>
                <?php if ($total > 1): ?>
                <div class="galeria-thumbs">
                  <?php foreach (array_slice($gal['imagenes'], 1, 5) as $imgIndex => $img): ?>
                    <div class="thumb" data-galeria="<?php echo $gIndex; ?>" data-index="<?php echo $imgIndex + 1; ?>"<?php if (($img['tipo'] ?? 'imagen') === 'video') echo ' style="position:relative;"'; ?>>
                      <?php if (($img['tipo'] ?? 'imagen') === 'video'): ?>
                      <video src="<?php echo htmlspecialchars($img['url']); ?>#t=0.1" muted preload="metadata" playsinline style="width:100%;height:100%;object-fit:cover;display:block;"></video>
                      <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.35);color:#fff;font-size:1.4rem;pointer-events:none;">&#x25B6;</span>
                      <?php else: ?>
                      <img src="<?php echo htmlspecialchars($img['url']); ?>" alt="Miniatura" loading="lazy">
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                  <?php if ($total > 6): ?>
                    <div class="thumb thumb-more" data-galeria="<?php echo $gIndex; ?>" data-index="6">+<?php echo $total - 6; ?></div>
                  <?php endif; ?>
                </div>
                <?php endif; ?>
                <button class="btn btn-primary" data-galeria="<?php echo $gIndex; ?>" data-index="0">Ver galería completa &rarr;</button>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="load-more-container" id="loadMoreContainer">
        <button class="btn btn-primary btn-load-more" id="btnLoadMore">Cargar 10 más &darr;</button>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-icon">&#x1F4F7;</div>
        <h4 class="empty-title">Aún no hay reportes publicados</h4>
        <p class="empty-text">Los reportes fotográficos del avance de obra se publicarán próximamente.</p>
      </div>
    <?php endif; ?>
  </section>

  <!-- RESUMEN FINANCIERO -->
  <section id="financiero" class="card" style="margin-top: 32px;">
    <div class="section-header">
      <span class="section-icon">&#x1F4B0;</span>
      <h3 class="section-title">Resumen Financiero</h3>
      <p class="section-subtitle">Distribución del presupuesto y fuentes de financiamiento</p>
    </div>
    <div class="financial-summary">
      <div class="summary-card">
        <div class="summary-card-header">
          <div class="summary-icon primary">&#x1F4CA;</div>
          <div><div class="summary-label">Monto Total Adjudicado</div><div class="summary-amount"><?php echo htmlspecialchars($monto_total); ?></div></div>
        </div>
      </div>
      <div class="summary-card">
        <div class="summary-card-header">
          <div class="summary-icon success">&#x1F4B5;</div>
          <div><div class="summary-label">Anticipo (<?php echo $anticipo_porcentaje; ?>)</div><div class="summary-amount"><?php echo htmlspecialchars($anticipo_monto); ?></div></div>
        </div>
      </div>
      <div class="summary-card">
        <div class="summary-card-header">
          <div class="summary-icon warning">&#x1F4CB;</div>
          <div><div class="summary-label">Renglones de Trabajo</div><div class="summary-amount" style="font-size: 2.5rem;"><?php echo count($renglones_detallados); ?></div></div>
        </div>
      </div>
    </div>

    <!-- Financiamiento -->
    <div style="margin-top: 32px; padding-top: 32px; border-top: 2px solid #e5e7eb;">
      <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 20px;">&#x1F3DB;&#xFE0F; Fuentes de Financiamiento</h4>
      <div class="financing-chart">
        <div class="chart-visual">
          <?php
          $entidades_con_aporte = array_filter($financiamiento_filtrado, function($f) { return $f['monto'] > 0; });
          $num_fuentes = count($entidades_con_aporte);
          ?>
          <?php if ($num_fuentes === 1): ?>
            <?php $fuente_unica = reset($entidades_con_aporte); ?>
            <div style="width: 220px; height: 220px; border-radius: 50%; background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 24px rgba(37, 99, 235, 0.2);">
              <div style="width: 140px; height: 140px; background: white; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--primary);">100%</div>
                <div style="font-size: 0.7rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; margin-top: 4px; text-align: center; padding: 0 10px;"><?php echo htmlspecialchars($fuente_unica['entidad']); ?></div>
              </div>
            </div>
          <?php else: ?>
            <div style="width: 220px; height: 220px; border-radius: 50%; background: conic-gradient(
              <?php
              $angle = 0;
              $colors = ['#2563eb', '#10b981', '#f59e0b', '#0ea5e9'];
              $i = 0;
              foreach ($entidades_con_aporte as $f) {
                  $next_angle = $angle + ($f['porcentaje'] * 3.6);
                  echo $colors[$i % 4] . ' ' . $angle . 'deg ' . $next_angle . 'deg';
                  $angle = $next_angle;
                  $i++;
                  if ($i < count($entidades_con_aporte)) echo ', ';
              }
              ?>
            ); display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 24px rgba(37, 99, 235, 0.2);">
              <div style="width: 140px; height: 140px; background: white; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; box-shadow: inset 0 2px 8px rgba(15, 23, 42, 0.1);">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--primary);"><?php echo $num_fuentes; ?></div>
                <div style="font-size: 0.7rem; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; margin-top: 4px;">Fuentes</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
        <div class="chart-legend">
          <?php
          $legend_colors = ['primary', 'success', 'warning', 'accent'];
          foreach ($financiamiento_filtrado as $i => $f):
          ?>
          <div class="legend-item">
            <div class="legend-color <?php echo $legend_colors[$i % 4]; ?>"></div>
            <div class="legend-info">
              <div class="legend-name"><?php echo htmlspecialchars($f['entidad']); ?></div>
              <div><span class="legend-value">Q.<?php echo number_format($f['monto'], 2); ?></span><span class="legend-percentage">(<?php echo $f['porcentaje']; ?>%)</span></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Categorías -->
    <div class="category-distribution">
      <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 16px;">&#x1F4C8; Distribución por Categoría de Trabajo</h4>
      <?php foreach ($categorias_json as $cat): ?>
      <div class="category-item">
        <div class="category-header">
          <span class="category-name"><?php echo htmlspecialchars($cat['categoria']); ?></span>
          <span class="category-amount">Q.<?php echo number_format($cat['monto'], 2); ?></span>
          <span class="category-percentage"><?php echo $cat['porcentaje']; ?>%</span>
        </div>
        <div class="category-bar">
          <div class="category-bar-fill" style="width: 0%" data-width="<?php echo $cat['barra_porcentaje']; ?>%" data-real-percentage="<?php echo $cat['porcentaje']; ?>%"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <div style="margin-top: 12px; padding: 12px; background: #f1f5f9; border-radius: 8px; font-size: 0.8rem; color: var(--text-secondary);">
        &#x1F4A1; <strong>Nota:</strong> Las barras son proporcionales entre categorías para comparación visual. Los porcentajes representan el % real del presupuesto total.
      </div>
    </div>
  </section>

  <!-- RENGLONES -->
  <?php if (!empty($renglones)): ?>
  <section id="renglones" class="card">
    <div class="section-header">
      <span class="section-icon">&#x1F4CB;</span>
      <h3 class="section-title">Renglones del Proyecto</h3>
      <p class="section-subtitle">Click en cada renglón para ver detalles financieros &#x2022; <?php echo count($renglones_detallados); ?> renglones</p>
    </div>
    <div class="renglones-grid" id="renglonesGrid">
      <?php foreach ($renglones_detallados as $index => $rd): ?>
        <div class="renglon-item expandible renglon-row" data-renglon-index="<?php echo $index; ?>" style="<?php echo $index >= 40 ? 'display: none;' : ''; ?>">
          <div class="renglon-num"><?php echo $rd['renglon']; ?></div>
          <div class="renglon-text"><?php echo htmlspecialchars($rd['descripcion']); ?></div>
          <div class="renglon-cantidad"><?php echo htmlspecialchars($rd['cantidad']); ?> <?php echo htmlspecialchars($rd['unidad']); ?></div>
        </div>
        <div class="renglon-details renglon-row" data-details-index="<?php echo $index; ?>" style="<?php echo $index >= 40 ? 'display: none;' : ''; ?>">
          <div class="renglon-details-inner">
            <div class="renglon-category-badge">&#x1F3F7;&#xFE0F; <?php echo htmlspecialchars($rd['categoria']); ?></div>
            <div class="renglon-meta">
              <div class="renglon-meta-item"><div class="renglon-meta-label">Precio Unitario</div><div class="renglon-meta-value"><?php echo formatearMontoGT($rd['precio_unitario']); ?></div></div>
              <div class="renglon-meta-item"><div class="renglon-meta-label">Cantidad</div><div class="renglon-meta-value"><?php echo htmlspecialchars($rd['cantidad']); ?> <?php echo htmlspecialchars($rd['unidad']); ?></div></div>
              <div class="renglon-meta-item"><div class="renglon-meta-label">Subtotal</div><div class="renglon-meta-value precio"><?php echo formatearMontoGT($rd['subtotal']); ?></div></div>
              <div class="renglon-meta-item">
                <div class="renglon-meta-label">% del Presupuesto</div>
                <div class="renglon-meta-value">
                  <?php
                    $subtotal_num = parsearMontoGT($rd['subtotal']);
                    $porcentaje_renglon = $monto_total_num > 0 ? ($subtotal_num / $monto_total_num) * 100 : 0;
                    echo number_format($porcentaje_renglon, 2);
                  ?>%
                </div>
              </div>
            </div>
            <div class="renglon-progress-bar">
              <div class="renglon-progress-fill" style="width: 0%" data-width="<?php echo number_format($porcentaje_renglon, 2); ?>%"></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (count($renglones_detallados) > 40): ?>
    <div class="renglones-pagination">
      <div class="renglones-showing">Mostrando <strong><span id="renglonesShowing">40</span></strong> de <strong><?php echo count($renglones_detallados); ?></strong> renglones</div>
      <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
        <button class="btn btn-primary btn-load-renglones" id="btnLoadRenglones">Cargar 40 más &darr;</button>
        <button class="btn btn-primary" id="btnShowAllRenglones" style="background: linear-gradient(135deg, var(--success), #059669);">Mostrar todos</button>
      </div>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- INFORMACIÓN -->
  <section id="info" class="card">
    <div class="section-header">
      <span class="section-icon">&#x1F4C4;</span>
      <h3 class="section-title">Información del Contrato</h3>
      <p class="section-subtitle">Detalles oficiales según contrato <?php echo htmlspecialchars($numero_contrato); ?></p>
    </div>
    <div class="info-grid">
      <div class="info-item"><div class="info-label">Número de Contrato</div><div class="info-value"><?php echo htmlspecialchars($numero_contrato); ?></div></div>
      <div class="info-item"><div class="info-label">NOG</div><div class="info-value"><?php echo htmlspecialchars($nog); ?></div></div>
      <div class="info-item"><div class="info-label">Contratista</div><div class="info-value"><?php echo htmlspecialchars($contratista); ?></div></div>
      <div class="info-item"><div class="info-label">Empresa</div><div class="info-value"><?php echo htmlspecialchars($empresa); ?></div></div>
      <div class="info-item"><div class="info-label">Monto Adjudicado</div><div class="info-value"><?php echo htmlspecialchars($monto); ?></div></div>
      <div class="info-item"><div class="info-label">Plazo de Ejecución</div><div class="info-value"><?php echo htmlspecialchars($plazo); ?></div></div>
      <div class="info-item"><div class="info-label">Fecha de Firma</div><div class="info-value"><?php echo date('d/m/Y', strtotime($fecha_firma)); ?></div></div>
      <div class="info-item"><div class="info-label">Fecha Estimada Término</div><div class="info-value"><?php echo date('d/m/Y', strtotime($fecha_fin)); ?></div></div>
      <div class="info-item"><div class="info-label">Entidad Contratante</div><div class="info-value"><?php echo htmlspecialchars($entidad); ?></div></div>
      <div class="info-item"><div class="info-label">Ubicación</div><div class="info-value"><?php echo htmlspecialchars($ubicacion); ?></div></div>
      <div class="info-item"><div class="info-label">Estado</div><div class="info-value"><?php echo htmlspecialchars($estatus); ?></div></div>
      <div class="info-item"><div class="info-label">Descripción</div><div class="info-value"><?php echo htmlspecialchars($descripcion); ?></div></div>
    </div>
  </section>
</main>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div>
        <h4 class="footer-title">Proyecto NOG <?php echo htmlspecialchars($nog); ?></h4>
        <p class="footer-text">Sistema de seguimiento y transparencia para proyectos de infraestructura pública.<br><strong><?php echo htmlspecialchars($entidad); ?></strong></p>
      </div>
      <div>
        <h4 class="footer-title">Información del Proyecto</h4>
        <p class="footer-text">&#x1F4CB; Contrato: <?php echo htmlspecialchars($numero_contrato); ?><br>&#x1F477; <?php echo htmlspecialchars($empresa); ?><br>&#x1F4B0; <?php echo htmlspecialchars($monto); ?></p>
      </div>
      <div class="footer-dev">
        <h4 class="footer-title">Desarrollo Web</h4>
        <p class="footer-text">
          <strong>Elvis Saul Arévalo García</strong><br>
          Ing. en Sistemas y Computación<br>
          &#x1F4E7; <a href="mailto:elvis@tecnosis.org" style="color: rgba(255,255,255,0.8);">elvis@tecnosis.org</a><br>
          &#x1F4AC; <a href="https://wa.me/50240126957" target="_blank" rel="noopener" style="color: rgba(255,255,255,0.8);">+502 4012-6957</a><br>
          &#x1F310; <a href="https://tecnosis.org/" target="_blank" rel="noopener" style="color: rgba(255,255,255,0.8);">tecnosis.org</a>
        </p>
        <div class="dev-badge"><span style="font-size: 1.2rem;">&#x1F4BB;</span><span style="font-size: 0.85rem; font-weight: 600;">Desarrollo Profesional</span></div>
      </div>
    </div>
    <div class="footer-bottom">
      &copy; <?php echo date('Y'); ?> Proyecto NOG <?php echo htmlspecialchars($nog); ?>. Información de carácter público.
      | Desarrollado por <a href="https://tecnosis.org/" target="_blank" rel="noopener" style="color: rgba(255,255,255,0.8); text-decoration: underline;">Elvis Arévalo - Tecnosis</a>
    </div>
  </div>
</footer>

<!-- LIGHTBOX -->
<div id="lightbox" class="lightbox">
  <button class="lightbox-close" type="button" aria-label="Cerrar">&times;</button>
  <div class="lightbox-content">
    <img id="lightboxImage" class="lightbox-image" src="" alt="Imagen ampliada">
    <video id="lightboxVideo" class="lightbox-image" controls playsinline style="display:none;"></video>
    <div class="lightbox-thumbs" id="lightboxThumbs"></div>
  </div>
  <div class="lightbox-controls">
    <button class="lightbox-btn" id="btnPrev" aria-label="Anterior">&lsaquo;</button>
    <button class="lightbox-btn" id="btnNext" aria-label="Siguiente">&rsaquo;</button>
  </div>
  <div class="lightbox-info" id="lightboxInfo"></div>
</div>

<button class="scroll-top" id="scrollTop" aria-label="Volver arriba">&uarr;</button>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="/assets/app.js"></script>
<script>
  // Inicializar con datos del proyecto
  initApp({
    galerias: <?php echo json_encode($lightboxData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>,
    totalRenglones: <?php echo count($renglones_detallados); ?>,
    totalGalerias: <?php echo $total_publicaciones; ?>,
    lat: <?php echo $lat; ?>,
    lng: <?php echo $lng; ?>,
    nog: <?php echo json_encode($nog); ?>,
    ubicacion: <?php echo json_encode($ubicacion); ?>,
    porcentajeTiempo: <?php echo $porcentaje_tiempo; ?>
  });
</script>
</body>
</html>
