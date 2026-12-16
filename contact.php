<?php
/*
 * pittpc.com - the contact form's handler. The only PHP on the site.
 *
 * The page sends the form here in the background (assets/js/site.js):
 *
 *   GET  contact.php?start=1   hands the form a signed start time
 *   POST contact.php           checks the message and emails it to $contact['notify_to']
 *
 * Settings are just below. This server's own values - the mail server and its
 * password above all - go in contact.local.php next to this file (copy
 * contact.local.example.php). It is read last, so what it sets wins.
 *
 * The address messages go to is only ever in these PHP files, never on the page,
 * so there is nothing for an address-harvesting bot to find.
 *
 * Keeping form spam out, without a captcha:
 *   - a hidden box that people never see and bots fill in
 *   - a start time signed with $contact['form_secret']: a form with no valid start
 *     time, or one sent back sooner than 'min_seconds' after it started, is refused
 *   - our company name, typed by the visitor ($contact['check_word'])
 *   - at most 'max_per_hour' messages from one address, at most 'max_links' links in
 *     a message, and the same message sent twice is emailed once
 *
 * Mail goes out through PHPMailer (libs/PHPMailer), as on itflow.org.
 */

// ---------------------------------------------------------------------------
// The form
// ---------------------------------------------------------------------------
$contact = [
    'notify_to'    => ['support@pittpc.com'],   // who gets the messages - one address or more
    'subject'      => 'Website message',        // the email's subject starts with this
    'check_word'   => 'PittPC',                 // what the visitor types to show they're a person; '' asks for nothing
    'form_secret'  => '',                       // signs the start time; '' keeps a random one in the server's temp folder
    'min_seconds'  => 4,                        // a form sent back faster than this is a bot
    'max_age'      => 7200,                     // a form open longer than this (seconds) is asked to send again
    'max_per_hour' => 10,                       // messages taken from one address in an hour
    'max_links'    => 3,                        // links allowed in a message
    'dry_run'      => false,                    // true: nothing is emailed; each message is written to the log instead
    'log_file'     => '',                       // a line for each form sent; '' sends it to PHP's error log
    'phone'        => '(412) 500-9434',         // given to the visitor when something goes wrong
];

// ---------------------------------------------------------------------------
// Mail - how the messages are sent
// ---------------------------------------------------------------------------
$mail = [
    'transport'  => 'smtp',             // 'smtp', or 'mail' for the server's own mail() - the rest is then ignored
    'host'       => '',                 // e.g. 'mail.pittpc.com'
    'port'       => 587,
    'encryption' => 'tls',              // 'tls' (STARTTLS, usually 587), 'ssl' (usually 465) or '' (none, port 25)
    'username'   => '',                 // e.g. 'no-reply@pittpc.com'
    'password'   => '',                 // set it in contact.local.php
    'from_email' => '',                 // e.g. 'no-reply@pittpc.com'
    'from_name'  => 'PittPC website',
    'timeout'    => 15,                 // seconds to wait for the mail server
];

if (is_file(__DIR__ . '/contact.local.php')) {
    require __DIR__ . '/contact.local.php';
}

// ---------------------------------------------------------------------------

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/** The folder for the secret, the per-address counts and the sent-once marks. */
function contactStore() {
    $dir = rtrim(sys_get_temp_dir(), '/') . '/pittpc-contact';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/** The secret the start time is signed with: the configured one, else a random one kept in the temp folder. */
function contactSecret() {
    global $contact;
    $secret = (string) ($contact['form_secret'] ?? '');
    if ($secret !== '') {
        return $secret;
    }
    $file = contactStore() . '/secret';
    $kept = is_file($file) ? trim((string) @file_get_contents($file)) : '';
    if (strlen($kept) < 32) {
        $kept = bin2hex(random_bytes(32));
        if (@file_put_contents($file, $kept, LOCK_EX) === false) {
            // The temp folder can't be written, so a random secret would be gone by the
            // next request and every form would be refused. Use one that stays the same.
            static $warned = false;
            if (!$warned) {
                $warned = true;
                contactLog('the temp folder is not writable; set $contact[\'form_secret\'] in contact.local.php');
            }
            return hash('sha256', __FILE__ . '|' . @filemtime(__FILE__) . '|' . @fileinode(__FILE__) . '|' . php_uname('n'));
        }
        @chmod($file, 0600);
    }
    return $kept;
}

/** A line in the log: $contact['log_file'], or PHP's error log when that is '' or can't be written. */
function contactLog($line) {
    global $contact;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . ($_SERVER['REMOTE_ADDR'] ?? '-') . ' ' . $line;
    $file = (string) ($contact['log_file'] ?? '');
    if ($file === '' || @file_put_contents($file, $line . "\n", FILE_APPEND | LOCK_EX) === false) {
        error_log('pittpc.com contact form: ' . $line);
    }
}

/** Answer and stop: JSON for the page's script, a small page for anything else. */
function contactAnswer($ok, $message, $status = 200, $restart = false) {
    http_response_code($status);
    if (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message, 'restart' => $restart]);
        exit;
    }
    header('Content-Type: text/html; charset=utf-8');
    $text = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>PittPC</title><link rel="stylesheet" href="assets/css/site.css"></head>'
        . '<body><main class="band"><div class="wrap"><h2>' . ($ok ? 'Thank you' : 'That did not send') . '</h2>'
        . '<p class="lead" style="margin-top:1rem">' . $text . '</p>'
        . '<p style="margin-top:1.5rem"><a class="btn btn-ink" href="./#contact">Back to the site</a></p></div></main></body></html>';
    exit;
}

