<?php
/**
 * Email Helper Functions
 * Uses PHPMailer for reliable SMTP email sending
 */

// Load PHPMailer - Manual loading (no Composer)
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config/email-config.php';

/**
 * Send email using SMTP
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $htmlBody HTML email body
 * @param string $plainBody Plain text email body (optional)
 * @param string $replyTo Reply-to email address (optional)
 * @return bool True if email sent successfully
 */
function sendEmail($to, $subject, $htmlBody, $plainBody = '', $replyTo = null) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        
        // Enable verbose debug output (comment out in production)
        // $mail->SMTPDebug = 2; // 0 = off, 1 = client, 2 = client and server
        // $mail->Debugoutput = 'error_log';
        
        // Sender
        $mail->setFrom(EMAIL_FROM_ADDRESS, EMAIL_FROM_NAME);
        
        // Recipient
        $mail->addAddress($to);
        
        // Reply-To (if provided)
        if ($replyTo) {
            $mail->addReplyTo($replyTo);
        }
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        
        // Plain text alternative (if provided)
        if ($plainBody) {
            $mail->AltBody = $plainBody;
        } else {
            // Generate plain text from HTML
            $mail->AltBody = strip_tags($htmlBody);
        }
        
        // Send email
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Log detailed error
        $errorMsg = "Email sending failed: {$mail->ErrorInfo}";
        $errorMsg .= " | Exception: " . $e->getMessage();
        $errorMsg .= " | SMTP Host: " . SMTP_HOST . ":" . SMTP_PORT;
        error_log($errorMsg);
        
        // Also throw the exception so we can see it in the API response
        throw new Exception("SMTP Error: {$mail->ErrorInfo}");
    }
}

/**
 * Send support request email
 * 
 * @param string $name Client name
 * @param string $company Company name
 * @param string $email Client email
 * @param string $message Support message
 * @param int $clientId Client ID (optional)
 * @return bool True if email sent successfully
 */
function sendSupportEmail($name, $company, $email, $message, $clientId = null) {
    $subject = 'Support Request from ' . $company;
    
    // HTML email body
    $htmlBody = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%); color: white; padding: 30px; border-radius: 10px 10px 0 0; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
            .field { margin-bottom: 20px; }
            .field-label { font-weight: bold; color: #0F172A; margin-bottom: 5px; }
            .field-value { background: white; padding: 15px; border-radius: 8px; border-left: 4px solid #0F172A; }
            .message-box { background: white; padding: 20px; border-radius: 8px; border: 1px solid #e2e8f0; min-height: 100px; }
            .footer { text-align: center; margin-top: 20px; color: #64748b; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎧 New Support Request</h1>
                <p style='margin: 5px 0 0 0; opacity: 0.9;'>Rhino Creative Portal</p>
            </div>
            <div class='content'>
                <div class='field'>
                    <div class='field-label'>From:</div>
                    <div class='field-value'>" . htmlspecialchars($name) . "</div>
                </div>
                
                <div class='field'>
                    <div class='field-label'>Company:</div>
                    <div class='field-value'>" . htmlspecialchars($company) . "</div>
                </div>
                
                <div class='field'>
                    <div class='field-label'>Email:</div>
                    <div class='field-value'><a href='mailto:" . htmlspecialchars($email) . "'>" . htmlspecialchars($email) . "</a></div>
                </div>
                
                <div class='field'>
                    <div class='field-label'>Client ID:</div>
                    <div class='field-value'>" . ($clientId ? htmlspecialchars($clientId) : 'N/A') . "</div>
                </div>
                
                <div class='field'>
                    <div class='field-label'>Message:</div>
                    <div class='message-box'>" . nl2br(htmlspecialchars($message)) . "</div>
                </div>
                
                <div class='footer'>
                    <p>Sent from Rhino Creative Portal on " . date('F j, Y \a\t g:i A') . "</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Plain text version
    $plainBody = "New Support Request from Rhino Creative Portal\n\n";
    $plainBody .= "From: " . $name . "\n";
    $plainBody .= "Company: " . $company . "\n";
    $plainBody .= "Email: " . $email . "\n";
    $plainBody .= "Client ID: " . ($clientId ?? 'N/A') . "\n\n";
    $plainBody .= "Message:\n" . $message . "\n\n";
    $plainBody .= "---\n";
    $plainBody .= "Sent from Rhino Creative Portal on " . date('F j, Y \a\t g:i A');
    
    // Send email with reply-to set to client's email
    return sendEmail(SUPPORT_EMAIL, $subject, $htmlBody, $plainBody, $email);
}
