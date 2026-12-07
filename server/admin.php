<?php
// MISION 73 · Panel de administración del ranking (solo para Seba)
require __DIR__ . '/db.php';
$c = m73_cfg();
session_start();
header('X-Robots-Tag: noindex');
$msg = '';
if (isset($_POST['salir'])) { session_destroy(); header('Location: admin.php'); exit; }
if (isset($_POST['clave'])) {
  if (hash_equals((string)$c['admin_pass'], (string)$_POST['clave'])) { session_regenerate_id(true); $_SESSION['m73adm'] = 1; $_SESSION['tok'] = bin2hex(random_bytes(16)); }
  else { sleep(2); $msg = 'Clave incorrecta'; }
}
$ok = !empty($_SESSION['m73adm']);
if ($ok && isset($_POST['tok']) && hash_equals($_SESSION['tok'], $_POST['tok'])) {
  $pdo = m73_db();
  if (isset($_POST['borrar'])) { $pdo->prepare('DELETE FROM m73_ranking WHERE id=?')->execute([(int)$_POST['borrar']]); $msg = 'Récord borrado'; }
  if (isset($_POST['vaciar']) && ($_POST['confirma'] ?? '') === 'BORRAR') { $pdo->exec('DELETE FROM m73_ranking'); $msg = 'Ranking vaciado'; }
}
$filas = $ok ? m73_db()->query('SELECT * FROM m73_ranking ORDER BY puntaje DESC, id ASC LIMIT 100')->fetchAll() : [];
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>MISION 73 · Admin ranking</title>
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@700&family=Exo+2:wght@400;600&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#05070f;color:#e0f2ff;font-family:'Exo 2',sans-serif;padding:24px}
.box{max-width:760px;margin:0 auto;background:rgba(10,20,40,.85);border:1px solid #1e3a5f;border-radius:12px;padding:22px}
h1{font-family:Orbitron;font-size:20px;margin:0 0 4px;color:#ff6b6b}h1 span{color:#7dd3fc}
p.s{margin:0 0 18px;color:#94a3b8;font-size:14px}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:8px 6px;border-bottom:1px solid #1e293b;text-align:left}
th{font-family:Orbitron;font-size:11px;color:#7dd3fc}td.n{font-family:Orbitron;color:#facc15}
button,input{font-family:'Exo 2';font-size:14px;border-radius:6px;border:1px solid #334155;background:#0f172a;color:#e0f2ff;padding:7px 12px}
button{cursor:pointer}button.r{border-color:#b91c1c;color:#fca5a5}button.r:hover{background:#7f1d1d}
.msg{background:#14532d;padding:8px 12px;border-radius:6px;margin-bottom:14px}.msg.err{background:#7f1d1d}
.zona{margin-top:24px;padding-top:16px;border-top:1px solid #1e293b;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
@media(max-width:560px){body{padding:10px}td,th{padding:6px 3px;font-size:12px}.ocultar{display:none}}
</style></head><body><div class="box">
<div class="top"><div><h1>MISION 73 · <span>RANKING</span></h1><p class="s">Panel de administración</p></div>
<?php if ($ok): ?><form method="post"><button name="salir" value="1">Salir</button></form><?php endif; ?></div>
<?php if ($msg): ?><div class="msg<?= $msg === 'Clave incorrecta' ? ' err' : '' ?>"><?= e($msg) ?></div><?php endif; ?>
<?php if (!$ok): ?>
<form method="post"><input type="password" name="clave" placeholder="Clave de administrador" autofocus> <button>Entrar</button></form>
<?php else: ?>
<table><tr><th>#</th><th>NOMBRE</th><th>PUNTAJE</th><th>NIVEL</th><th class="ocultar">FECHA</th><th class="ocultar">ORIGEN</th><th></th></tr>
<?php foreach ($filas as $i => $f): ?>
<tr><td><?= $i + 1 ?></td><td class="n"><?= e($f['nombre']) ?></td><td><?= number_format($f['puntaje'], 0, ',', '.') ?></td><td><?= (int)$f['nivel'] ?>/73</td>
<td class="ocultar"><?= e($f['fecha']) ?></td><td class="ocultar"><?= $f['ip'] === 'semilla' ? 'ejemplo' : 'jugador' ?></td>
<td><form method="post" onsubmit="return confirm('¿Borrar este récord?')"><input type="hidden" name="tok" value="<?= e($_SESSION['tok']) ?>"><button class="r" name="borrar" value="<?= (int)$f['id'] ?>">Borrar</button></form></td></tr>
<?php endforeach; if (!$filas): ?><tr><td colspan="7">El ranking está vacío.</td></tr><?php endif; ?>
</table>
<form method="post" class="zona" onsubmit="return confirm('¿Seguro? Se borra TODO el ranking y no se puede deshacer.')">
<input type="hidden" name="tok" value="<?= e($_SESSION['tok']) ?>">
<span>Vaciar todo el ranking — escribí BORRAR:</span><input name="confirma" size="8"> <button class="r" name="vaciar" value="1">Vaciar</button></form>
<?php endif; ?>
</div></body></html>