/** One posted field: trimmed, control characters out, cut to $max; one line unless $lines. */
function contactField($name, $max, $lines = false) {
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace($lines ? '/[^\P{C}\n\t]/u' : '/\p{C}/u', $lines ? '' : ' ', $value) ?? '';
    return mb_substr(trim($value), 0, $max);
}

/** A word as typed, for comparing: letters and digits only, lower case. */
function contactWord($word) {
    return strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $word) ?? '');
}

/**
 * Send a plain-text email. True on success; on failure false, with the mail
 * server's reason in the log (never shown to visitors).
 */
function contactSendMail($to, $subject, $body, $reply_to = '') {
    global $mail;
    require_once __DIR__ . '/libs/PHPMailer/Exception.php';
    require_once __DIR__ . '/libs/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/libs/PHPMailer/SMTP.php';

    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        if (($mail['transport'] ?? 'smtp') === 'smtp') {
            // Wait this long at most - for connecting and for each reply
            $timeout = max(1, (int) ($mail['timeout'] ?? 15));
            $mailer->isSMTP();
            $mailer->Host    = $mail['host'];
            $mailer->Port    = (int) $mail['port'];
            $mailer->Timeout = $timeout;
            $mailer->getSMTPInstance()->Timelimit = $timeout;

            $encryption = strtolower((string) ($mail['encryption'] ?? ''));
            if ($encryption === 'ssl') {
                $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mailer->SMTPSecure  = '';
                $mailer->SMTPAutoTLS = false;
            }
            if (($mail['username'] ?? '') !== '') {
                $mailer->SMTPAuth = true;
                $mailer->Username = $mail['username'];
                $mailer->Password = $mail['password'];
            }
        } else {
            $mailer->isMail();
        }

        $mailer->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
        $mailer->setFrom($mail['from_email'], $mail['from_name'] ?? '');
        foreach ((array) $to as $address) {
            $mailer->addAddress($address);
        }
        if ($reply_to !== '' && PHPMailer\PHPMailer\PHPMailer::validateAddress($reply_to)) {
            $mailer->addReplyTo($reply_to);
        }
        $mailer->isHTML(false);
        $mailer->Subject = $subject;
        $mailer->Body    = $body;
        return $mailer->send();
    } catch (PHPMailer\PHPMailer\Exception $ex) {
        contactLog('mail failed: ' . $mailer->ErrorInfo);
        return false;
    }
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$phone = (string) $contact['phone'];
$min_seconds = max(0, (int) $contact['min_seconds']);

// --- The form asks for its start time ---------------------------------------
if ($method === 'GET') {
    if (isset($_GET['start'])) {
        $ts = time();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ts' => $ts, 'sig' => hash_hmac('sha256', (string) $ts, contactSecret()), 'wait' => $min_seconds]);
        exit;
    }
    header('Location: ./#contact');
    exit;
}
if ($method !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit;
}

// --- A message ---------------------------------------------------------------

// Sent from another site's page: not ours
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '' && strcasecmp((string) parse_url($origin, PHP_URL_HOST), (string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) !== 0) {
    contactLog('refused: posted from ' . $origin);
    contactAnswer(false, 'That did not send. Please call ' . $phone . '.', 403);
}

// The hidden box is filled in: a bot. It is told all is well, and nothing is sent.
if (contactField('subject', 200) !== '') {
    contactLog('dropped: hidden box filled in, from ' . contactField('email', 254));
    contactAnswer(true, 'Thanks. Your message is on its way.');
}

