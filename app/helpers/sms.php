<?php
/**
 * Heramba Fashion — SMS Helper (mobile OTP login)
 * ================================================
 * SMS_PROVIDER decides how a login code reaches the customer:
 *   'log'   Local development only. The code is written to /logs/sms.log.
 *   'msg91' Real SMS through MSG91's OTP API (needs MSG91_AUTH_KEY and
 *           MSG91_TEMPLATE_ID — a DLT-approved OTP template).
 *   ''      Mobile OTP login is off; the login popup offers email login only.
 */

declare(strict_types=1);

if (!function_exists('sms_otp_enabled')) {
    /** True when mobile OTP login can actually deliver a code. */
    function sms_otp_enabled(): bool
    {
        if (SMS_PROVIDER === 'log') {
            return true;
        }
        if (SMS_PROVIDER === 'msg91') {
            return MSG91_AUTH_KEY !== '' && MSG91_TEMPLATE_ID !== '';
        }
        return false;
    }
}

if (!function_exists('send_sms_otp')) {
    /**
     * Send a one-time login code to an Indian mobile number.
     *
     * @param string $mobile10 10-digit Indian mobile number (no country code)
     * @param string $code     The numeric OTP to deliver
     */
    function send_sms_otp(string $mobile10, string $code): bool
    {
        if (!preg_match('/^[6-9]\d{9}$/', $mobile10) || !preg_match('/^\d{4,8}$/', $code)) {
            return false;
        }

        if (SMS_PROVIDER === 'log') {
            $line = sprintf(
                "[%s] [DEV SMS INTERCEPTED] To: +91%s  Code: %s  (Your %s login code)\n",
                date('Y-m-d H:i:s'),
                $mobile10,
                $code,
                SITE_NAME
            );
            return @file_put_contents(LOG_DIR . 'sms.log', $line, FILE_APPEND | LOCK_EX) !== false;
        }

        if (SMS_PROVIDER === 'msg91' && sms_otp_enabled()) {
            if (!function_exists('curl_init')) {
                error_log('[SMS] curl extension missing; cannot reach MSG91.');
                return false;
            }
            // MSG91 OTP API v5: we generate the code ourselves and pass it in,
            // so verification stays in our own database.
            $url = 'https://control.msg91.com/api/v5/otp?' . http_build_query([
                'template_id' => MSG91_TEMPLATE_ID,
                'mobile'      => '91' . $mobile10,
                'otp'         => $code,
            ]);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => '{}',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => [
                    'authkey: ' . MSG91_AUTH_KEY,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
            ]);
            $body   = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err    = curl_error($ch);
            curl_close($ch);

            $json = is_string($body) ? json_decode($body, true) : null;
            if ($status >= 200 && $status < 300 && is_array($json) && ($json['type'] ?? '') === 'success') {
                return true;
            }
            error_log('[SMS] MSG91 send failed (HTTP ' . $status . '): ' . ($err !== '' ? $err : substr((string) $body, 0, 300)));
            return false;
        }

        return false;
    }
}
