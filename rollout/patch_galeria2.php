<?php
// Rollout robusto soporte video (2 ediciones, agnostico de generacion). Uso:
//   php patch_galeria2.php <dry|apply> <enhancer_snippet.html> [DATE]
$mode = $argv[1] ?? 'dry';
$enhFile = $argv[2] ?? 'enhancer_snippet.html';
$date = $argv[3] ?? '00000000';

$ENH = @file_get_contents($enhFile);
if ($ENH === false || strpos($ENH, 'video-enhancer-v1') === false) {
    fwrite(STDERR, "enhancer_snippet invalido\n"); exit(2);
}
$MARK = 'video-enhancer-v1';
$EXT_OLD = "\$ext_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];";
$EXT_NEW = "\$ext_permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'webm', 'm4v'];";

$glob = glob('/home/u925954286/domains/nog*/public_html/default.php');
sort($glob);
$extra = '/home/u925954286/domains/nog25929097.licitacionesgt.com/public_html/engine.php';
if (is_file($extra)) $glob[] = $extra;

echo "archivos: " . count($glob) . "  modo: $mode\n" . str_repeat('=', 60) . "\n";
$S = ['patched' => 0, 'already' => 0, 'skip_nogal' => 0, 'drift' => 0, 'failed' => 0];
foreach ($glob as $fp) {
    $parts = explode('/domains/', $fp);
    $tag = explode('/', $parts[1])[0] . '/' . basename($fp);
    $txt = @file_get_contents($fp);
    if ($txt === false) { echo "[ERR ] $tag\n"; $S['failed']++; continue; }
    if (strpos($txt, $MARK) !== false) { echo "[YA  ] $tag\n"; $S['already']++; continue; }
    $extC = substr_count($txt, $EXT_OLD);
    $bodyPos = strrpos($txt, '</body>');
    $hasGallery = (strpos($txt, '$galerias') !== false) || (strpos($txt, 'lightboxImage') !== false);
    if ($extC === 0 && !$hasGallery) { echo "[SKIP] $tag (stub sin galeria)\n"; $S['skip_nogal']++; continue; }
    if ($extC !== 1 || $bodyPos === false) {
        echo "[DRIFT] $tag ext_count=$extC body=" . ($bodyPos === false ? 'no' : 'si') . "\n"; $S['drift']++; continue;
    }
    $new = str_replace($EXT_OLD, $EXT_NEW, $txt);
    $bodyPos = strrpos($new, '</body>');
    $new = substr_replace($new, $ENH . "\n", $bodyPos, 0);
    if ($mode !== 'apply') { echo "[DRY ] $tag -> parchable\n"; $S['patched']++; continue; }
    $bak = "$fp.bak-$date";
    if (!is_file($bak)) { if (!@copy($fp, $bak)) { echo "[FAIL] $tag backup\n"; $S['failed']++; continue; } }
    if (@file_put_contents($fp . '.tmpnew', $new) === false) { echo "[FAIL] $tag write\n"; $S['failed']++; continue; }
    $okLint = true; $msg = '';
    if (function_exists('exec')) {
        $out = []; $rc = 0; @exec('php -l ' . escapeshellarg($fp . '.tmpnew') . ' 2>&1', $out, $rc);
        if ($rc !== 0) { $okLint = false; $msg = implode(' ', $out); }
    }
    if (!$okLint) { @unlink($fp . '.tmpnew'); echo "[FAIL] $tag php-l: " . substr($msg, 0, 140) . "\n"; $S['failed']++; continue; }
    if (!@rename($fp . '.tmpnew', $fp)) { @unlink($fp . '.tmpnew'); echo "[FAIL] $tag rename\n"; $S['failed']++; continue; }
    echo "[OK  ] $tag\n"; $S['patched']++;
}
echo str_repeat('=', 60) . "\n";
echo "RESUMEN ($mode): " . json_encode($S) . "\n";
