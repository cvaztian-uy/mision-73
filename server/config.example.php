<?php
// MISION 73 · Configuración del servidor del ranking
// 1) Copiar este archivo como "config.php" (en la misma carpeta).
// 2) Completar los datos de la base MySQL creada en el panel de DonWeb (Ferozo).
// 3) Elegir una clave de administrador para entrar a admin.php.
// IMPORTANTE: config.php NUNCA se sube a GitHub (es privado).
return [
  'db_host' => 'localhost',
  'db_name' => 'NOMBRE_DE_LA_BASE',
  'db_user' => 'USUARIO_DE_LA_BASE',
  'db_pass' => 'CLAVE_DE_LA_BASE',
  'admin_pass' => 'CLAVE_PARA_ADMIN',
  // Sitios desde donde se permite usar el ranking
  'origins' => [
    'https://cvaztian-uy.github.io',
    'https://urbantis.uy',
    'https://www.urbantis.uy',
  ],
];
