<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function jsonResponse(bool $success, string $message, int $status = 200, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

function postString(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(false, 'Ungültige Anfrage.', 405);
}

$message = postString('message');
$contact = postString('contact');
$website = postString('website');
$captchaFirst = postString('captcha_first');
$captchaSecond = postString('captcha_second');
$captchaAnswer = postString('captcha_answer');
$formStartedAt = postString('form_started_at');

// Bots füllen dieses für Menschen unsichtbare Feld häufig automatisch aus.
if ($website !== '') {
    jsonResponse(true, 'Nachricht erfolgreich gesendet.');
}

$now = time();
$firstNumber = (int) $captchaFirst;
$secondNumber = (int) $captchaSecond;
$startedAt = (int) $formStartedAt;

$challengeIsValid = preg_match('/^[2-9]$/', $captchaFirst)
    && preg_match('/^[2-9]$/', $captchaSecond)
    && preg_match('/^\d{1,2}$/', $captchaAnswer)
    && preg_match('/^\d{9,11}$/', $formStartedAt)
    && $startedAt <= $now - 2
    && $startedAt >= $now - 7200
    && (int) $captchaAnswer === $firstNumber + $secondNumber;

if (!$challengeIsValid) {
    jsonResponse(false, 'Bitte löse die neue Sicherheitsfrage.', 400, [
        'error_code' => 'captcha_invalid'
    ]);
}

if (empty($message)) {
    jsonResponse(false, 'Bitte eine Nachricht eingeben.', 400);
}

if (mb_strlen($message) > 5000 || mb_strlen($contact) > 1000) {
    jsonResponse(false, 'Die Eingabe ist zu lang.', 400);
}

$to = 'hallo@irkafirka.de';
$subject = 'IRKA-FIRKA WURDE GEFUNDEN!';

$body = "DRINGENDE MELDUNG\n\n";
$body .= "Irka-Firka wurde gefunden oder es wurde ein wichtiger Hinweis übermittelt.\n\n";
$body .= "Nachricht:\n";
$body .= $message;
$body .= "\n\n";

if (!empty($contact)) {
    $body .= "Kontakt für Rückfragen:\n";
    $body .= $contact . "\n\n";
}

$body .= "-------------------------\n";
$body .= 'Zeitpunkt: ' . date('d.m.Y H:i:s') . "\n";
$body .= 'IP-Adresse: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt') . "\n";

$headers = [];
$headers[] = 'From: irkafirka.de <noreply@irkafirka.de>';
$headers[] = 'Reply-To: hallo@irkafirka.de';
$headers[] = 'Content-Type: text/plain; charset=UTF-8';
$headers[] = 'X-Priority: 1';
$headers[] = 'X-MSMail-Priority: High';
$headers[] = 'Importance: High';

$success = mail(
    $to,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    implode("\r\n", $headers)
);

if ($success) {
    jsonResponse(true, 'Nachricht erfolgreich gesendet.');
} else {
    jsonResponse(false, 'Versand fehlgeschlagen.', 500);
}
