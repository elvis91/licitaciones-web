<?php
// Reemplaza el bloque enhancer v1 por v2 en los sitios desplegados. Uso:
//   php update_enhancer.php <dry|apply> <enhancer_v1.html> <enhancer_v2.html> [DATE]
$mode = $argv[1] ?? 'dry';
$V1 = @file_get_contents($argv[2] ?? '');
$V2 = @file_get_contents($argv[3] ?? '');
$date = $argv[4] ?? '00000000';
if ($V1 === false || $V2 === false || strpos($V1, 'video-enhancer-v1') === false || strpos($V2, 'video-enhancer-v2') === false) {
    fwrite(STDERR, "snippets v1/v2 invalidos\n"); exit(2);
}
$glob = glob('/home/u925954286/domains/nog*/public_html/default.php');
sort($glob);
$extra = '/home/u925954286/domains/nog25929097.licitacionesgt.com/public_html/engine.php';
if (is_file($extra)) $glob[] = $extra;

echo "archivos: " . count($glob) . "  modo: $mode\n" . str_repeat('=', 60) . "\n";
$S = ['updated' => 0, 'already_v2' => 0, 'no_v1' => 0, 'drift' => 0, 'failed' => 0];
foreach ($glob as $fp) {
    $tag = explode('/', explode('/domains/', $fp)[1])[0] . '/' . basename($fp);
    $txt = @file_get_contents($fp);
    if ($txt === false) { echo "[ERR ] $tag\n"; $S['failed']++; continue; }
    if (strpos($txt, 'video-enhancer-v2') !== false) { echo "[V2  ] $tag\n"; $S['already_v2']++; continue; }
    $c = substr_count($txt, $V1);
    if ($c === 0) { echo "[NOV1] $tag (sin bloque v1)\n"; $S['no_v1']++; continue; }
    if ($c !== 1) { echo "[DRIFT] $tag v1_count=$c\n"; $S['drift']++; continue; }
    $new = str_replace($V1, $V2, $txt);
    if ($mode !== 'apply') { echo "[DRY ] $tag -> actualizable\n"; $S['updated']++; continue; }
    $bak = "$fp.bak-$date-v2";
    if (!is_file($bak)) { if (!@copy($fp, $bak)) { echo "[FAIL] $tag backup\n"; $S['failed']++; continue; } }
    if (@file_put_contents($fp . '.tmpnew', $new) === false) { echo "[FAIL] $tag write\n"; $S['failed']++; continue; }
    $okLint = true; $msg = '';
    if (function_exists('exec')) {
        $out = []; $rc = 0; @exec('php -l ' . escapeshellarg($fp . '.tmpnew') . ' 2>&1', $out, $rc);
        if ($rc !== 0) { $okLint = false; $msg = implode(' ', $out); }
    }
    if (!$okLint) { @unlink($fp . '.tmpnew'); echo "[FAIL] $tag php-l: " . substr($msg, 0, 140) . "\n"; $S['failed']++; continue; }
    if (!@rename($fp . '.tmpnew', $fp)) { @unlink($fp . '.tmpnew'); echo "[FAIL] $tag rename\n"; $S['failed']++; continue; }
    echo "[OK  ] $tag\n"; $S['updated']++;
}
echo str_repeat('=', 60) . "\n";
echo "RESUMEN ($mode): " . json_encode($S) . "\n";
