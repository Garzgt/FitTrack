<?php
require_once __DIR__ . '/../vendor/autoload.php';

use SendGrid\Mail\Mail;

// SendGrid API Key (SHOULD BE IN ENVIRONMENT VARIABLE!)
define('SENDGRID_API_KEY', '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');

/**
 * Send email using SendGrid
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $htmlContent HTML body
 * @return bool Success status
 */
function sendEmail($to, $subject, $htmlContent) {
    $email = new Mail();
    
    try {
        // ⚠️ CHANGE THIS TO YOUR VERIFIED SENDGRID EMAIL!
        $email->setFrom("2023309289@pampangastateu.edu.ph", "FitTrack Gym");
        $email->setSubject($subject);
        $email->addTo($to);
        $email->addContent("text/html", $htmlContent);

        $sendgrid = new \SendGrid(SENDGRID_API_KEY);
        $response = $sendgrid->send($email);

        // Log response for debugging
        error_log("SendGrid Response Code: " . $response->statusCode());
        
        if ($response->statusCode() >= 200 && $response->statusCode() < 300) {
            return true;
        } else {
            error_log("SendGrid Error Body: " . $response->body());
            return false;
        }
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}
?>