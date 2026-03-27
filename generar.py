"""
Generador de sitios - licitacionesgt.com

Uso: python generar.py datos/28359127.php
Resultado: genera output/nog28359127/default.php listo para subir a Hostinger
"""

import sys
import os
import re
from datetime import datetime

def main():
    if len(sys.argv) < 2:
        print("Uso: python generar.py datos/NUMERO_NOG.php")
        print("Ejemplo: python generar.py datos/28359127.php")
        sys.exit(1)

    datos_file = sys.argv[1]
    if not os.path.exists(datos_file):
        print(f"ERROR: No se encontró el archivo: {datos_file}")
        sys.exit(1)

    # Extraer NOG del nombre del archivo
    nog_id = os.path.basename(datos_file).replace('.php', '')
    print(f"Generando sitio para NOG: {nog_id}")

    base_dir = os.path.dirname(os.path.abspath(__file__))

    # Leer archivos
    with open(datos_file, 'r', encoding='utf-8') as f:
        datos_content = f.read()

    template_file = os.path.join(base_dir, 'template.php')
    with open(template_file, 'r', encoding='utf-8') as f:
        template_content = f.read()

    css_file = os.path.join(base_dir, 'assets', 'style.css')
    with open(css_file, 'r', encoding='utf-8') as f:
        css_content = f.read()

    js_file = os.path.join(base_dir, 'assets', 'app.js')
    with open(js_file, 'r', encoding='utf-8') as f:
        js_content = f.read()

    # Quitar <?php del inicio de datos y template
    datos_content = re.sub(r'^<\?php\s*', '', datos_content)
    template_content = re.sub(r'^<\?php\s*', '', template_content)

    # Inline CSS (reemplazar link externo por <style>)
    template_content = template_content.replace(
        '<link rel="stylesheet" href="/assets/style.css">',
        '<style>\n' + css_content + '\n</style>'
    )

    # Inline JS (reemplazar script externo por <script>)
    template_content = template_content.replace(
        '<script src="/assets/app.js"></script>',
        '<script>\n' + js_content + '\n</script>'
    )

    # Ajustar paths de imágenes para modo standalone
    template_content = template_content.replace(
        "$baseDir = __DIR__ . '/imagenes/' . $nog_id;",
        "$baseDir = __DIR__ . '/imagenes';"
    )
    template_content = template_content.replace(
        "$baseUrl = '/imagenes/' . rawurlencode($nog_id);",
        "$baseUrl = 'imagenes';"
    )

    # Combinar en un solo archivo
    now = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    output = f"""<?php
// ============================================
// SITIO NOG {nog_id} - Generado automáticamente
// Fecha: {now}
// ============================================

{datos_content}

{template_content}"""

    # Crear directorio de salida
    output_dir = os.path.join(base_dir, 'output', f'nog{nog_id}')
    os.makedirs(output_dir, exist_ok=True)

    output_file = os.path.join(output_dir, 'default.php')
    with open(output_file, 'w', encoding='utf-8') as f:
        f.write(output)

    size_kb = round(os.path.getsize(output_file) / 1024, 1)
    print(f"Generado: {output_file} ({size_kb} KB)")
    print()
    print("Próximos pasos:")
    print(f"1. Crear subdominio nog{nog_id}.licitacionesgt.com en Hostinger")
    print(f"2. Subir default.php a /domains/nog{nog_id}.licitacionesgt.com/public_html/")
    print(f"3. Crear carpeta imagenes/ y subir fotos por fecha (YYYY-MM-DD/)")
    print()
    print("Listo!")

if __name__ == '__main__':
    main()
