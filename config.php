<?php
/**
 * SMTP MAIL CONFIGURATION TEMPLATE
 * Copy this file to "config.php" in the same directory and fill in your SMTP credentials.
 */

// Set to true to use SMTP (e.g. Gmail), or false to use PHP's native mail() function (standard for live hosting).

define('USE_SMTP', true);

// SMTP server address (e.g. smtp.gmail.com)
define('SMTP_HOST', 'smtp.gmail.com');

// SMTP port (587 for TLS, 465 for SSL)
define('SMTP_PORT', 587);

// SMTP encryption type ('tls' or 'ssl')
define('SMTP_SECTYPE', 'tls');

// SMTP username (the Gmail address you use to LOG IN and send emails, e.g. sender-email@gmail.com)

define('SMTP_USER', 'Youremail');

// SMTP password / Google App Password (e.g. abcd efgh ijkl mnop) for the SMTP_USER account
define('SMTP_PASS', 'xxx xxx xxx xxx');

// Sender email address (must match SMTP_USER, or be a verified alias of SMTP_USER)
define('SMTP_FROM', 'Your email');

// Sender display name (this will be overridden in send-mail.php with the visitor's name)
define('SMTP_FROM_NAME', 'Aurora Portfolio Contact');


define('SMTP_TO', 'Your email');

// Recipient display name
define('SMTP_TO_NAME', 'Name');
