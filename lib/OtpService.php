<?php
$projectRoot = dirname(__DIR__);
require_once $projectRoot . '/helpers/querys.php';
require_once $projectRoot . '/lib/Core.php';
require_once $projectRoot . '/helpers/functions.php';
require_once $projectRoot . '/helpers/phpmailer/class.phpmailer.php';
require_once $projectRoot . '/helpers/phpmailer/class.smtp.php';
require_once $projectRoot . '/ajax/notify_whatsapp/api_whatsapp_service_v2.php';
require_once $projectRoot . '/helpers/after_response.php';

class OtpService {
    /** How long a device ticked as trusted skips the sign-in code (also shown by the Security centre). */
    const TRUSTED_DEVICE_DAYS = 60;

    private $db;
    private $core;
    private $user;

    public function __construct() {
        $this->db   = new Conexion();
        $this->core = new Core();
        $this->user = new User();
        $this->ensureTables();
    }

    private function ensureTables() {
        // Three CREATE TABLE IF NOT EXISTS statements are DDL (metadata locks) and
        // this constructor runs on every login, OTP page load and OTP AJAX call.
        // Once they have succeeded for this install + database, a marker file
        // makes every later construction skip them.
        $marker = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/cdp_otp_tables_' . md5(__DIR__ . '|' . (defined('CDP_DB_NAME') ? CDP_DB_NAME : '')) . '.ok';
        if (@is_file($marker)) {
            return;
        }
        $this->createTables();
        @file_put_contents($marker, date('c'));
    }

