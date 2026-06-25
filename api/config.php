<?php
/**
 * Configuración de correo — Quality Parts
 * Para SMTP en GoDaddy: crea api/config.local.php (ver config.example.php)
 */
$config = [
    'mail_to' => 'emilio.serratos@qualitypartsoe.com',
    'mail_from' => 'noreply@qualitypartsoe.com',
    'mail_from_name' => 'Quality Parts — Sitio web',
    'use_smtp' => false,
    'smtp_host' => 'smtpout.secureserver.net',
    'smtp_port' => 465,
    'smtp_secure' => 'ssl',
    'smtp_user' => 'noreply@qualitypartsoe.com',
    'smtp_pass' => '',
];

$local = __DIR__ . '/config.local.php';
if (is_readable($local)) {
    $config = array_merge($config, require $local);
}

return $config;
