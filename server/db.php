<?php
// MISION 73 · conexión a la base y creación automática de tablas
function m73_cfg() {
  static $c = null;
  if ($c === null) {
    $f = __DIR__ . '/config.php';
    if (!file_exists($f)) { http_response_code(500); header('Content-Type: application/json'); echo '{"ok":false,"err":"falta config.php"}'; exit; }
    $c = require $f;
  }
  return $c;
}
function m73_db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = m73_cfg();
  if (!empty($c['db_dsn'])) { // usado solo para pruebas locales
    $pdo = new PDO($c['db_dsn']);
  } else {
    $pdo = new PDO('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4', $c['db_user'], $c['db_pass']);
  }
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
  $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
  $pdo->exec("CREATE TABLE IF NOT EXISTS m73_ranking (
    id $id,
    nombre VARCHAR(3) NOT NULL,
    puntaje INT NOT NULL,
    nivel INT NOT NULL,
    fecha DATETIME NOT NULL,
    ip VARCHAR(64) NOT NULL DEFAULT ''
  )");
  // Primera vez: se carga el ranking de ejemplo que ya traía el juego
  $n = (int)$pdo->query('SELECT COUNT(*) FROM m73_ranking')->fetchColumn();
  if ($n === 0 && !file_exists(__DIR__ . '/.sembrado')) {
    $def = [['SEB',50000,9],['URB',40000,8],['NEO',30000,6],['ACE',25000,5],['GAL',20000,5],['ARK',15000,4],['ZAP',10000,3],['MAX',7500,3],['RAY',5000,2],['JET',2500,1]];
    $st = $pdo->prepare("INSERT INTO m73_ranking (nombre,puntaje,nivel,fecha,ip) VALUES (?,?,?,?,'semilla')");
    foreach ($def as $d) $st->execute([$d[0], $d[1], $d[2], date('Y-m-d H:i:s')]);
    @file_put_contents(__DIR__ . '/.sembrado', '1');
  }
  return $pdo;
}
function m73_ip() { return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 64); }
