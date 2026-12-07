<?php
// MISION 73 · Generador de banners de URBANTIS SHOP para los portales del juego (solo Seba)
// Toma las ofertas y sugerencias de la tienda, dibuja cada banner y lo guarda en esta carpeta.
$cfgF = __DIR__ . '/../api/config.php';
if (!file_exists($cfgF)) { http_response_code(500); exit('Primero hay que instalar el ranking (api/instalar.php).'); }
$c = require $cfgF;
session_start();
header('X-Robots-Tag: noindex');
$err = '';
if (isset($_POST['clave'])) {
  if (hash_equals((string)$c['admin_pass'], (string)$_POST['clave'])) { session_regenerate_id(true); $_SESSION['m73adm'] = 1; $_SESSION['tok'] = bin2hex(random_bytes(16)); }
  else { sleep(2); $err = 'Clave incorrecta'; }
}
$ok = !empty($_SESSION['m73adm']);
if ($ok && empty($_SESSION['tok'])) $_SESSION['tok'] = bin2hex(random_bytes(16));
$actual = @json_decode(@file_get_contents(__DIR__ . '/lista.json'), true) ?: [];
?><!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>MISION 73 · Banners del SHOP</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700;800&family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#070c12;color:#eef3f6;font-family:Inter,sans-serif;padding:24px}
.box{max-width:1180px;margin:0 auto}h1{font:700 22px Poppins;margin:0 0 4px;color:#7dd3fc}h1 b{color:#ff6b6b}
p.s{color:#93a1ad;margin:0 0 18px;font-size:14px;line-height:1.5}
.bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px}
button,input{font:600 14px Inter;border-radius:10px;border:1px solid #334155;background:#0f172a;color:#eef3f6;padding:10px 14px}
button{cursor:pointer}button.go{border:0;background:linear-gradient(90deg,#2bb8f0,#52d063);color:#fff;font-size:15px;padding:12px 22px}button:disabled{opacity:.5;cursor:wait}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
.it{position:relative;background:#0b1520;border:1px solid #1e3a5f;border-radius:10px;padding:6px}.it canvas,.it img{width:100%;height:auto;display:block;border-radius:6px}
.it .x{position:absolute;top:10px;right:10px;width:28px;height:28px;padding:0;border-radius:50%;background:#7f1d1d;border:0;font-size:14px}
.it small{display:block;margin-top:5px;color:#93a1ad;font-size:11px;text-align:center}
.msg{padding:10px 14px;border-radius:8px;background:#14532d;margin-bottom:14px}.msg.err{background:#7f1d1d}
h2{font:600 15px Poppins;color:#93a1ad;margin:26px 0 10px}
</style></head><body><div class="box">
<h1>MISION 73 · <b>BANNERS</b> DE URBANTIS SHOP</h1>
<p class="s">Los banners que se ven en los portales del juego y en el regalo de nave. Se arman solos con las <b>ofertas de la semana</b> y las <b>sugerencias</b> del SHOP: título arriba, foto y precio "U$S … iva incl." abajo. Podés quitar productos o agregar otros por código (ej. CD-NOT3507) y después tocar <b>GENERAR Y GUARDAR</b>.</p>
<?php if ($err): ?><div class="msg err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
<?php if (!$ok): ?>
<form method="post" class="bar"><input type="password" name="clave" placeholder="Clave de administrador" autofocus><button>Entrar</button></form>
<?php else: ?>
<div class="bar"><button class="go" id="go">GENERAR Y GUARDAR BANNERS</button><input id="cod" placeholder="Agregar código (CD-…)" size="18"><button id="add">Agregar</button><span id="st"></span></div>
<div class="grid" id="grid"></div>
<h2>Banners guardados ahora en el servidor (<?= count($actual) ?>)</h2>
<div class="grid"><?php foreach ($actual as $b): ?><div class="it"><img src="<?= htmlspecialchars($b['f']) ?>?v=<?= (int)($b['v'] ?? 0) ?>" alt=""><small><?= htmlspecialchars($b['cod'] ?? '') ?></small></div><?php endforeach; ?></div>
<script src="banner.js"></script>
<script>
{
const TOK=<?= json_encode($_SESSION['tok']) ?>;const $=id=>document.getElementById(id);let cat={},lista=[];
const st=t=>$('st').textContent=t;
async function base(){await document.fonts.ready;await Promise.all(['600','700','800'].map(w=>document.fonts.load(w+' 40px Poppins')));
 const c=await fetch('/shop/datos/catalogo.json',{cache:'no-store'}).then(r=>r.json());c.productos.forEach(p=>cat[p.cod]=p);
 const d=await fetch('/shop/destacados.php',{cache:'no-store'}).then(r=>r.json());
 lista=[...d.ofertas.map(o=>cat[o.cod]&&{...cat[o.cod],precio:o.precio}),...d.sugerencias.map(k=>cat[k])].filter(p=>p&&p.g&&p.g.length);dibujarTodo();}
async function dibujarTodo(){const g=$('grid');g.innerHTML='';st('Dibujando…');
 for(const p of lista){const img=await M73Banner.cargar('/shop/fotos/'+p.g[0]+'.jpg');p._c=await M73Banner.dibujar(p,img);
  const d=document.createElement('div');d.className='it';d.appendChild(p._c);const s=document.createElement('small');s.textContent=p.cod;d.appendChild(s);
  const x=document.createElement('button');x.className='x';x.textContent='✕';x.title='Quitar';x.onclick=()=>{lista=lista.filter(q=>q!==p);d.remove();st(lista.length+' banners');};d.appendChild(x);g.appendChild(d);}
 st(lista.length+' banners');}
$('add').onclick=()=>{const k=$('cod').value.trim().toUpperCase();const p=cat[k];if(!p){st('No existe el código '+k);return;}if(lista.some(q=>q.cod===k)){st('Ya está');return;}lista.push({...p});$('cod').value='';dibujarTodo();};
async function post(o){const r=await fetch('guardar.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({...o,tok:TOK})});const j=await r.json();if(!j.ok)throw new Error(j.err||'error');return j;}
$('go').onclick=async()=>{if(!lista.length)return;$('go').disabled=true;try{const items=[];let i=0;
 for(const p of lista){i++;st('Guardando '+i+' de '+lista.length+'…');const f=p.cod.replace(/[^A-Z0-9-]/gi,'')+'.jpg';
  await post({accion:'img',f,data:p._c.toDataURL('image/jpeg',.86)});items.push({f,cod:p.cod,n:p.n,precio:p.precio});}
 await post({accion:'lista',items});st('¡Listo! '+items.length+' banners guardados. Ya se ven en el juego.');setTimeout(()=>location.reload(),1500);}
 catch(e){st('Error: '+e.message);}$('go').disabled=false;};
base().catch(()=>st('No se pudo leer el catálogo del SHOP'));
}
</script>
<?php endif; ?>
</div></body></html>
