<?php
// Sends email through SMTP (for example Gmail) without extra libraries

function appConfig()
{
    static $config = null;

    if ($config === null) {
        $folder = dirname(__DIR__) . '/config/';
        $config = require $folder . 'app.example.php';

        if (is_file($folder . 'app.php')) {
            $config = array_replace($config, require $folder . 'app.php');
        }
    }

    return $config;
}

// The reason the last email failed (for the mail test page)
function mailLastError($set = null)
{
    static $last = '';

    if ($set !== null) {
        $last = $set;
    }

    return $last;
}

function mailReady()
{
    $username = (string)(appConfig()['mail']['username'] ?? '');

    // The sample address in app.example.php does not count as a real mail account
    $password = (string)(appConfig()['mail']['password'] ?? '');

    return $username !== '' && strpos($username, 'your-gmail') === false
        && $password !== '' && strpos($password, 'PASTE-') === false;
}

// $images is a list of ['cid' => ..., 'name' => ..., 'data' => PNG bytes]
function sendMail($to, $subject, $html, array $images = [])
{
    mailLastError('');

    if (!mailReady()) {
        mailLastError('Email is not set up. Create config/app.php with your Gmail address and app password.');
        return false;
    }

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mailLastError('The recipient email address is not valid.');
        return false;
    }

    $mail = appConfig()['mail'];
    $socket = null;

    try {
        $transport = $mail['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
        $socket = @stream_socket_client(
            $transport . $mail['host'] . ':' . $mail['port'], $errno, $error, 15
        );

        if (!$socket) {
            throw new RuntimeException('Cannot reach the mail server: ' . $error);
        }

        stream_set_timeout($socket, 15);

        // Sends one command and checks the reply code
        $talk = function ($command, $expect) use ($socket) {
            if ($command !== null) {
                fwrite($socket, $command . "\r\n");
            }

            $reply = '';
            while (($line = fgets($socket, 1024)) !== false) {
                $reply .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }

            if ((int)substr($reply, 0, 3) !== $expect) {
                throw new RuntimeException('Mail server replied: ' . trim($reply));
            }
        };

        $talk(null, 220);
        $talk('EHLO localhost', 250);

        if ($mail['encryption'] === 'tls') {
            $talk('STARTTLS', 220);
            // The server certificate is always checked
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $why = error_get_last()['message'] ?? '';
                throw new RuntimeException('Could not start a secure connection. ' . $why);
            }
            $talk('EHLO localhost', 250);
        }

        $talk('AUTH LOGIN', 334);
        $talk(base64_encode($mail['username']), 334);
        $talk(base64_encode(str_replace(' ', '', $mail['password'])), 235);
        $talk('MAIL FROM:<' . $mail['username'] . '>', 250);
        $talk('RCPT TO:<' . $to . '>', 250);
        $talk('DATA', 354);

        $encodeHeader = fn($text) => '=?UTF-8?B?' . base64_encode($text) . '?=';
        $boundary = 'lunar-' . bin2hex(random_bytes(12));

        $message = [
            'Date: ' . date('r'),
            'From: ' . $encodeHeader($mail['from_name']) . ' <' . $mail['username'] . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/related; boundary="' . $boundary . '"',
            '',
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($html)))
        ];

        foreach ($images as $image) {
            array_push(
                $message,
                '--' . $boundary,
                'Content-Type: image/png; name="' . $image['name'] . '"',
                'Content-Transfer-Encoding: base64',
                'Content-ID: <' . $image['cid'] . '>',
                'Content-Disposition: inline; filename="' . $image['name'] . '"',
                '',
                rtrim(chunk_split(base64_encode($image['data'])))
            );
        }

        $message[] = '--' . $boundary . '--';

        // No line starts with a dot because every body part is base64
        $talk(implode("\r\n", $message) . "\r\n.", 250);
        fwrite($socket, "QUIT\r\n");
        fclose($socket);

        return true;

    } catch (Throwable $e) {
        error_log('Mail failed: ' . $e->getMessage());
        mailLastError($e->getMessage());
        if (is_resource($socket)) fclose($socket);
        return false;
    }
}
