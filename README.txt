PittPC website (December 2026)
==============================

One static page, plus one small PHP file that receives the contact form.
No database and no build step. Upload the contents of this folder to the web
root; the page works at once, and the form works once its mail server is
filled in (see THE CONTACT FORM).

Upload into an empty web root. Files left over from the old site, an old
index.php above all, can take over from index.html.

The form needs PHP with the mbstring extension. It was tested on PHP 8.3 and
uses nothing newer than PHP 7.0; older versions were not tested. The page
itself needs no PHP.


WHAT IS IN HERE

  index.html                   the whole page
  contact.php                  receives the contact form and emails it
  contact.local.example.php    copy to contact.local.php and fill in the mail server
  libs/PHPMailer/              PHPMailer 7.1.1, used by contact.php (the same
                               copy as on itflow.org)
  favicon.ico                  browser tab icon (old browsers)
  assets/css/site.css          all styling; colours and sizes are at the top
  assets/js/site.js            phone menu, the price estimate, the contact form,
                               footer year
  assets/fonts/                Archivo (one variable font file) and its licence
  assets/images/               logos (SVG), tab icon, home-screen icon,
                               link-preview image (og-image.png)

Same layout as the other converted sites: everything under assets/, nothing
loaded from another server.


THE CONTACT FORM

  Setting it up
    1. Copy contact.local.example.php to contact.local.php.
    2. Fill in the mail server: host, port, username, password and the
       "from" address (a no-reply mailbox is the usual choice).
    3. Send yourself a message from the page.
    Until step 2 is done the form tells visitors it isn't switched on yet and
    to call, so nothing is lost silently.

  Where messages go
    To the address in $contact['notify_to'] (contact.php; support@pittpc.com
    unless contact.local.php says otherwise). Replying to the email answers
    the visitor. That address is only ever in the PHP files, never on the
    page, so address-harvesting bots have nothing to find. The page has no
    email address and no mailto: link anywhere.

  Keeping spam out (no captcha)
    - a hidden box that people never see and bots fill in
    - a signed start time: a form with none, or one sent back within 4
      seconds, is refused
    - the visitor types the company name ("Pi****" on the page, PittPC)
    - at most 10 messages an hour from one address, at most 3 links in a
      message, and the same message sent twice is emailed once
    All of these are settings at the top of contact.php.

    The log has a line for every form: sent, or turned away and why. When
    the hidden box was filled in, the line names the sender's address, so a
    real message caught by mistake can be traced.

    The hourly limit counts by the visitor's address. Behind Cloudflare or
    another proxy the server must pass on the visitor's real address, or
    all visitors are counted together.

    contact.local.php holds the mail password. Opened in a browser it shows
    nothing, because the server runs it as PHP. A mailbox used only for this
    form keeps the risk small.

  Trying it without sending
    $contact['dry_run'] = true; in contact.local.php writes each message to
    the log instead of emailing it. $contact['log_file'] names the log;
    left empty, it goes to PHP's error log.

  "Send us this estimate"
    The button on the estimate copies the estimate into the form's message
    box and jumps to the form.


HOW TO CHANGE THINGS

  Prices
    In index.html every priced service is one <li class="row" ...>.
    Change the number people see (<b>$50</b>) and the data-price on the
    same <li>. data-onboard is the one-time fee per unit, data-min is the
    smallest number billed, data-period is month or year. The estimate
    reads these, so there is nothing to change in the script. The one-time
    prices appear twice: in the "One-time setup" block and as data-onboard
    on the three "Computers and network" rows.

  With a monthly plan and without one
    Hands-on help is not part of the monthly price. With a monthly plan it
    is $160 an hour and comes with the response time targets; without one
    it is $200 an hour with no targets. This is said in three places in
    index.html: the "Hands-on help, by the hour" table, the response time
    targets table and its note, and the "What does the monthly price
    cover?" answer.

  The free hour of help
    One hour of basic remote help a month is included with 5 or more
    computers, servers or office networks on a plan. Rows marked
    data-managed in index.html count toward the 5. The number itself is
    data-support-min on the <aside id="estimate"> block; the wording is in
    the "Hands-on help, by the hour" table and the "What does the monthly
    price cover?" answer.

  The example the estimate starts with
    assets/js/site.js, the line starting "var EXAMPLE".

  Free alternatives to paid software
    The table is in index.html, in the block with id="alternatives". One
    <tr> per row: what it replaces, the free alternative, what it does.

  The menu
    index.html, the <nav class="nav"> block near the top. Short labels, one
    word each apart from "Client portal".

  Colours
    assets/css/site.css, the :root block at the top. --gold is #FFC800,
    the same gold as the old site.

  The bridge
    It is drawn inside index.html (the <svg class="bridge"> block), so it
    needs no image file.


PLAIN NAMES ON THE PAGE

  The page is worded for people who are not in IT. What it calls each
  service, against the name in the pricing overview:

    Each computer                Managed Workstation
    Each server                  Managed Server
    Your office network          Managed Network & Firewall (per site)
    Business phones              Managed VoIP Phone Service (per extension)
    Private business cloud       Private Business Cloud
    Email with calendar          Email with Calendar
    Backup                       Managed Backup
    Website hosting              Managed Web Hosting
    Your website name (domain)   Domain Management
    A monthly plan               a managed services agreement
    Response time targets        SLA
    Travel fee                   Onsite dispatch
    One-time setup               Onboarding


THINGS TO CHECK BEFORE IT GOES LIVE

  1. Prices and what each service includes: they follow the November 2
     pricing overview, with the one-time fees you settled on ($100
     computer, $300 rebuild, $320 server, $800 office network).
  2. The promises under "How we're different": a copy of your data whenever
     you ask, and everything handed over to the next provider if a client
     moves on.
  3. "Our own servers, in Pittsburgh" says the phone, cloud and email
     services run on servers you own in a Pittsburgh data center.
  4. The free alternatives table: each row is something you are willing to
     set up for a client.
  5. The footer says (c) PittPC LLC.
  6. The contact form: fill in contact.local.php, then send yourself a
     message from the live page and reply to it.
  7. Click "Client portal" (crm.pittpc.com) and "Secure share"
     (secure.pittpc.com) on the live page.
  8. Open the page in Firefox and Safari as well. It was tested in Chrome.


FONT

  Archivo, by Omnibus-Type. SIL Open Font License 1.1 (free for commercial
  use, licence included in assets/fonts/). The logo lettering is Archivo
  ExtraBold converted to outlines, so the logo files need no font.
