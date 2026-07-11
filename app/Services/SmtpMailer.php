<?php

namespace App\Services;

class SmtpMailer
{
    /**
     * Sends an email via direct SMTP socket connection.
     * Supports SMTP Authentication and SSL/TLS encryption.
     *
     * @param string $to
     * @param string $subject
     * @param string $message
     * @return bool
     * @throws \Exception
     */
    public static function send($to, $subject, $message)
    {
        $host = SMTP_HOST;
        $port = SMTP_PORT;
        $user = SMTP_USER;
        $pass = SMTP_PASS;
        $encryption = strtolower(SMTP_ENCRYPTION);
        
        $fromEmail = SMTP_FROM_EMAIL;
        $fromName = SMTP_FROM_NAME;

        // Determine stream prefix for SSL
        $socketHost = ($encryption === 'ssl') ? 'ssl://' . $host : $host;
        
        $socket = @fsockopen($socketHost, $port, $errno, $errstr, 15);
        if (!$socket) {
            throw new \Exception("Could not connect to SMTP server $host:$port - $errstr ($errno)");
        }

        self::readResponse($socket, 220);

        // EHLO
        self::sendCommand($socket, "EHLO " . gethostname(), 250);

        // STARTTLS if TLS encryption is selected
        if ($encryption === 'tls') {
            self::sendCommand($socket, "STARTTLS", 220);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \Exception("Failed to negotiate secure TLS session with SMTP server.");
            }
            // Re-announce capabilities after TLS negotiation
            self::sendCommand($socket, "EHLO " . gethostname(), 250);
        }

        // Authenticate if credentials are provided
        if (!empty($user)) {
            self::sendCommand($socket, "AUTH LOGIN", 334);
            self::sendCommand($socket, base64_encode($user), 334);
            self::sendCommand($socket, base64_encode($pass), 235);
        }

        // Mail From
        self::sendCommand($socket, "MAIL FROM:<" . $fromEmail . ">", 250);

        // Recipient
        self::sendCommand($socket, "RCPT TO:<" . $to . ">", 250);

        // Data
        self::sendCommand($socket, "DATA", 354);

        // Headers and Message Body
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <" . $fromEmail . ">\r\n";
        $headers .= "To: <" . $to . ">\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "Message-ID: <" . time() . '-' . uniqid() . '@' . gethostname() . ">\r\n";

        $body = $headers . "\r\n" . $message . "\r\n.\r\n";
        
        // SMTP dot-stuffing escaping (replace leading dot with double dots)
        $body = preg_replace('/^\./m', '..', $body);
        
        fwrite($socket, $body);
        self::readResponse($socket, 250);

        // Quit
        self::sendCommand($socket, "QUIT", 221);
        fclose($socket);

        return true;
    }

    private static function sendCommand($socket, $cmd, $expectedCode)
    {
        fwrite($socket, $cmd . "\r\n");
        return self::readResponse($socket, $expectedCode);
    }

    private static function readResponse($socket, $expectedCode)
    {
        $response = "";
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) === " ") {
                break;
            }
        }
        
        $code = (int)substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new \Exception("SMTP Error: Expected code $expectedCode, received $code. Response: $response");
        }
        return $response;
    }
}
