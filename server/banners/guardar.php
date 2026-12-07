<?php
// MISION 73 · guarda los banners generados (solo con sesión de administrador)
session_start();
header('Content-Type: application/json; charset=utf-8');
function salir($c, $a) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (empty($_SESSION['m73adm'])) salir(403, ['ok' => false, 'err' => 'sin permiso']);
$d = json_decode(file_get_contents('php://input', false, null, 0, 4000000), true);
if (!is_array($d) || !hash_equals($_SESSION['tok'] ?? '', (string)($d['tok'] ?? ''))) salir(403, ['ok' => false, 'err' => 'sesión vencida, recargá la página']);
$dir = __DIR__;
$nombreOk = fn($f) => is_string($f) && preg_match('/^[A-Za-z0-9-]{2,40}\.jpg$/', $f);

if (($d['accion'] ?? '') === 'img') {
  $f = $d['f'] ?? '';
  if (!$nombreOk($f)) salir(400, ['ok' => false, 'err' => 'nombre inválido']);
  $data = (string)($d['data'] ?? '');
  if (strpos($data, 'data:image/jpeg;base64,') !== 0) salir(400, ['ok' => false, 'err' => 'formato inválido']);
  $bin = base64_decode(substr($data, 23), true);
  if ($bin === false || strlen($bin) > 1500000) salir(400, ['ok' => false, 'err' => 'imagen inválida']);
  $info = @getimagesizefromstring($bin);
  if (!$info || $info[2] !== IMAGETYPE_JPEG) salir(400, ['ok' => false, 'err' => 'no es JPG']);
  if (file_put_contents("$dir/$f", $bin) === false) salir(500, ['ok' => false, 'err' => 'no se pudo escribir en la carpeta']);
  salir(200, ['ok' => true]);
}
if (($d['accion'] ?? '') === 'lista') {
  $v = time(); $out = [];
  foreach ((array)($d['items'] ?? []) as $it) {
    $f = $it['f'] ?? '';
    if (!$nombreOk($f) || !file_exists("$dir/$f")) continue;
    $out[] = ['f' => $f, 'cod' => substr((string)($it['cod'] ?? ''), 0, 40), 'n' => substr((string)($it['n'] ?? ''), 0, 200), 'precio' => (int)($it['precio'] ?? 0), 'v' => $v];
  }
  if (!$out) salir(400, ['ok' => false, 'err' => 'lista vacía']);
  file_put_contents("$dir/lista.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
  $usar = array_column($out, 'f');
  foreach (glob("$dir/*.jpg") as $g) if (!in_array(basename($g), $usar, true)) @unlink($g); // borra banners viejos
  salir(200, ['ok' => true, 'n' => count($out)]);
}
salir(400, ['ok' => false, 'err' => 'acción desconocida']);
