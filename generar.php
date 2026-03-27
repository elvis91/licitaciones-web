<?php
// ============================================
// GENERADOR DE SITIOS - licitacionesgt.com
//
// Uso: php generar.php datos/28359127.php
// Resultado: genera output/nog28359127/default.php listo para subir
// ============================================

if ($argc < 2) {
    echo "Uso: php generar.php datos/NUMERO_NOG.php\n";
    echo "Ejemplo: php generar.php datos/28359127.php\n";
    exit(1);
}

$datos_file = $argv[1];
if (!file_exists($datos_file)) {
    echo "ERROR: No se encontró el archivo: $datos_file\n";
    exit(1);
}

// Extraer NOG del nombre del archivo
$nog_id = basename($datos_file, '.php');
echo "Generando sitio para NOG: $nog_id\n";

// Leer contenido de datos (sin <?php tag)
$datos_content = file_get_contents($datos_file);
$datos_content = preg_replace('/^<\?php\s*/', '', $datos_content);

// Leer template
$template_file = __DIR__ . '/template.php';
if (!file_exists($template_file)) {
    echo "ERROR: No se encontró template.php\n";
    exit(1);
}
$template_content = file_get_contents($template_file);

// El template empieza con <?php - quitarlo para combinar
$template_content = preg_replace('/^<\?php\s*/', '', $template_content);

// Leer CSS y JS
$css_content = file_get_contents(__DIR__ . '/assets/style.css');
$js_content = file_get_contents(__DIR__ . '/assets/app.js');

// En el template, reemplazar la referencia al CSS externo con inline
$template_content = str_replace(
    '<link rel="stylesheet" href="/assets/style.css">',
    '<style>' . "\n" . $css_content . "\n" . '</style>',
    $template_content
);

// Reemplazar la referencia al JS externo con inline
$template_content = str_replace(
    '<script src="/assets/app.js"></script>',
    '<script>' . "\n" . $js_content . "\n" . '</script>',
    $template_content
);

// El template usa $nog_id para paths de imágenes desde index.php
// En modo standalone, las imágenes están en ./imagenes/ directamente
$template_content = str_replace(
    '$baseDir = __DIR__ . \'/imagenes/\' . $nog_id;',
    '$baseDir = __DIR__ . \'/imagenes\';',
    $template_content
);
$template_content = str_replace(
    '$baseUrl = \'/imagenes/\' . rawurlencode($nog_id);',
    '$baseUrl = \'imagenes\';',
    $template_content
);

// Combinar: datos + template en un solo archivo
$output = "<?php\n";
$output .= "// ============================================\n";
$output .= "// SITIO NOG $nog_id - Generado automáticamente\n";
$output .= "// Fecha: " . date('Y-m-d H:i:s') . "\n";
$output .= "// ============================================\n\n";
$output .= $datos_content . "\n\n";
$output .= $template_content;

// Crear directorio de salida
$output_dir = __DIR__ . '/output/nog' . $nog_id;
if (!is_dir($output_dir)) {
    mkdir($output_dir, 0755, true);
}

$output_file = $output_dir . '/default.php';
file_put_contents($output_file, $output);

$size = round(filesize($output_file) / 1024, 1);
echo "Generado: $output_file ($size KB)\n";
echo "\n";
echo "Próximos pasos:\n";
echo "1. Crear subdominio nog{$nog_id}.licitacionesgt.com en Hostinger\n";
echo "2. Subir default.php a /domains/nog{$nog_id}.licitacionesgt.com/public_html/\n";
echo "3. Crear carpeta imagenes/ y subir fotos organizadas por fecha (YYYY-MM-DD/)\n";
echo "\n";
echo "Listo!\n";
