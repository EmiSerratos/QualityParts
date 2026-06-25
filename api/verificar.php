<?php
declare(strict_types=1);

/**
 * Verificador de instalación — Quality Parts / GoDaddy
 * Abre en el navegador: https://tudominio.com/api/verificar.php
 * ELIMINA este archivo después de confirmar que todo funciona.
 */
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

$root = dirname(__DIR__);

function qp_check(bool $ok, string $label, string $detail = ''): array
{
    return ['ok' => $ok, 'label' => $label, 'detail' => $detail];
}

function qp_file_ok(string $path): bool
{
    return is_file($path) && is_readable($path);
}

$checks = [];

// PHP
$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
$checks[] = qp_check($phpOk, 'Versión de PHP ≥ 7.4', 'Actual: ' . PHP_VERSION);

// Zona horaria
$tz = date_default_timezone_get();
$checks[] = qp_check($tz !== '', 'Zona horaria PHP', $tz ?: 'No configurada');

// Configuración de correo
$configPath = __DIR__ . '/config.php';
$configOk = qp_file_ok($configPath);
$checks[] = qp_check($configOk, 'api/config.php existe y es legible');

$mailDetail = 'No se pudo leer la configuración';
if ($configOk) {
    /** @var array<string, mixed> $config */
    $config = require $configPath;
    $to = trim((string) ($config['mail_to'] ?? ''));
    $from = trim((string) ($config['mail_from'] ?? ''));
    $mailOk = $to !== '' && $from !== '' && filter_var($to, FILTER_VALIDATE_EMAIL) && filter_var($from, FILTER_VALIDATE_EMAIL);
    $smtp = !empty($config['use_smtp']);
    $mailDetail = 'Destino: ' . ($to ?: '—') . ' · Remitente: ' . ($from ?: '—') . ($smtp ? ' · SMTP activo' : ' · mail() nativo');
    $checks[] = qp_check($mailOk, 'Correo configurado (mail_to / mail_from)', $mailDetail);

    if ($smtp) {
        $smtpOk = trim((string) ($config['smtp_host'] ?? '')) !== ''
            && trim((string) ($config['smtp_user'] ?? '')) !== ''
            && trim((string) ($config['smtp_pass'] ?? '')) !== '';
        $checks[] = qp_check($smtpOk, 'Credenciales SMTP completas', $smtpOk ? 'OK' : 'Falta host, usuario o contraseña en config.local.php');
    }
}

// Endpoints API
$checks[] = qp_check(qp_file_ok(__DIR__ . '/contact.php'), 'api/contact.php');
$checks[] = qp_check(qp_file_ok(__DIR__ . '/banners.php'), 'api/banners.php');

// Página principal
$checks[] = qp_check(qp_file_ok($root . '/quality_parts_index.html'), 'quality_parts_index.html (página principal)');
$checks[] = qp_check(qp_file_ok($root . '/index.html'), 'index.html (redirección)');

// JavaScript
foreach (['i18n.js', 'hero-banners.js', 'contact-form.js', 'whatsapp-float.js'] as $js) {
    $checks[] = qp_check(qp_file_ok($root . '/js/' . $js), 'js/' . $js);
}

// Imágenes clave en raíz
foreach (['qp_blanco.png', 'wa.png'] as $img) {
    $exists = qp_file_ok($root . '/' . $img);
    $checks[] = qp_check($exists, $img . ' (raíz)', $exists ? 'OK' : 'Sube este archivo a public_html');
}

// Banners del carrusel
$bannerPatterns = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
$banners = [];
foreach ($bannerPatterns as $ext) {
    foreach (glob($root . '/banner_*.' . $ext) ?: [] as $path) {
        $banners[] = basename($path);
    }
}
$banners = array_values(array_unique($banners));
natsort($banners);
$checks[] = qp_check(count($banners) > 0, 'Banners del inicio (banner_*.png/jpg…)', count($banners) > 0 ? implode(', ', $banners) : 'Sube al menos banner_1.png en la raíz');

$checks[] = qp_check(qp_file_ok(__DIR__ . '/banners.php'), 'api/banners.php accesible', 'Prueba en navegador: /api/banners.php');

// Permisos de escritura (no requeridos, informativo)
$checks[] = qp_check(true, 'Permisos de carpeta raíz', is_writable($root) ? 'Escritura OK (opcional)' : 'Solo lectura (normal en GoDaddy)');

$passed = count(array_filter($checks, static fn ($c) => $c['ok']));
$total = count($checks);
$allOk = $passed === $total;

?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Verificación — Quality Parts</title>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:system-ui,sans-serif;background:#F4F7FD;color:#041E42;padding:32px 20px;line-height:1.5}
    .wrap{max-width:640px;margin:0 auto;background:#fff;border:1px solid #D0DDF5;border-radius:12px;padding:28px}
    h1{font-size:22px;margin-bottom:6px}
    .score{font-size:15px;color:#4A6080;margin-bottom:20px}
    .score strong{color:<?= $allOk ? '#1A8C3A' : '#E8401C' ?>}
    ul{list-style:none;display:flex;flex-direction:column;gap:10px}
    li{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border-radius:8px;border:1px solid #D0DDF5}
    li.ok{background:rgba(26,140,58,.06);border-color:rgba(26,140,58,.2)}
    li.fail{background:rgba(232,64,28,.06);border-color:rgba(232,64,28,.2)}
    .icon{font-size:18px;flex-shrink:0}
    .label{font-weight:600;font-size:14px}
    .detail{font-size:12px;color:#4A6080;margin-top:2px}
    .warn{margin-top:20px;padding:14px;background:#fff8e6;border:1px solid #f0d78c;border-radius:8px;font-size:13px}
    .warn strong{display:block;margin-bottom:4px}
    a{color:#0762C8}
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Verificación de instalación</h1>
    <p class="score">Resultado: <strong><?= $passed ?>/<?= $total ?></strong> comprobaciones OK</p>
    <ul>
      <?php foreach ($checks as $c): ?>
      <li class="<?= $c['ok'] ? 'ok' : 'fail' ?>">
        <span class="icon"><?= $c['ok'] ? '✅' : '❌' ?></span>
        <div>
          <div class="label"><?= htmlspecialchars($c['label'], ENT_QUOTES, 'UTF-8') ?></div>
          <?php if ($c['detail'] !== ''): ?>
          <div class="detail"><?= htmlspecialchars($c['detail'], ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="warn">
      <strong>Importante</strong>
      Elimina <code>api/verificar.php</code> del servidor cuando termines las pruebas.
      Luego prueba el <a href="../quality_parts_index.html#contacto">formulario de contacto</a>.
    </div>
  </div>
</body>
</html>
