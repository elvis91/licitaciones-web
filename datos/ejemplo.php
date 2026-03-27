<?php
// ============================================
// EJEMPLO - Datos de contrato
// Reemplaza estos datos con los extraídos por Claude
// ============================================

$nog = "99999999";
$numero_contrato = "01-2026";
$nombre_proyecto = "MEJORAMIENTO DE CALLE PRINCIPAL";
$titulo_hero = "Mejoramiento Calle Principal, Caserío El Ejemplo";
$descripcion = "Pavimentación de concreto hidráulico";

$municipio = "San Ejemplo";
$departamento = "Alta Verapaz";
$ubicacion = "Caserío El Ejemplo, San Ejemplo, Alta Verapaz";
$ubicacion_especifica = "Caserío El Ejemplo";

$lat = 15.4700;
$lng = -90.3700;

$alcalde = "JUAN EJEMPLO PÉREZ";
$alcalde_dpi = "1234 56789 0101";
$entidad = "Municipalidad de San Ejemplo, Alta Verapaz";

$empresa = "CONSTRUCTORA EJEMPLO, S.A.";
$contratista = "PEDRO EJEMPLO LÓPEZ";
$representante_legal = "PEDRO EJEMPLO LÓPEZ";
$representante_dpi = "9876 54321 0101";

$monto = "Q.1,500,000.00";
$monto_total = "Q.1,500,000.00";
$monto_total_texto = "UN MILLÓN QUINIENTOS MIL QUETZALES EXACTOS";
$iva_incluido = true;

$fuente_financiamiento = "CODEDE";
$aporte_consejo_departamental = "Q.1,500,000.00";
$aporte_municipal = "Q.0.00";
$aporte_comunidad = "Q.0.00";
$aporte_cocode = "Q.0.00";

$anticipo_porcentaje = "20%";
$anticipo_monto = "Q.300,000.00";
$anticipo_texto = "TRESCIENTOS MIL QUETZALES EXACTOS";

$plazo = "4 meses";
$plazo_texto = "CUATRO (4) MESES CALENDARIO";
$fecha_contrato = "2026-01-15";
$fecha_firma = "2026-01-15";
$fecha_inicio = "2026-01-15";
$fecha_fin = "2026-05-15";

$estatus = "En ejecución";

$acta_aprobacion = "";
$fecha_acta_aprobacion = "";

$renglones = [
    ['num' => '1', 'nombre' => 'TRAZO Y NIVELACIÓN', 'cantidad' => '850.00', 'unidad' => 'M2'],
    ['num' => '2', 'nombre' => 'EXCAVACIÓN NO CLASIFICADA', 'cantidad' => '425.00', 'unidad' => 'M3'],
    ['num' => '3', 'nombre' => 'FUNDICIÓN DE CONCRETO', 'cantidad' => '850.00', 'unidad' => 'M2'],
];

$renglones_detallados = [
    [
        'renglon' => '1',
        'categoria' => 'TRABAJOS PRELIMINARES',
        'descripcion' => 'TRAZO Y NIVELACIÓN',
        'cantidad' => '850.00',
        'unidad' => 'M2',
        'precio_unitario' => 'Q.35.00',
        'subtotal' => 'Q.29,750.00'
    ],
    [
        'renglon' => '2',
        'categoria' => 'MOVIMIENTO DE TIERRAS',
        'descripcion' => 'EXCAVACIÓN NO CLASIFICADA',
        'cantidad' => '425.00',
        'unidad' => 'M3',
        'precio_unitario' => 'Q.185.00',
        'subtotal' => 'Q.78,625.00'
    ],
    [
        'renglon' => '3',
        'categoria' => 'PAVIMENTO',
        'descripcion' => 'FUNDICIÓN DE CONCRETO HIDRÁULICO e=0.15m f\'c=4000 PSI',
        'cantidad' => '850.00',
        'unidad' => 'M2',
        'precio_unitario' => 'Q.1,637.21',
        'subtotal' => 'Q.1,391,625.00'
    ],
];

$email_municipalidad = "";
$telefono_municipalidad = "";
$direccion_municipalidad = "";
$web_municipalidad = "";
