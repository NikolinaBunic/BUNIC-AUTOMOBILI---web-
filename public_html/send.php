<?php
/*
 * Šalje upit s web stranice na e-poštu radionice preko SMTP-a
 * (hosting je isključio PHP funkciju mail()).
 * Podaci za prijavu (lozinka) su u posebnoj datoteci send-config.php,
 * koja stoji IZVAN public_html, da je nitko ne može otvoriti preko weba.
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function out($ok, $msg = '', $code = 200, $extra = []) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- postavke ---------- */
$cfgFile = null;
foreach ([dirname(__DIR__) . '/send-config.php', __DIR__ . '/send-config.php'] as $f) {
    if (is_file($f)) { $cfgFile = $f; break; }
}
$CFG = $cfgFile ? (include $cfgFile) : [];
if (!is_array($CFG)) $CFG = [];
$CFG += [
    'primatelj'  => 'bunic.limarija@gmail.com',
    'posiljatelj'=> 'web@bunic-automobili.com',
    'smtp_host'  => 'mail.bunic-automobili.com',
    'smtp_port'  => 465,
    'smtp_user'  => 'web@bunic-automobili.com',
    'smtp_pass'  => '',
    'provjeri_certifikat' => true,
];

/* ---------- mali SMTP klijent ---------- */
function smtp_send($cfg, $to, $subjectEnc, $headers, $body, &$err, $onlyAuth = false) {
    $err = '';
    $port = (int)$cfg['smtp_port'];
    $ctx = stream_context_create(['ssl' => [
        'verify_peer' => (bool)$cfg['provjeri_certifikat'],
        'verify_peer_name' => (bool)$cfg['provjeri_certifikat'],
        'allow_self_signed' => !$cfg['provjeri_certifikat'],
    ]]);
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $cfg['smtp_host'] . ':' . $port;
    $s = @stream_socket_client($remote, $eno, $estr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) { $err = "Spajanje na $remote nije uspjelo: $estr"; return false; }
    stream_set_timeout($s, 15);
    $read = function () use ($s) {
        $data = '';
        while (($line = fgets($s, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') break;
        }
        return $data;
    };
    $cmd = function ($c, $expect) use ($s, $read, &$err) {
        if ($c !== null) fwrite($s, $c . "\r\n");
        $r = $read();
        if ((int)substr($r, 0, 3) !== $expect) { $err = trim($r) ?: 'Nema odgovora poslužitelja'; return false; }
        return true;
    };
    $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!$cmd(null, 220)) return false;
    if (!$cmd("EHLO $host", 250)) return false;
    if ($port === 587) {
        if (!$cmd('STARTTLS', 220)) return false;
        if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $err = 'STARTTLS nije uspio'; return false; }
        if (!$cmd("EHLO $host", 250)) return false;
    }
    if (!$cmd('AUTH LOGIN', 334)) return false;
    if (!$cmd(base64_encode($cfg['smtp_user']), 334)) return false;
    if (!$cmd(base64_encode($cfg['smtp_pass']), 235)) { $err = 'Prijava nije uspjela (provjerite lozinku): ' . $err; return false; }
    if ($onlyAuth) { $cmd('QUIT', 221); fclose($s); return true; }
    if (!$cmd('MAIL FROM:<' . $cfg['posiljatelj'] . '>', 250)) return false;
    if (!$cmd('RCPT TO:<' . $to . '>', 250)) return false;
    if (!$cmd('DATA', 354)) return false;
    $msg  = 'Date: ' . date('r') . "\r\n";
    $msg .= 'To: <' . $to . ">\r\n";
    $msg .= 'Subject: ' . $subjectEnc . "\r\n";
    $msg .= $headers . "\r\n";
    $msg .= preg_replace('/^\./m', '..', str_replace(["\r\n", "\r", "\n"], "\r\n", $body)) . "\r\n.";
    if (!$cmd($msg, 250)) return false;
    $cmd('QUIT', 221);
    fclose($s);
    return true;
}

/* ---------- provjera: otvorite send.php?provjera=1 u pregledniku ---------- */
if (isset($_GET['provjera'])) {
    $res = [
        'php' => PHP_VERSION,
        'postavke_pronadjene' => (bool)$cfgFile,
        'lozinka_upisana' => $CFG['smtp_pass'] !== '',
        'smtp_posluzitelj' => $CFG['smtp_host'] . ':' . $CFG['smtp_port'],
        'openssl' => extension_loaded('openssl'),
        'spajanje_dopusteno' => function_exists('stream_socket_client'),
    ];
    if ($res['lozinka_upisana'] && $res['spajanje_dopusteno']) {
        // samo prijava na SMTP, bez slanja poruke
        $err = '';
        $res['prijava_smtp'] = smtp_send($CFG, '', '', '', '', $err, true) ? 'uspjela' : $err;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Samo POST.', 405);

// zamka za spam-robote
if (!empty($_POST['web'])) out(true);

// najviše 5 upita po IP adresi u 10 minuta
$ip   = $_SERVER['REMOTE_ADDR'] ?? 'x';
$file = sys_get_temp_dir() . '/bunic_upit_' . md5($ip);
$now  = time();
$hits = [];
if (is_file($file)) {
    $hits = array_filter(array_map('intval', explode(',', (string)@file_get_contents($file))), function ($t) use ($now) { return $t > $now - 600; });
}
if (count($hits) >= 5) out(false, 'Previše upita. Pokušajte malo kasnije ili nazovite 099 690 7562.', 429);

function field($k, $max) {
    $v = trim((string)($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
    return mb_substr($v, 0, $max);
}
function oneLine($v) { return trim(preg_replace('/[\r\n]+/', ' ', $v)); }

$ime    = oneLine(field('ime', 120));
$email  = oneLine(field('email', 200));
$tel    = oneLine(field('telefon', 40));
$vozilo = oneLine(field('vozilo', 120));
$opis   = field('opis', 4000);

if (mb_strlen($ime) < 2)                         out(false, 'Upišite ime i prezime.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL))  out(false, 'Upišite ispravnu e-poštu.', 422);
if (strlen(preg_replace('/\D/', '', $tel)) < 6)  out(false, 'Upišite ispravan broj telefona.', 422);
if (mb_strlen($vozilo) < 2)                      out(false, 'Upišite model vozila ili registraciju.', 422);
if (mb_strlen($opis) < 5)                        out(false, 'Opišite što treba napraviti.', 422);

if ($CFG['smtp_pass'] === '') out(false, 'Slanje nije postavljeno (nema lozinke u send-config.php).', 500);

$hits[] = $now;
@file_put_contents($file, implode(',', $hits));

$subject = '=?UTF-8?B?' . base64_encode('Upit s weba: ' . $vozilo) . '?=';
$body  = "Novi upit sa stranice bunic-automobili.com\n\n";
$body .= "Ime: $ime\nE-pošta: $email\nTelefon: $tel\nVozilo: $vozilo\n\nŠto treba napraviti:\n$opis\n\n";
$body .= "Za odgovor kupcu samo kliknite Odgovori.\n";

$headers  = 'From: =?UTF-8?B?' . base64_encode('Bunić automobili web') . '?= <' . $CFG['posiljatelj'] . ">\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . substr(strrchr($CFG['posiljatelj'], '@'), 1) . ">\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit";

$err = '';
if (!smtp_send($CFG, $CFG['primatelj'], $subject, $headers, $body, $err)) {
    @error_log('Bunić web upit, SMTP: ' . $err);
    out(false, 'Slanje nije uspjelo. ' . $err, 500);
}
out(true);
