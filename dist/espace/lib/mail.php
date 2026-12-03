<?php
/* Envoi du brief par e-mail (même format que /brief/envoi.php) :
   à info@lerelief.ch, avec copie à la personne connectée qui l'a rempli. */
declare(strict_types=1);

const MAIL_DEST = 'info@lerelief.ch';
const MAIL_FROM = 'info@lerelief.ch';

function brief_mail_body(array $fields): string
{
    $one = fn($s) => trim(preg_replace('/[\r\n\t]+/', ' ', mb_substr((string)$s, 0, 200)));
    $body = "Nouveau brief client rempli dans l'espace équipe (lerelief.ch/espace/)\n";
    $section = '';
    foreach ($fields as $k => $v) {
        $k = $one($k);
        $parts = explode(' — ', $k, 2);
        if (count($parts) === 2) {
            if ($parts[0] !== $section) { $section = $parts[0]; $body .= "\n== " . mb_strtoupper($section) . " ==\n"; }
            $k = $parts[1];
        }
        $v = trim(str_replace(["\r\n", "\r"], "\n", (string)$v));
        $body .= (strpos($v, "\n") !== false) ? "$k :\n  " . str_replace("\n", "\n  ", $v) . "\n" : "$k : $v\n";
    }
    return $body . "\n--\nEnvoyé depuis l'espace équipe Le Relief, le " . date('d.m.Y à H:i') . "\n";
}

function send_brief_mail(string $subject, array $fields, ?string $pdf, string $pdfName, ?string $replyTo, ?string $copyTo): bool
{
    $body = brief_mail_body($fields);
    $headers = ['From: Le Relief - Brief <' . MAIL_FROM . '>', 'MIME-Version: 1.0'];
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
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $replyTo;
    if (cfg('dev')) { @file_put_contents(cfg('data_dir') . '/mail.log', date('c') . " $subject → " . MAIL_DEST . ($copyTo ? " + $copyTo" : '') . "\n", FILE_APPEND); return true; }
    $enc = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
    $ok = mail(MAIL_DEST, $enc($subject), $body, implode("\r\n", $headers), '-f' . MAIL_FROM);
    if ($ok && $copyTo && filter_var($copyTo, FILTER_VALIDATE_EMAIL) && strcasecmp($copyTo, MAIL_DEST) !== 0) {
        mail($copyTo, $enc('Copie — ' . $subject), $body, implode("\r\n", $headers), '-f' . MAIL_FROM);
    }
    return $ok;
}
