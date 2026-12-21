<?php
declare(strict_types=1);

header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
session_name('securelink_visit');
session_start([
    'use_strict_mode' => 1,
    'cookie_secure' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);
$es = ($_GET['lang'] ?? '') === 'es';
$here = '/request-visit.php' . ($es ? '?lang=es' : '');
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function input(string $key, int $max): string {
    $v = $_POST[$key] ?? '';
    if (!is_string($v) || strlen($v) > $max || !preg_match('//u', $v)) {
        return '';
    }
    return trim($v);
}
$fields = ['business' => '', 'town' => '', 'phone' => '', 'issue' => ''];
$error = '';
if ($method === 'POST') {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8192) {
        http_response_code(413);
        exit;
    }
    $token = input('token', 64);
    if (!isset($_SESSION['token']) || !hash_equals($_SESSION['token'], $token)) {
        http_response_code(400);
        $error = $es ? 'La sesión venció. Llena y envía el formulario de nuevo.' : 'The session expired. Please fill in and submit the form again.';
    } else {
        $fields = ['business' => input('business', 320), 'town' => input('town', 240), 'phone' => input('phone', 32), 'issue' => input('issue', 2400)];
        $digits = preg_replace('/\D/', '', $fields['phone']);
        $bot = !is_string($_POST['website'] ?? '') || ($_POST['website'] ?? '') !== '';
        if ($bot || in_array('', $fields, true) || !preg_match('/\A[+0-9(). -]{7,32}\z/', $fields['phone']) || !preg_match('/\A1?[0-9]{10}\z/', $digits)) {
            http_response_code(422);
            $error = $es ? 'Revisa los campos y usa un teléfono de EE. UU. de 10 dígitos.' : 'Check all fields and enter a 10-digit U.S. phone number.';
        } elseif (time() - (int)($_SESSION['last_attempt'] ?? 0) < 60) {
            http_response_code(429);
            header('Retry-After: 60');
            $error = $es ? 'Espera un minuto antes de volver a enviar.' : 'Wait one minute before submitting again.';
        } else {
            $_SESSION['last_attempt'] = time();
            $ref = 'SL-' . strtoupper(bin2hex(random_bytes(5)));
            $body = "POS Ready visit request\nReference: {$ref}\n";
            foreach (['business'=>'Business','town'=>'Town','phone'=>'Phone','issue'=>'Checkout issue'] as $key => $label) {
                $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $fields[$key]);
                $body .= $label . ': ' . $value . "\n";
            }
            $headers = [
                'From' => 'SecureLink Website <info@securelink-llc.com>',
                'MIME-Version' => '1.0',
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Content-Transfer-Encoding' => 'quoted-printable',
            ];
            $accepted = function_exists('mail') && @mail(
                'info@securelink-llc.com',
                'SecureLink POS Ready request ' . $ref,
                quoted_printable_encode(str_replace("\n", "\r\n", $body)),
                $headers
            );
            if ($accepted) {
                $_SESSION['confirmation'] = $ref;
                unset($_SESSION['token']);
                session_write_close();
                header('Location: ' . $here, true, 303);
                exit;
            }
            http_response_code(503);
            $error = $es ? 'No pudimos enviar tu solicitud. Llama o escríbenos directamente.' : 'We could not send your request. Please call or email us directly.';
        }
    }
}
$confirmation = $method === 'GET' ? ($_SESSION['confirmation'] ?? '') : '';
if ($confirmation !== '') {
    unset($_SESSION['confirmation']);
}
$_SESSION['token'] = $_SESSION['token'] ?? bin2hex(random_bytes(32));
$token = $_SESSION['token'];
session_write_close();
$title = $es ? 'Solicita una visita POS Ready' : 'Request a POS Ready visit';
?>
<!doctype html>
<html lang="<?= $es ? 'es' : 'en' ?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> | SecureLink</title>
<style>
:root{color-scheme:dark;--bg:#0b1724;--panel:#112433;--text:#f6f9fc;--muted:#c4d4df;--mint:#77efc1;--edge:#527782}*{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at 88% 5%,#173a42,transparent 40%),var(--bg);color:var(--text);font:1rem/1.55 system-ui,sans-serif}main{width:min(650px,calc(100% - 32px));margin:clamp(24px,6vw,72px) auto}nav{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.75rem;margin-bottom:18px}a{color:var(--mint);text-underline-offset:3px}.panel{background:var(--panel);border:1px solid var(--edge);padding:clamp(19px,5vw,34px);border-radius:20px}h1{font-size:clamp(1.9rem,6vw,3rem);line-height:1.08;margin:0 0 12px;letter-spacing:-.035em}.lead,.note{color:var(--muted)}label{display:block;font-weight:700;margin-top:.9rem}input,textarea,button{font:inherit;border-radius:8px;min-height:44px}input,textarea{display:block;width:100%;border:1px solid var(--edge);background:var(--bg);color:var(--text);padding:.6rem;margin-top:4px}textarea{resize:vertical;min-height:108px}button{width:100%;margin-top:1.1rem;border:0;background:var(--mint);color:#071c16;font-weight:800;cursor:pointer;padding:.7rem}button:hover{background:#a0f8d8}:focus-visible{outline:3px solid #ffd68a;outline-offset:3px}.error{color:#ffd2be;border-left:3px solid #ffac8c;padding-left:.65rem}.pair{display:grid;grid-template-columns:1fr 1fr;gap:.85rem}.trap{display:none}@media(max-width:480px){.pair{grid-template-columns:1fr;gap:0}}
</style>
<main>
<nav aria-label="<?= $es ? 'Navegación' : 'Navigation' ?>"><a href="/">SecureLink</a><a href="<?= $es ? '/request-visit.php' : '/request-visit.php?lang=es' ?>" lang="<?= $es ? 'en' : 'es' ?>"><?= $es ? 'English' : 'Español' ?></a></nav>
<section class="panel" aria-labelledby="title">
<h1 id="title"><?= h($title) ?></h1>
<?php if ($confirmation !== ''): ?>
<p role="status"><?= $es ? 'Solicitud enviada. Te contactaremos para confirmar disponibilidad.' : 'Request submitted. We’ll contact you to confirm availability.' ?></p>
<p><?= $es ? 'Referencia:' : 'Reference:' ?> <strong><?= h($confirmation) ?></strong></p>
<?php else: ?>
<p class="lead"><?= $es ? 'Visita de $299 por local en Nassau y Suffolk. Confirmamos disponibilidad antes de cobrar.' : '$299 per location in Nassau and Suffolk. We confirm availability before any charge.' ?></p>
<?php if ($error !== ''): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
<form method="post" action="<?= h($here) ?>">
<input type="hidden" name="token" value="<?= h($token) ?>">
<div class="trap" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
<label><?= $es ? 'Nombre del negocio' : 'Business name' ?><input name="business" autocomplete="organization" required maxlength="80" value="<?= h($fields['business']) ?>"></label>
<div class="pair">
<label><?= $es ? 'Ciudad o localidad' : 'Town' ?><input name="town" autocomplete="address-level2" required maxlength="60" value="<?= h($fields['town']) ?>"></label>
<label><?= $es ? 'Teléfono de contacto' : 'Contact phone' ?><input type="tel" name="phone" autocomplete="tel" required maxlength="32" value="<?= h($fields['phone']) ?>"></label>
</div>
<label><?= $es ? '¿Qué falla en caja o qué quieres probar?' : 'What’s failing at checkout, or what would you like tested?' ?><textarea name="issue" aria-describedby="privacy-note" required maxlength="600"><?= h($fields['issue']) ?></textarea></label>
<p class="note" id="privacy-note"><?= $es ? 'Usamos estos datos para responder a tu solicitud. No incluyas números de tarjeta ni contraseñas.' : 'We use these details to respond to your request. Do not include card numbers or passwords.' ?></p>
<button type="submit"><?= $es ? 'Enviar solicitud' : 'Send request' ?></button>
</form>
<?php endif; ?>
<p class="note"><a href="tel:+16319911423">(631) 991-1423</a> · <a href="mailto:info@securelink-llc.com">info@securelink-llc.com</a></p>
</section>
</main>
</html>