// The signed start time
$ts = (string) ($_POST['ts'] ?? '');
$sig = (string) ($_POST['sig'] ?? '');
if ($ts === '' || !ctype_digit($ts) || !hash_equals(hash_hmac('sha256', $ts, contactSecret()), $sig)) {
    contactLog('refused: no valid start time');
    contactAnswer(false, 'Please press Send message once more.', 400, true);
}
$age = time() - (int) $ts;
if ($age > (int) $contact['max_age']) {
    contactAnswer(false, 'This form was open for a long while. Please press Send message once more.', 400, true);
}
if ($age < $min_seconds) {
    contactLog('refused: sent back after ' . $age . 's');
    contactAnswer(false, 'That was quick. Give it a few seconds and press Send message again.', 400);
}

$name     = contactField('name', 100);
$business = contactField('business', 150);
$email    = contactField('email', 254);
$phone_in = contactField('phone', 40);
$message  = contactField('message', 5000, true);

if ($name === '') {
    contactAnswer(false, 'Please tell us your name.', 422);
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    contactAnswer(false, 'That email address does not look right. Please check it.', 422);
}
if (mb_strlen($message) < 5) {
    contactAnswer(false, 'Please tell us how we can help.', 422);
}
$check_word = (string) $contact['check_word'];
if ($check_word !== '' && contactWord(contactField('check', 40)) !== contactWord($check_word)) {
    contactAnswer(false, 'Please type our company name, ' . $check_word . ', in the last box.', 422);
}
if (preg_match_all('~https?://|www\.~i', $message) > (int) $contact['max_links']) {
    contactLog('refused: too many links, from ' . $email);
    contactAnswer(false, 'Please take some of the links out of your message and send it again.', 422);
}

$store = contactStore();
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

// The same message again within a day: already sent
$once = $store . '/sent-' . sha1(strtolower($email) . "\n" . $message);
if (is_file($once) && filemtime($once) > time() - 86400) {
    contactLog('repeat: from ' . $email . ', not sent again');
    contactAnswer(true, 'Thanks. Your message is on its way, and we will get back to you.');
}

// How many from this address in the last hour
$count_file = $store . '/from-' . sha1($ip);
$recent = array_values(array_filter(
    array_map('intval', (array) json_decode((string) @file_get_contents($count_file), true)),
    function ($t) { return $t > time() - 3600; }
));
if (count($recent) >= (int) $contact['max_per_hour']) {
    contactLog('refused: too many in an hour');
    contactAnswer(false, 'We have had several messages from your connection in the last hour. Please call ' . $phone . '.', 429);
}

$subject = $contact['subject'] . ': ' . $name . ($business !== '' ? ' (' . $business . ')' : '');
$body = "A message from the contact form on pittpc.com.\n\n"
    . 'Name:     ' . $name . "\n"
    . 'Business: ' . ($business !== '' ? $business : '-') . "\n"
    . 'Email:    ' . $email . "\n"
    . 'Phone:    ' . ($phone_in !== '' ? $phone_in : '-') . "\n\n"
    . "Message:\n" . $message . "\n\n"
    . "--\nSent " . date('D, j M Y, g:i A T') . ' from ' . $ip . "\nReply to this email to answer them.\n";

if (!empty($contact['dry_run'])) {
    contactLog("dry run, not emailed:\nSubject: " . $subject . "\n" . $body);
    $sent = true;
} elseif (empty($contact['notify_to']) || ($mail['from_email'] ?? '') === '' || (($mail['transport'] ?? 'smtp') === 'smtp' && ($mail['host'] ?? '') === '')) {
    contactLog('not set up: fill in the mail settings in contact.local.php. Message from ' . $email . ' was not sent.');
    contactAnswer(false, 'This form is not switched on yet. Please call ' . $phone . '.', 503);
} else {
    $sent = contactSendMail($contact['notify_to'], $subject, $body, $email);
}

if (!$sent) {
    contactAnswer(false, 'We could not send your message. Please call ' . $phone . '.', 502);
}

$recent[] = time();
@file_put_contents($count_file, json_encode($recent), LOCK_EX);
@touch($once);
// Tidy: marks and counts older than a day
if (random_int(1, 20) === 1) {
    foreach (array_merge((array) glob($store . '/sent-*'), (array) glob($store . '/from-*')) as $old) {
        if (is_file($old) && filemtime($old) < time() - 86400) {
            @unlink($old);
        }
    }
}
contactLog('sent: from ' . $email . ($business !== '' ? ' (' . $business . ')' : ''));
contactAnswer(true, 'Thanks. Your message is on its way, and we will get back to you.');
