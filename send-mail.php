<?php
/**
 * PORTFOLIO - CYBERPUNK/GAMING CONTACT HANDLER
 * Author: Antigravity for Sanjana "Aurora"
 */

// Include helper module first
require_once __DIR__ . '/includes/helpers.php';

// Start session for standard HTML post feedback fallback
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to return responses safely
function sendResponse($status, $message) {
    // Check if the request is an AJAX request
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => $status,
            'message' => $message
        ]);
        exit;
    } else {
        // Fallback for standard form submission
        $_SESSION['mail_status'] = $status;
        $_SESSION['mail_message'] = $message;
        header('Location: index.php#contact');
        exit;
    }
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse('error', 'ILLEGAL ACCESS METRICS. METHOD MUST BE POST.');
}

// Log POST data for diagnostics safely
$log_dir = __DIR__ . '/assets';
if (!is_dir($log_dir)) {
    @mkdir($log_dir, 0755, true);
}
$post_debug = "========================================\n" .
              "INCOMING REQUEST: " . date("Y-m-d H:i:s T") . "\n" .
              "POST DATA: " . print_r($_POST, true) . "\n" .
              "========================================\n";
@file_put_contents($log_dir . '/smtp_debug.log', $post_debug, FILE_APPEND);

// Sanitize inputs
$name = isset($_POST['name']) ? filter_var(trim($_POST['name']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
$email = isset($_POST['email']) ? filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL) : '';
$subject = isset($_POST['subject']) ? filter_var(trim($_POST['subject']), FILTER_SANITIZE_SPECIAL_CHARS) : '';
$message = isset($_POST['message']) ? filter_var(trim($_POST['message']), FILTER_SANITIZE_SPECIAL_CHARS) : '';

// Validation checks
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    sendResponse('error', 'TRANSMISSION ABORTED. ALL FIELDS ARE REQUIRED.');
}

if ($email === false) {
    sendResponse('error', 'TRANSMISSION ABORTED. INVALID SENDER CHANNELS.');
}

// Security: Prevent header injection vulnerabilities
if (preg_match("/[\r\n]/", $name) || preg_match("/[\r\n]/", $email) || preg_match("/[\r\n]/", $subject)) {
    sendResponse('error', 'THREAT DETECTION: HEADER INJECTION ATTEMPT BLOCKED.');
}

// Format the HTML Email Vibe
$date_submitted = date("F j, Y • g:i A");

$email_body = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Portfolio Contact Notification</title>

<style>
body{
    margin:0;
    padding:40px;
    background:#eef2f7;
    font-family:Segoe UI,Arial,sans-serif;
}

.email-container{
    max-width:750px;
    margin:auto;
    background:#fff;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 10px 30px rgba(0,0,0,.08);
}

