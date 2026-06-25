<?php
/**
 * Copia como api/config.local.php para sobreescribir valores sin tocar config.php.
 * config.local.php NO debe subirse a repositorios públicos (contiene contraseñas).
 *
 * Ejemplo mínimo para activar SMTP en GoDaddy:
 */
return [
    'use_smtp' => true,
    'smtp_user' => 'noreply@qualitypartsoe.com',
    'smtp_pass' => 'TU_CONTRASEÑA_AQUI',
];
