<?php
// MISION 73 · Instalador (se usa UNA sola vez y después se borra solo)
$cfgFile = __DIR__ . '/config.php';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$msg = ''; $hecho = false;
if (file_exists($cfgFile)) { $hecho = true; $msg = 'El ranking ya está instalado.'; }
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $h = trim($_POST['host'] ?? 'localhost'); $n = trim($_POST['base'] ?? ''); $u = trim($_POST['usuario'] ?? '');
  $p = (string)($_POST['clave'] ?? ''); $a = (string)($_POST['admin'] ?? '');
  if ($n === '' || $u === '' || strlen($a) < 6) $msg = 'Completá todo (la clave de administrador con 6 caracteres o más).';
  else {
    try {
      $pdo = new PDO("mysql:host=$h;dbname=$n;charset=utf8mb4", $u, $p, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
      $cfg = ['db_host' => $h, 'db_name' => $n, 'db_user' => $u, 'db_pass' => $p, 'admin_pass' => $a,
              'origins' => ['https://cvaztian-uy.github.io', 'https://urbantis.uy', 'https://www.urbantis.uy']];
      if (file_put_contents($cfgFile, "<?php\nreturn " . var_export($cfg, true) . ";\n") === false) throw new Exception('w');
      require __DIR__ . '/db.php'; m73_db(); // crea la tabla y carga el ranking de ejemplo
      @unlink(__FILE__);
      $hecho = true; $msg = '¡Listo! El ranking quedó instalado y este instalador se borró solo.';
    } catch (Throwable $ex) {
      $code = (int)($ex->errorInfo[1] ?? $ex->getCode());
      if ($code === 1045) $msg = 'La base rechazó el usuario o la clave (error 1045). Generá una clave nueva en DonWeb, esperá 1 minuto, copiala tal cual y probá de nuevo.';
      elseif ($code === 1044 || $code === 1049) $msg = 'El usuario no tiene acceso a esa base o el nombre de la base no existe (error ' . $code . ').';
      elseif ($code === 2002 || $code === 2005) $msg = 'No se encontró el servidor de la base (error ' . $code . '). Revisá el campo "Servidor".';
      else $msg = 'No se pudo conectar (error ' . $code . ').';
    }
  }
}
?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>MISION 73 · Instalar ranking</title>
<style>body{margin:0;background:#05070f;color:#e0f2ff;font-family:system-ui,sans-serif;padding:24px}
.box{max-width:460px;margin:0 auto;background:#0a1428;border:1px solid #1e3a5f;border-radius:12px;padding:22px}
h1{font-size:19px;margin:0 0 14px;color:#ff6b6b}label{display:block;margin:12px 0 4px;font-size:13px;color:#94a3b8}
input{width:100%;box-sizing:border-box;padding:9px;border-radius:6px;border:1px solid #334155;background:#0f172a;color:#e0f2ff;font-size:15px}
button{margin-top:18px;width:100%;padding:11px;border-radius:6px;border:0;background:#2563eb;color:#fff;font-size:15px;cursor:pointer}
.m{padding:10px;border-radius:6px;background:#7f1d1d;margin-bottom:10px}.ok{background:#14532d}a{color:#7dd3fc}</style></head>
<body><div class="box"><h1>MISION 73 · Instalar ranking</h1>
<?php if ($msg): ?><div class="m<?= $hecho ? ' ok' : '' ?>"><?= e($msg) ?></div><?php endif; ?>
<?php if ($hecho): ?><p><a href="admin.php">Ir al panel de administración</a> · <a href="ranking.php">Ver ranking (datos)</a></p>
<?php else: ?><form method="post">
<label>Servidor de la base (dejar "localhost" salvo que DonWeb indique otro)</label><input name="host" value="<?= e($_POST['host'] ?? 'localhost') ?>">
<label>Nombre de la base de datos</label><input name="base" required value="<?= e($_POST['base'] ?? '') ?>">
<label>Usuario de la base de datos</label><input name="usuario" required value="<?= e($_POST['usuario'] ?? '') ?>">
<label>Clave de la base de datos</label><input name="clave" type="password">
<label>Clave de administrador del ranking (la elegís vos, para entrar a admin.php)</label><input name="admin" type="password" minlength="6" required>
<button>Instalar</button></form><?php endif; ?></div></body></html>