.header{
    background:linear-gradient(135deg,#0f172a,#1e293b);
    color:white;
    padding:30px;
}

.header h1{
    margin:0;
    font-size:26px;
}

.content{
    padding:30px;
}

.alert{
    background:#eff6ff;
    border-left:4px solid #2563eb;
    padding:16px;
    border-radius:8px;
    margin-bottom:25px;
}

.card{
    border:1px solid #e5e7eb;
    border-radius:12px;
    overflow:hidden;
    margin-bottom:24px;
}

.card-header{
    background:#f8fafc;
    padding:14px 20px;
    font-weight:600;
    border-bottom:1px solid #e5e7eb;
}

.info-row{
    display:flex;
    border-bottom:1px solid #f1f5f9;
}

.info-row:last-child{
    border-bottom:none;
}

.label{
    width:180px;
    background:#fafafa;
    padding:15px;
    font-weight:600;
    color:#374151;
}

.value{
    flex:1;
    padding:15px;
    color:#111827;
}

.message-box{
    padding:20px;
    line-height:1.8;
    color:#374151;
    background:#fff;
    white-space:pre-wrap;
}



.footer{
    background:#f8fafc;
    padding:20px 30px;
    color:#6b7280;
    font-size:13px;
    border-top:1px solid #e5e7eb;
}
</style>
</head>

<body>

<div class="email-container">

    <div class="header">
        <h1>  ' . $subject . '</h1>
    </div>

    <div class="content">

        <div class="alert">
            <strong>Hello Aurora,</strong><br>
            Someone has submitted a message through your portfolio website.
        </div>

        <div class="card">
            <div class="card-header">
                Contact Information
            </div>

            <div class="info-row">
                <div class="label">Name</div>
                <div class="value">' . $name . '</div>
            </div>

            <div class="info-row">
                <div class="label">Email</div>
                <div class="value">' . $email . '</div>
            </div>

            <div class="info-row">
                <div class="label">Subject</div>
                <div class="value">' . $subject . '</div>
            </div>


        </div>

        <div class="card">
            <div class="card-header">
                Message
            </div>

            <div class="message-box">' . $message . '</div>
        </div>



    </div>

    <div class="footer">
        Submitted on: ' . $date_submitted . '<br>
        Generated automatically from your portfolio contact form.
    </div>

</div>

</body>
</html>';

// Check if config.php exists and is readable
$config_file = __DIR__ . '/config.php';
$has_config = file_exists($config_file) && is_file($config_file) && is_readable($config_file);

if ($has_config) {
    require_once $config_file;

    // Use PHPMailer to send SMTP
    require_once __DIR__ . '/includes/PHPMailer/Exception.php';
    require_once __DIR__ . '/includes/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/includes/PHPMailer/SMTP.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';

    // Capture SMTP debug output
    $smtp_debug_log = "========================================\n" .
                      "SMTP SESSION START: " . date("Y-m-d H:i:s T") . "\n" .
                      "SENDER: $name <$email>\n" .
                      "SUBJECT: $subject\n" .
                      "========================================\n";
    $mail->Debugoutput = function($str, $level) use (&$smtp_debug_log) {
        $smtp_debug_log .= date("Y-m-d H:i:s") . " [$level]: " . trim($str) . "\n";
    };
    $mail->SMTPDebug = 2; // Detailed debug output

    try {
        // Server settings
        if (defined('USE_SMTP') && USE_SMTP === false) {
            $mail->isMail();
        } else {
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            
            // Disable SSL certificate verification (fixes local development/hosting SSL cert issues)
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Encryption mapping
            if (defined('SMTP_SECTYPE') && SMTP_SECTYPE === 'ssl') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = SMTP_PORT;
            } else {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = SMTP_PORT;
            }
        }

        // Recipients
        $mail->setFrom(SMTP_FROM, $name);
        if (!defined('USE_SMTP') || USE_SMTP !== false) {
            $mail->Sender = SMTP_FROM;
        }
        $mail->addAddress(SMTP_TO, SMTP_TO_NAME);
        $mail->addReplyTo($email, $name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $email_body;

        // Plain text version
        $mail->AltBody = "Hello Aurora,\n\n" .
                         "Someone has submitted a message through your portfolio website.\n\n" .
                         "Contact Information:\n" .
                         "- Name: $name\n" .
                         "- Email: $email\n" .
                         "- Subject: $subject\n\n" .
                         "Message:\n$message\n\n" .
                         "Submitted on: $date_submitted\n";

        $mail->send();
        
        // Append debug log on success
        $smtp_debug_log .= "SMTP STATUS: SUCCESS\n========================================\n\n";
        @file_put_contents($log_dir . '/smtp_debug.log', $smtp_debug_log, FILE_APPEND);

        sendResponse('success', 'MESSAGE TRANSMITTED SECURELY. COMMS LINK STABILIZED.');
    } catch (Exception $e) {
        // Append debug log on failure
        $smtp_debug_log .= "SMTP STATUS: FAILED\nException: " . $e->getMessage() . "\n========================================\n\n";
        @file_put_contents($log_dir . '/smtp_debug.log', $smtp_debug_log, FILE_APPEND);

        sendResponse('error', 'MAILER ERROR: ' . $mail->ErrorInfo);
    }
} else {
    // Local environment check fallback
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = explode(':', $host)[0];
    
    $is_local = false;
    if (
        $host === 'localhost' || 
        $host === '127.0.0.1' || 
        $host === '[::1]' || 
        $host === '::1' ||
        strpos($host, '.') === false ||
        strpos($host, '192.168.') === 0 || 
        strpos($host, '10.') === 0 ||
        strpos($host, '127.') === 0 ||
        preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $host) ||
        preg_match('/\.local$|\.test$|\.localhost$|\.invalid$|\.example$/i', $host)
    ) {
        $is_local = true;
    }

    // Save mail to logs/assets for local debugging
    $log_dir = __DIR__ . '/assets';
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    $log_file = $log_dir . '/mails_sent.txt';
    $log_entry = "========================================\n" .
                 "DATE (LOCAL SIMULATION): " . $date_submitted . "\n" .
                 "FROM: " . $name . " <" . $email . ">\n" .
                 "SUBJECT: " . $subject . "\n" .
                 "MESSAGE:\n" . $message . "\n" .
                 "========================================\n\n";
    @file_put_contents($log_file, $log_entry, FILE_APPEND);

    if ($is_local) {
        sendResponse('success', 'LOCAL SIMULATION SUCCESS: config.php not configured. Message successfully saved to assets/mails_sent.txt 🌸');
    } else {
        sendResponse('error', 'CONFIGURATION ERROR: config.php is missing. Please copy config.sample.php to config.php and enter your SMTP details.');
    }
}

