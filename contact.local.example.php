<?php
/*
 * pittpc.com - this server's own settings for the contact form
 *
 * Copy this file to contact.local.php next to contact.php and fill in the mail
 * server. contact.php reads it last, so anything set here replaces its value.
 * Keep contact.local.php out of git: it holds the mail password.
 *
 * Until the mail server is filled in, the form tells visitors it isn't switched
 * on yet and to call instead - nothing is lost silently.
 */

// ===========================================================================
// Mail server - fill these in
// ===========================================================================

$mail['host']       = '';                      // e.g. 'mail.pittpc.com'
$mail['port']       = 587;
$mail['encryption'] = 'tls';                   // 'tls' (STARTTLS, usually 587), 'ssl' (usually 465) or '' (none, port 25)
$mail['username']   = '';                      // e.g. 'no-reply@pittpc.com'
$mail['password']   = '';
$mail['from_email'] = '';                      // e.g. 'no-reply@pittpc.com'
// $mail['from_name']  = 'PittPC website';
// $mail['transport']  = 'smtp';               // or 'mail' for the server's own mail() - the rest is then ignored
// $mail['timeout']    = 15;

// ===========================================================================
// The form - uncomment a line to change it
// ===========================================================================

// Who gets the messages - one address or more. Replies go to the visitor.
// $contact['notify_to'] = ['support@pittpc.com'];

// The email's subject starts with this, then the visitor's name
// $contact['subject'] = 'Website message';

// What the visitor types to show they're a person. The page asks for it as
// "Pi****" (index.html, the last box of the form) - change both together.
// $contact['check_word'] = 'PittPC';

// Try the form without emailing anything: each message goes to the log instead
// $contact['dry_run'] = true;

// A line for each form sent - what came of it and why. Outside the site's
// folder; '' sends it to PHP's error log
// $contact['log_file'] = dirname(__DIR__) . '/contact.log';

// Signs the form's start time. Left empty, a random one is kept in the server's
// temp folder, which is fine. To set your own:  openssl rand -hex 32
// $contact['form_secret'] = '';

// Limits
// $contact['min_seconds']  = 4;     // a form sent back faster than this is taken for a bot
// $contact['max_per_hour'] = 10;    // messages taken from one address in an hour
// $contact['max_links']    = 3;     // links allowed in a message
