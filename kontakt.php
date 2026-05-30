<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Ungültige Anfrage.'
    ]);
    exit;
}

$message = trim($_POST['message'] ?? '');
$contact = trim($_POST['contact'] ?? '');

if (empty($message)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Bitte eine Nachricht eingeben.'
    ]);
    exit;
}

if (mb_strlen($message) > 5000 || mb_strlen($contact) > 1000) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Die Eingabe ist zu lang.'
    ]);
    exit;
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
    echo json_encode([
        'success' => true,
        'message' => 'Nachricht erfolgreich gesendet.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Versand fehlgeschlagen.'
    ]);
}
