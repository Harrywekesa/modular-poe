<?php

namespace App\Services;

class EmailService
{
    /**
     * Sends an email using configured mail driver.
     * 
     * @param string $to Recipient email address
     * @param string $subject Email subject
     * @param string $message HTML or text email content
     * @return bool True on success, false on failure
     */
    public static function send($to, $subject, $message)
    {
        $driver = defined('MAIL_DRIVER') ? MAIL_DRIVER : 'mail';

        if ($driver === 'log') {
            $logFile = __DIR__ . '/../../storage/logs/mail.log';
            if (!file_exists(dirname($logFile))) {
                mkdir(dirname($logFile), 0777, true);
            }
            $entry = "[" . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\r\nBODY:\r\n$message\r\n" . str_repeat('-', 80) . "\r\n";
            file_put_contents($logFile, $entry, FILE_APPEND);
            return true;
        }

        if ($driver === 'smtp') {
            try {
                return SmtpMailer::send($to, $subject, $message);
            } catch (\Exception $e) {
                \App\Core\Audit::log('Email Error', "SMTP send failed to $to: " . $e->getMessage());
                return false;
            }
        }

        // Default 'mail' driver (native PHP mail)
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $fromEmail = defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : 'no-reply@cbet-poe.local';
        $fromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'CBET POE System';
        $headers .= "From: $fromName <$fromEmail>" . "\r\n";

        try {
            return @mail($to, $subject, $message, $headers);
        } catch (\Exception $e) {
            \App\Core\Audit::log('Email Error', "Native mail send failed to $to: " . $e->getMessage());
            return false;
        }
    }
}
