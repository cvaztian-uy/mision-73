<?php
// MISION 73 · API del ranking compartido
//   GET  ranking.php            → top 10 (JSON)
//   POST ranking.php {n,s,l}    → guarda un récord y devuelve el top 10
require __DIR__ . '/db.php';
$c = m73_cfg();
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $c['origins'], true)) {
  header('Access-Control-Allow-Origin: ' . $origin);
  header('Vary: Origin');
  header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

const M73_TOP = 10;
const M73_MAXL = 73;
const M73_MAX_SCORE = 99999999;     // tope de seguridad (8 cifras, lo que muestra el juego)
const M73_MAX_POR_HORA = 20;        // envíos máximos por conexión (IP) por hora

function top10($pdo) {
  $r = $pdo->query('SELECT nombre AS n, puntaje AS s, nivel AS l FROM m73_ranking ORDER BY puntaje DESC, id ASC LIMIT ' . M73_TOP)->fetchAll();
  foreach ($r as &$x) { $x['s'] = (int)$x['s']; $x['l'] = (int)$x['l']; }
  return $r;
}
function salir($code, $arr) { http_response_code($code); echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

try {
  $pdo = m73_db();
  if ($_SERVER['REQUEST_METHOD'] === 'GET') salir(200, ['ok' => true, 'top' => top10($pdo)]);
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') salir(405, ['ok' => false, 'err' => 'método no permitido']);

  $raw = file_get_contents('php://input', false, null, 0, 2000);
  $d = json_decode($raw, true);
  if (!is_array($d)) salir(400, ['ok' => false, 'err' => 'datos inválidos']);
  $n = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($d['n'] ?? '')));
  $n = substr($n . '---', 0, 3);
  $s = filter_var($d['s'] ?? null, FILTER_VALIDATE_INT);
  $l = filter_var($d['l'] ?? null, FILTER_VALIDATE_INT);
  if ($s === false || $l === false || $s < 1 || $s > M73_MAX_SCORE || $l < 1 || $l > M73_MAXL)
    salir(400, ['ok' => false, 'err' => 'puntaje o nivel fuera de rango']);

  $ip = m73_ip();
  $hace1h = date('Y-m-d H:i:s', time() - 3600);
  $st = $pdo->prepare('SELECT COUNT(*) FROM m73_ranking WHERE ip=? AND fecha>?');
  $st->execute([$ip, $hace1h]);
  if ((int)$st->fetchColumn() >= M73_MAX_POR_HORA) salir(429, ['ok' => false, 'err' => 'demasiados envíos, probá más tarde']);

  // Solo se guarda si entra en el top 10
  $top = top10($pdo);
  if (count($top) >= M73_TOP && $s <= $top[count($top) - 1]['s'])
    salir(200, ['ok' => true, 'entro' => false, 'top' => $top]);

  $pdo->prepare('INSERT INTO m73_ranking (nombre,puntaje,nivel,fecha,ip) VALUES (?,?,?,?,?)')
      ->execute([$n, $s, $l, date('Y-m-d H:i:s'), $ip]);
  salir(200, ['ok' => true, 'entro' => true, 'top' => top10($pdo)]);
} catch (Throwable $e) {
  salir(500, ['ok' => false, 'err' => 'error del servidor']);
}
