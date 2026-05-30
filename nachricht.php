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
$location = trim($_POST['location'] ?? '');
$context = trim($_POST['context'] ?? '');
$attachment = $_FILES['attachment'] ?? null;

if (empty($message) && empty($location) && empty($attachment['name'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Bitte eine Nachricht eingeben, einen Standort teilen oder einen Anhang auswählen.'
    ]);
    exit;
}

if (mb_strlen($message) > 5000 || mb_strlen($contact) > 1000 || mb_strlen($location) > 1000 || mb_strlen($context) > 1000) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Die Eingabe ist zu lang.'
    ]);
    exit;
}

$to = 'hallo@irkafirka.de';
$subject = 'Neue Nachricht über irkafirka.de';

$body = "NEUE NACHRICHT ÜBER IRKAFIRKA.DE\n\n";

if (!empty($context)) {
    $body .= "Bezug:\n";
    $body .= $context . "\n\n";
}

if (!empty($message)) {
    $body .= "Nachricht:\n";
    $body .= $message . "\n\n";
}

if (!empty($contact)) {
    $body .= "Kontakt für Rückfragen:\n";
    $body .= $contact . "\n\n";
}

if (!empty($location)) {
    $body .= "Standort:\n";
    $body .= $location . "\n\n";
}

$body .= "-------------------------\n";
$body .= 'Zeitpunkt: ' . date('d.m.Y H:i:s') . "\n";
$body .= 'IP-Adresse: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt') . "\n";

$headers = [];
$headers[] = 'From: irkafirka.de <noreply@irkafirka.de>';
$headers[] = 'Reply-To: hallo@irkafirka.de';
$headers[] = 'X-Priority: 3';

$hasAttachment = false;
$attachmentContent = '';
$attachmentName = '';
$attachmentType = '';

if ($attachment && is_array($attachment) && ($attachment['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (($attachment['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Der Anhang konnte nicht verarbeitet werden.'
        ]);
        exit;
    }

    if (($attachment['size'] ?? 0) > 8 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Der Anhang ist zu groß. Bitte maximal 8 MB hochladen.'
        ]);
        exit;
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/heic' => 'heic',
        'image/heif' => 'heif',
        'application/pdf' => 'pdf'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedType = $finfo->file($attachment['tmp_name']);

    if (!isset($allowedTypes[$detectedType])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Bitte nur Bilddateien oder PDF-Dateien hochladen.'
        ]);
        exit;
    }

    $originalName = basename($attachment['name'] ?? 'anhang');
    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        $safeName = 'anhang.' . $allowedTypes[$detectedType];
    }

    $attachmentContent = chunk_split(base64_encode(file_get_contents($attachment['tmp_name'])));
    $attachmentName = $safeName;
    $attachmentType = $detectedType;
    $hasAttachment = true;
}

if ($hasAttachment) {
    $boundary = 'irka-firka-' . bin2hex(random_bytes(16));

    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';

    $mailBody = "--{$boundary}\r\n";
    $mailBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $mailBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $mailBody .= $body . "\r\n";

    $mailBody .= "--{$boundary}\r\n";
    $mailBody .= "Content-Type: {$attachmentType}; name=\"{$attachmentName}\"\r\n";
    $mailBody .= "Content-Transfer-Encoding: base64\r\n";
    $mailBody .= "Content-Disposition: attachment; filename=\"{$attachmentName}\"\r\n\r\n";
    $mailBody .= $attachmentContent . "\r\n";
    $mailBody .= "--{$boundary}--";
} else {
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $mailBody = $body;
}

$success = mail(
    $to,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $mailBody,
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