    private function createTables() {
        $this->db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_auth_otp_challenges (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            purpose VARCHAR(20) NOT NULL,
            channel VARCHAR(20) NOT NULL DEFAULT 'email',
            code_hash VARCHAR(255) NOT NULL,
            code_salt VARCHAR(64) NOT NULL,
            expires_at DATETIME NOT NULL,
            max_attempts TINYINT NOT NULL DEFAULT 5,
            attempts TINYINT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            metadata TEXT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX idx_user_purpose_status (user_id, purpose, status),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->db->cdp_execute();

        $this->db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_auth_trusted_devices (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            selector VARCHAR(24) NOT NULL UNIQUE,
            verifier_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            last_used_at DATETIME NULL,
            revoked_at DATETIME NULL,
            ip VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            INDEX idx_user_expires (user_id, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->db->cdp_execute();

        $this->db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_password_reset_sessions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            token_hash VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            consumed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            INDEX idx_user_expiry (user_id, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
        $this->db->cdp_execute();
    }

    public function createChallenge($userId, $purpose, array $metadata = [], $ttlSeconds = 300) {

        // ── Rate-limit: block if any challenge was issued less than 1 minute ago ──
        // Checks ALL statuses, not just pending — a locked/expired challenge still
        // counts against the cooldown so the user can't bypass it by exhausting attempts.
        // NOTE: this window must match COOLDOWN_SEC in auth-otp.php's resend timer.
        $this->db->cdp_query("SELECT created_at FROM cdb_auth_otp_challenges
            WHERE user_id   = :user_id
              AND purpose   = :purpose
              AND created_at >= :cutoff
            ORDER BY created_at DESC
            LIMIT 1");
        $this->db->bind(':user_id', (int) $userId);
        $this->db->bind(':purpose', $purpose);
        $this->db->bind(':cutoff',  date('Y-m-d H:i:s', time() - 60));
        $recent = $this->db->cdp_registro();

        if ($recent) {
            $waitSec = 60 - (time() - strtotime($recent->created_at));

            // The previously sent code may still be valid — hand its id back so the
            // caller can reuse the existing challenge instead of creating a dead one
            // (id 0 / null code), which would leave the OTP page stuck with no timer.
            $this->db->cdp_query("SELECT id FROM cdb_auth_otp_challenges
                WHERE user_id = :user_id AND purpose = :purpose AND status = 'pending'
                ORDER BY created_at DESC
                LIMIT 1");
            $this->db->bind(':user_id', (int) $userId);
            $this->db->bind(':purpose', $purpose);
            $existing = $this->db->cdp_registro();

            return [
                'id'          => 0,
                'code'        => null,
                'blocked'     => true,
                'cooldown'    => true,
                'wait_sec'    => max(1, (int) $waitSec),
                'existing_id' => $existing ? (int) $existing->id : 0,
                'error'       => 'Please wait before requesting a new code.',
            ];
        }

        // ── Hard cap: max 5 OTPs per user+purpose in any 30-minute window ────────
        $this->db->cdp_query("SELECT COUNT(*) AS cnt FROM cdb_auth_otp_challenges
            WHERE user_id    = :user_id
              AND purpose    = :purpose
              AND created_at >= :window_start");
        $this->db->bind(':user_id',      (int) $userId);
        $this->db->bind(':purpose',      $purpose);
        $this->db->bind(':window_start', date('Y-m-d H:i:s', time() - 1800));
        $countRow = $this->db->cdp_registro();

        if ($countRow && (int) $countRow->cnt >= 5) {
            return [
                'id'       => 0,
                'code'     => null,
                'blocked'  => true,
                'hard_cap' => true,
                'error'    => 'Too many OTP requests. Please try again in 30 minutes.',
            ];
        }

        // ── Invalidate any existing pending challenge for this user + purpose ─────
        $this->db->cdp_query("UPDATE cdb_auth_otp_challenges
            SET status='replaced', updated_at=:now
            WHERE user_id=:user_id AND purpose=:purpose AND status='pending'");
        $this->db->bind(':now',     date('Y-m-d H:i:s'));
        $this->db->bind(':user_id', (int) $userId);
        $this->db->bind(':purpose', $purpose);
        $this->db->cdp_execute();

        $code = (string) random_int(100000, 999999);
        $salt = bin2hex(random_bytes(16));
        $hash = hash('sha256', $code . '|' . $salt . '|' . $this->secret());
        $now  = date('Y-m-d H:i:s');
        $exp  = date('Y-m-d H:i:s', time() + $ttlSeconds);

        $this->db->cdp_query("INSERT INTO cdb_auth_otp_challenges
            (user_id, purpose, channel, code_hash, code_salt, expires_at, metadata, created_at, updated_at)
            VALUES (:user_id, :purpose, 'email', :code_hash, :code_salt, :expires_at, :metadata, :created_at, :updated_at)");
        $this->db->bind(':user_id',    (int) $userId);
        $this->db->bind(':purpose',    $purpose);
        $this->db->bind(':code_hash',  $hash);
        $this->db->bind(':code_salt',  $salt);
        $this->db->bind(':expires_at', $exp);
        $this->db->bind(':metadata',   json_encode($metadata));
        $this->db->bind(':created_at', $now);
        $this->db->bind(':updated_at', $now);
        $this->db->cdp_execute();

        return [
            'id'         => (int) $this->db->dbh->lastInsertId(),
            'code'       => $code,
            'expires_at' => $exp,
            'blocked'    => false,
        ];
    }

    public function verifyChallenge($challengeId, $code, $purpose) {
        $this->db->cdp_query("SELECT * FROM cdb_auth_otp_challenges WHERE id=:id AND purpose=:purpose");
        $this->db->bind(':id',      (int) $challengeId);
        $this->db->bind(':purpose', $purpose);
        $row = $this->db->cdp_registro();

        // Same words as a used-up code: the limit must not tell whether the account exists.
        $tooMany = ['ok' => false, 'error' => 'Too many attempts. Request a new code.'];
        if ($row && $row->status === 'locked') {
            return $tooMany;
        }
        if (!$row || $row->status !== 'pending') {
            return ['ok' => false, 'error' => 'Invalid or used OTP request.'];
        }
        if (strtotime($row->expires_at) < time()) {
            $this->setChallengeStatus($row->id, 'expired');
            return ['ok' => false, 'error' => 'OTP expired. Request a new code.'];
        }

        if (sc_codeLimited($purpose, (int) $row->user_id)) {
            return $tooMany;
        }

        // Claim one attempt before comparing. A single conditional UPDATE, so that
        // guesses sent at the same moment cannot share an attempt; the last allowed
        // attempt still counts when its code is right.
        $this->db->cdp_query("UPDATE cdb_auth_otp_challenges
            SET attempts = attempts + 1, updated_at = :updated_at
            WHERE id = :id AND status = 'pending' AND attempts < max_attempts");
        $this->db->bind(':updated_at', date('Y-m-d H:i:s'));
        $this->db->bind(':id',         (int) $row->id);
        $this->db->cdp_execute();
        if ($this->db->cdp_rowCount() !== 1) {
            $this->setChallengeStatus($row->id, 'locked', true);
            return $tooMany;
        }

        $code     = is_string($code) ? trim($code) : '';
        $expected = hash('sha256', $code . '|' . $row->code_salt . '|' . $this->secret());
        if (!hash_equals($row->code_hash, $expected)) {
            sc_codeFailed($purpose, (int) $row->user_id);
            $this->db->cdp_query('SELECT attempts, max_attempts FROM cdb_auth_otp_challenges WHERE id = :id');
            $this->db->bind(':id', (int) $row->id);
            $now       = $this->db->cdp_registro();
            $remaining = $now ? (int) $now->max_attempts - (int) $now->attempts : 0;
            if ($remaining <= 0) {
                $this->setChallengeStatus($row->id, 'locked', true);
                return $tooMany;
            }

            return [
                'ok'    => false,
                'error' => 'Incorrect OTP. ' . $remaining . ' attempt' . ($remaining === 1 ? '' : 's') . ' remaining.',
            ];
        }

        // One code opens one thing: of two requests with the right code only the first passes.
        if (!$this->setChallengeStatus($row->id, 'verified', true)) {
            return ['ok' => false, 'error' => 'Invalid or used OTP request.'];
        }
        return [
            'ok'       => true,
            'user_id'  => (int) $row->user_id,
            'metadata' => json_decode($row->metadata, true) ?: [],
        ];
    }

    /** True when a row changed. $onlyPending leaves a code that was already used, replaced or locked as it is. */
    private function setChallengeStatus($id, $status, $onlyPending = false) {
        $this->db->cdp_query("UPDATE cdb_auth_otp_challenges
            SET status=:status, updated_at=:updated_at WHERE id=:id" . ($onlyPending ? " AND status='pending'" : ''));
        $this->db->bind(':status',     $status);
        $this->db->bind(':updated_at', date('Y-m-d H:i:s'));
        $this->db->bind(':id',         (int) $id);
        $this->db->cdp_execute();
        return $this->db->cdp_rowCount() > 0;
    }

    /**
     * Returns the current challenge row for a given challenge ID.
     * Used by auth-otp.php to pass status + created_at to the JS timer.
     */
    public function getChallengeInfo($challengeId) {
        if ($challengeId <= 0) return null;
        $this->db->cdp_query("SELECT id, status, created_at FROM cdb_auth_otp_challenges
            WHERE id = :id LIMIT 1");
        $this->db->bind(':id', (int) $challengeId);
        return $this->db->cdp_registro();
    }

    private function getEmailTemplateId($purpose) {
        $templateMap = [
            'login'          => 28,
            'password reset' => 27,
            'forgot'         => 27,
            'signup'         => 30,
        ];
        return $templateMap[$purpose] ?? 30;
    }

    /**
     * Run a send with the request's notifications in queued mode
     * (helpers/after_response.php): the message is built and validated now, the
     * SMTP conversation / WhatsApp API calls happen after the response is out,
     * so the login redirect and the "resend" page no longer wait for them.
     * Configuration problems (missing template, unknown mailer) are still
     * reported immediately; a transport failure lands in the message log.
     */
    private function queued(callable $send) {
        $previous = cdp_notifyDeferred();
        cdp_notifyDeferred(true);
        // Tells the message log this is a one-time code, whatever endpoint sends
        // it (the API sign-in too), so the code is never stored readable.
        $hadSource = cdp_msgContext()['source'] ?? null;
        cdp_msgSetContext(['source' => 'otp']);
        try {
            return $send();
        } finally {
            cdp_msgClearContext(['source']);
            if ($hadSource !== null) {
                cdp_msgSetContext(['source' => $hadSource]);
            }
            cdp_notifyDeferred($previous);
        }
    }

    public function sendOtpEmail($email, $name, $code, $purpose) {
        return $this->queued(function () use ($email, $name, $code, $purpose) {
            return $this->sendOtpEmailNow($email, $name, $code, $purpose);
        });
    }

    private function sendOtpEmailNow($email, $name, $code, $purpose) {
        $emailTplId = $this->getEmailTemplateId($purpose);
        $emailTpl   = cdp_getEmailTemplatesdg1i4($emailTplId);

        if ($emailTpl) {
            $emailBody = str_replace(
                ['[USERNAME]', '[SITE_NAME]', '[PASSWORD]', '[IP]', '[URL]', '[TTL]'],
                [
                    ucfirst($name),
                    $this->core->site_name,
                    $code,
                    (new User())->cdp_getUserIP(),
                    $this->core->site_url,
                    '5 minutes',
                ],
                $emailTpl->body
            );

            $emailBody = cdp_cleanOutx($emailBody);
            $subject   = mb_convert_encoding($emailTpl->subject, 'UTF-8', 'UTF-8');

            if ($this->core->mailer === 'PHP') {
                $headers  = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: {$this->core->site_name} <{$this->core->email_address}>\r\n";
                if (!mail($email, $subject, $emailBody, $headers)) {
                    return ['ok' => false, 'error' => 'PHP Mail() failed.'];
                }

            } elseif ($this->core->mailer === 'SMTP') {
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host       = $this->core->smtp_host;
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $this->core->smtp_user;
                    $mail->Password   = $this->core->smtp_password;
                    $mail->SMTPSecure = $this->core->smtp_secure ?: 'tls';
                    $mail->Port       = $this->core->smtp_port;
                    $mail->setFrom($this->core->email_address, $this->core->smtp_names);
                    $mail->addAddress($email);
                    $mail->isHTML(true);
                    $mail->CharSet = 'UTF-8';
                    $mail->Subject = $subject;
                    $mail->Body    = "<html><body>{$emailBody}</body></html>";
                    $mail->SMTPOptions = [
                        'ssl' => [
                            'verify_peer'       => false,
                            'verify_peer_name'  => false,
                            'allow_self_signed' => true,
                        ],
                    ];
                    $mail->send();
                } catch (\Exception $e) {
                    return ['ok' => false, 'error' => 'SMTP send error: ' . $mail->ErrorInfo];
                }
            } else {
                return ['ok' => false, 'error' => 'Unknown mailer configured.'];
            }
        } else {
            return ['ok' => false, 'error' => "Email template #{$emailTplId} not found."];
        }

        return ['ok' => true];
    }

    public function sendOtpWhatsApp($email, $name, $code, $purpose) {
        return $this->queued(function () use ($email, $name, $code, $purpose) {
            return $this->sendOtpWhatsAppNow($email, $name, $code, $purpose);
        });
    }

    private function sendOtpWhatsAppNow($email, $name, $code, $purpose) {
        $userInfo = $this->user->cdp_getUserInfo($email);

        $whatsappTemplateId = ($purpose === 'password reset') ? 9 : 10;
        $tpl = getTemplateWhatsApp($whatsappTemplateId);

        if ($tpl) {
            $body = str_replace(
                ['[USERNAME]', '[SITE_NAME]', '[PASSWORD]', '[IP]', '[TTL]'],
                [
                    ucfirst($name),
                    $this->core->site_name,
                    $code,
                    (new User())->cdp_getUserIP(),
                    '5 minutes',
                ],
                $tpl->body
            );
            sendNotificationWhatsApp_v2($userInfo, $body, null, ['force_sms' => true]);
        } else {
            return ['ok' => false, 'error' => "WhatsApp template #{$whatsappTemplateId} not found."];
        }

        return ['ok' => true];
    }

    public function isTrustedDevice($userId) {
        if (empty($_COOKIE['trusted_device'])) return false;

        $parts = explode(':', $_COOKIE['trusted_device']);
        if (count($parts) !== 2) return false;
        [$selector, $verifier] = $parts;

        $this->db->cdp_query("SELECT * FROM cdb_auth_trusted_devices
            WHERE selector=:selector AND user_id=:user_id AND revoked_at IS NULL LIMIT 1");
        $this->db->bind(':selector', $selector);
        $this->db->bind(':user_id',  (int) $userId);
        $row = $this->db->cdp_registro();

        if (!$row || strtotime($row->expires_at) < time()) return false;

        $hash = hash('sha256', $verifier . '|' . $this->secret());
        if (!hash_equals($row->verifier_hash, $hash)) return false;

        $this->db->cdp_query("UPDATE cdb_auth_trusted_devices SET last_used_at=:last_used_at WHERE id=:id");
        $this->db->bind(':last_used_at', date('Y-m-d H:i:s'));
        $this->db->bind(':id',           (int) $row->id);
        $this->db->cdp_execute();
        $this->storeDeviceDetails((int) $row->id);

        return true;
    }

    /**
     * Address and browser of a remembered device (cdb_auth_trusted_devices.ip / user_agent, added by
     * migrations/2026_11_26_trusted_device_details.sql), written when the device is remembered and
     * refreshed each time it skips the code. A separate UPDATE, so remembering a device never depends
     * on the columns: before the migration runs this does nothing.
     */
    private function storeDeviceDetails($deviceId) {
        static $hasColumns = null;
        if ($hasColumns === null) {
            $this->db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_auth_trusted_devices' AND COLUMN_NAME IN ('ip', 'user_agent')");
            $c = $this->db->cdp_registro();
            $hasColumns = $c && (int) $c->n === 2;
        }
        if (!$hasColumns || (int) $deviceId <= 0) return;
        // The connecting address. Client-IP / X-Forwarded-For can be set by anyone, so they are only
        // believed when the connection itself comes from a private or loopback address (a reverse proxy
        // or load balancer in front of the app), and only when they hold a valid IP.
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $direct = $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        if (!$direct) {
            foreach (['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP'] as $k) {
                $fwd = trim(explode(',', (string) ($_SERVER[$k] ?? ''))[0]);
                if ($fwd !== '' && filter_var($fwd, FILTER_VALIDATE_IP) !== false) { $ip = $fwd; break; }
            }
        }
        // User agents are ASCII; dropping anything else keeps the cut at 255 from splitting a character.
        $ua = substr(preg_replace('/[^\x20-\x7E]/', '', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);
        $this->db->cdp_query("UPDATE cdb_auth_trusted_devices SET ip=:ip, user_agent=:ua WHERE id=:id");
        $this->db->bind(':ip', $ip !== '' ? substr($ip, 0, 45) : null);
        $this->db->bind(':ua', $ua !== '' ? $ua : null);
        $this->db->bind(':id', (int) $deviceId);
        $this->db->cdp_execute();
    }

    public function rememberTrustedDevice($userId) {
        $selector = bin2hex(random_bytes(12));
        $verifier = bin2hex(random_bytes(32));
        $hash     = hash('sha256', $verifier . '|' . $this->secret());
        $ttl      = self::TRUSTED_DEVICE_DAYS * 86400;
        $expires  = date('Y-m-d H:i:s', time() + $ttl);

        $this->db->cdp_query("INSERT INTO cdb_auth_trusted_devices
            (user_id, selector, verifier_hash, expires_at, created_at)
            VALUES (:user_id, :selector, :verifier_hash, :expires_at, :created_at)");
        $this->db->bind(':user_id',       (int) $userId);
        $this->db->bind(':selector',      $selector);
        $this->db->bind(':verifier_hash', $hash);
        $this->db->bind(':expires_at',    $expires);
        $this->db->bind(':created_at',    date('Y-m-d H:i:s'));
        $this->db->cdp_execute();
        $this->storeDeviceDetails((int) $this->db->dbh->lastInsertId());

        setcookie('trusted_device', $selector . ':' . $verifier, [
            'expires'  => time() + $ttl,
            'path'     => '/',
            'httponly' => true,
            'secure'   => true,
            'samesite' => 'Lax',
        ]);
    }

    public function revokeAllTrustedDevices($userId) {
        $this->db->cdp_query("UPDATE cdb_auth_trusted_devices
            SET revoked_at=:now
            WHERE user_id=:user_id AND revoked_at IS NULL");
        $this->db->bind(':now',     date('Y-m-d H:i:s'));
        $this->db->bind(':user_id', (int) $userId);
        $this->db->cdp_execute();

        setcookie('trusted_device', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'secure'   => true,
            'samesite' => 'Lax',
        ]);
    }

    public function createResetSession($userId, $ttl = 900) {
        $token = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $token . '|' . $this->secret());

        $this->db->cdp_query("INSERT INTO cdb_password_reset_sessions
            (user_id, token_hash, expires_at, created_at)
            VALUES (:user_id, :token_hash, :expires_at, :created_at)");
        $this->db->bind(':user_id',    (int) $userId);
        $this->db->bind(':token_hash', $hash);
        $this->db->bind(':expires_at', date('Y-m-d H:i:s', time() + $ttl));
        $this->db->bind(':created_at', date('Y-m-d H:i:s'));
        $this->db->cdp_execute();

        return $token;
    }

    public function consumeResetSession($token) {
        $hash = hash('sha256', $token . '|' . $this->secret());

        $this->db->cdp_query("SELECT * FROM cdb_password_reset_sessions
            WHERE token_hash=:token_hash AND consumed_at IS NULL ORDER BY id DESC LIMIT 1");
        $this->db->bind(':token_hash', $hash);
        $row = $this->db->cdp_registro();

        if (!$row || strtotime($row->expires_at) < time()) return false;

        $this->db->cdp_query("UPDATE cdb_password_reset_sessions
            SET consumed_at=:consumed_at WHERE id=:id");
        $this->db->bind(':consumed_at', date('Y-m-d H:i:s'));
        $this->db->bind(':id',          (int) $row->id);
        $this->db->cdp_execute();

        return (int) $row->user_id;
    }

    private function secret() {
        return hash('sha256', CDP_DB_NAME . '|' . CDP_DB_USER . '|otp');
    }
}