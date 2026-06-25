<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

$configPath = __DIR__ . '/config.php';
if (!is_readable($configPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'config_missing']);
    exit;
}

/** @var array<string, mixed> $config */
$config = require $configPath;

$input = $_POST;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (empty($input) && str_contains($contentType, 'application/json')) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

// Honeypot anti-spam (campo oculto "website")
if (!empty(trim((string) ($input['website'] ?? '')))) {
    echo json_encode(['ok' => true, 'message' => 'success']);
    exit;
}

$name = trim((string) ($input['name'] ?? ''));
$company = trim((string) ($input['company'] ?? ''));
$phone = trim((string) ($input['phone'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$profile = trim((string) ($input['profile'] ?? ''));
$message = trim((string) ($input['message'] ?? ''));
$lang = strtolower(trim((string) ($input['lang'] ?? 'es')));
$lang = in_array($lang, ['es', 'en'], true) ? $lang : 'es';

if ($name === '' || $phone === '' || $email === '' || $profile === '' || $message === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'validation']);
    exit;
}

$validProfiles = ['distribuidor', 'taller', 'flotilla', 'diy', 'otro'];
if (!in_array($profile, $validProfiles, true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'validation']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'invalid_email']);
    exit;
}

if (mb_strlen($name) > 120 || mb_strlen($message) > 5000) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'validation']);
    exit;
}

$profileLabels = [
    'es' => [
        'distribuidor' => 'Distribuidor / Mayorista',
        'taller' => 'Taller mecánico',
        'flotilla' => 'Flotilla vehicular',
        'diy' => 'Comprador final / DIY',
        'otro' => 'Otro',
    ],
    'en' => [
        'distribuidor' => 'Distributor / Wholesaler',
        'taller' => 'Repair shop',
        'flotilla' => 'Vehicle fleet',
        'diy' => 'End customer / DIY',
        'otro' => 'Other',
    ],
];

$profileLabel = $profileLabels[$lang][$profile] ?? $profile;

$to = (string) ($config['mail_to'] ?? '');
$from = (string) ($config['mail_from'] ?? '');
$fromName = (string) ($config['mail_from_name'] ?? 'Quality Parts');

if ($to === '' || $from === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'config_invalid']);
    exit;
}

$subject = 'Nuevo contacto — Quality Parts (sitio web)';
$body = implode("\n", [
    'Nuevo mensaje desde el formulario de contacto',
    '==========================================',
    '',
    'Nombre:      ' . $name,
    'Empresa:     ' . ($company !== '' ? $company : '—'),
    'Teléfono:    ' . $phone,
    'Correo:      ' . $email,
    'Perfil:      ' . ($profileLabel !== '' ? $profileLabel : '—'),
    'Idioma web:  ' . strtoupper($lang),
    '',
    'Mensaje:',
    '--------',
    $message,
    '',
    '---',
    'Enviado: ' . date('Y-m-d H:i:s') . ' (' . date_default_timezone_get() . ')',
    'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'desconocida'),
]);

$sent = !empty($config['use_smtp'])
    ? qp_send_smtp($config, $to, $subject, $body, $email, $name)
    : qp_send_mail($from, $fromName, $to, $subject, $body, $email, $name);

if (!$sent) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'send_failed']);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'success']);

function qp_send_mail(string $from, string $fromName, string $to, string $subject, string $body, string $replyEmail, string $replyName): bool
{
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . qp_encode_address($fromName, $from),
        'Reply-To: ' . qp_encode_address($replyName, $replyEmail),
        'X-Mailer: PHP/' . PHP_VERSION,
    ];

    return mail($to, $encodedSubject, $body, implode("\r\n", $headers));
}

function qp_encode_address(string $name, string $email): string
{
    $safeName = str_replace(['"', "\r", "\n"], '', $name);
    return sprintf('"%s" <%s>', $safeName, $email);
}

/**
 * Envío SMTP básico (SSL) para GoDaddy / SecureServer.
 *
 * @param array<string, mixed> $config
 */
function qp_send_smtp(array $config, string $to, string $subject, string $body, string $replyEmail, string $replyName): bool
{
    $host = (string) ($config['smtp_host'] ?? '');
    $port = (int) ($config['smtp_port'] ?? 465);
    $user = (string) ($config['smtp_user'] ?? '');
    $pass = (string) ($config['smtp_pass'] ?? '');
    $from = (string) ($config['mail_from'] ?? $user);
    $fromName = (string) ($config['mail_from_name'] ?? 'Quality Parts');
    $secure = strtolower((string) ($config['smtp_secure'] ?? 'ssl'));

    if ($host === '' || $user === '' || $pass === '') {
        return false;
    }

    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        return false;
    }

    stream_set_timeout($socket, 20);

    if (!qp_smtp_expect($socket, 220)) {
        fclose($socket);
        return false;
    }

    $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
    qp_smtp_cmd($socket, 'EHLO ' . $ehloHost);
    if (!qp_smtp_expect($socket, 250)) {
        fclose($socket);
        return false;
    }

    qp_smtp_cmd($socket, 'AUTH LOGIN');
    if (!qp_smtp_expect($socket, 334)) {
        fclose($socket);
        return false;
    }
    qp_smtp_cmd($socket, base64_encode($user));
    if (!qp_smtp_expect($socket, 334)) {
        fclose($socket);
        return false;
    }
    qp_smtp_cmd($socket, base64_encode($pass));
    if (!qp_smtp_expect($socket, 235)) {
        fclose($socket);
        return false;
    }

    qp_smtp_cmd($socket, 'MAIL FROM:<' . $from . '>');
    if (!qp_smtp_expect($socket, 250)) {
        fclose($socket);
        return false;
    }

    qp_smtp_cmd($socket, 'RCPT TO:<' . $to . '>');
    if (!qp_smtp_expect($socket, 250)) {
        fclose($socket);
        return false;
    }

    qp_smtp_cmd($socket, 'DATA');
    if (!qp_smtp_expect($socket, 354)) {
        fclose($socket);
        return false;
    }

    $headers = [
        'From: ' . qp_encode_address($fromName, $from),
        'To: <' . $to . '>',
        'Reply-To: ' . qp_encode_address($replyName, $replyEmail),
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];

    $data = implode("\r\n", $headers) . "\r\n\r\n" . str_replace(["\r\n.", "\n."], ["\r\n..", "\n.."], $body) . "\r\n.";
    fwrite($socket, $data . "\r\n");
    if (!qp_smtp_expect($socket, 250)) {
        fclose($socket);
        return false;
    }

    qp_smtp_cmd($socket, 'QUIT');
    fclose($socket);
    return true;
}

/** @param resource $socket */
function qp_smtp_cmd($socket, string $cmd): void
{
    fwrite($socket, $cmd . "\r\n");
}

/** @param resource $socket */
function qp_smtp_expect($socket, int $code): bool
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return (int) substr($response, 0, 3) === $code;
}
