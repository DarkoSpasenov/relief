<?php
/* Le Relief — réception du brief client (lerelief.ch/brief/)
   Reçoit le brief en JSON et l'envoie par e-mail à info@lerelief.ch.
   Destinataire fixe : impossible de s'en servir pour écrire à quelqu'un d'autre. */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

const DEST = 'info@lerelief.ch';
const FROM = 'info@lerelief.ch';

function out(int $code, array $data): void { http_response_code($code); echo json_encode($data); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false]);

// uniquement depuis le site
$origin = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
$host = parse_url($origin, PHP_URL_HOST) ?: '';
if (!in_array($host, ['lerelief.ch', 'www.lerelief.ch'], true)) out(403, ['ok' => false]);

$raw = file_get_contents('php://input', false, null, 0, 3000000);
$data = json_decode($raw ?: '', true);
if (!is_array($data) || count($data) > 120) out(400, ['ok' => false]);

// PDF du brief généré dans la page (facultatif)
$pdf = null;
if (!empty($data['_pdf']) && is_string($data['_pdf'])) {
    $bin = base64_decode($data['_pdf'], true);
    if ($bin !== false && strlen($bin) < 2000000 && strncmp($bin, '%PDF', 4) === 0) $pdf = $bin;
}
$pdfName = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)($data['_pdf_name'] ?? 'Brief-Le-Relief.pdf'));
if (!preg_match('/\.pdf$/', $pdfName)) $pdfName .= '.pdf';
unset($data['_pdf'], $data['_pdf_name']);
if (!empty($data['_site_web'])) out(200, ['ok' => true]); // pot de miel anti-robots

// au plus 20 envois par heure et par adresse IP
$ip = $_SERVER['REMOTE_ADDR'] ?? '0';
$f = rtrim(sys_get_temp_dir(), '/') . '/lerelief-brief-' . md5($ip);
$hits = array_filter(array_map('intval', @file($f) ?: []), fn($t) => $t > time() - 3600);
if (count($hits) >= 20) out(429, ['ok' => false]);
$hits[] = time();
@file_put_contents($f, implode("\n", $hits));

$clean = fn($s) => trim(str_replace(["\r\n", "\r"], "\n", mb_substr((string)$s, 0, 5000)));
$oneline = fn($s) => trim(preg_replace('/[\r\n\t]+/', ' ', mb_substr((string)$s, 0, 200)));

$subject = $oneline($data['_subject'] ?? 'Brief client');
if ($subject === '') $subject = 'Brief client';

$body = "Nouveau brief client rempli sur lerelief.ch/brief/\n";
$section = '';
foreach ($data as $k => $v) {
    if (!is_string($k) || $k === '' || $k[0] === '_' || $k === 'type' || $k === 'email_client') continue;
    if (is_array($v)) $v = implode(', ', array_map('strval', $v));
    $k = $oneline($k);
    $parts = explode(' — ', $k, 2);
    if (count($parts) === 2) {
        if ($parts[0] !== $section) { $section = $parts[0]; $body .= "\n== " . mb_strtoupper($section) . " ==\n"; }
        $k = $parts[1];
    }
    $v = $clean($v);
    $body .= (strpos($v, "\n") !== false) ? "$k :\n  " . str_replace("\n", "\n  ", $v) . "\n" : "$k : $v\n";
}
$body .= "\n--\nEnvoyé depuis le formulaire de brief, le " . date('d.m.Y à H:i') . "\n";

$headers = [
    'From: Le Relief - Brief <' . FROM . '>',
    'MIME-Version: 1.0',
];
if ($pdf !== null) {
    $b = 'brief-' . bin2hex(random_bytes(12));
    $headers[] = 'Content-Type: multipart/mixed; boundary="' . $b . '"';
    $body = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($body . "\nLe brief complet est en PDF dans la pièce jointe.\n"))
          . "--$b\r\nContent-Type: application/pdf; name=\"$pdfName\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$pdfName\"\r\n\r\n"
          . chunk_split(base64_encode($pdf))
          . "--$b--\r\n";
} else {
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';
}
$reply = $oneline($data['email_client'] ?? '');
if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $reply;

$ok = mail(DEST, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . FROM);
// copie à la personne qui a rempli le brief (adresses fixes de l'équipe)
const EQUIPE = [
    'Maik Hufschmid'   => 'maik.hufschmid@lerelief.ch',
    'Boris Stankovski' => 'boris.stankovski@lerelief.ch',
    'Darko Spasenov'   => 'darko.spasenov@lerelief.ch',
];
$qui = $oneline($data['0. Rendez-vous — Brief rempli par'] ?? '');
if ($ok && isset(EQUIPE[$qui])) {
    $h2 = array_values(array_filter($headers, fn($h) => stripos($h, 'Reply-To:') !== 0));
    if ($reply !== '' && filter_var($reply, FILTER_VALIDATE_EMAIL)) $h2[] = 'Reply-To: ' . $reply;
    mail(EQUIPE[$qui], '=?UTF-8?B?' . base64_encode('Copie — ' . $subject) . '?=', $body, implode("\r\n", $h2), '-f' . FROM);
}
out($ok ? 200 : 500, ['ok' => $ok]);
