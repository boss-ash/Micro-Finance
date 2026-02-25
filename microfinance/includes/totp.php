<?php
/**
 * TOTP (RFC 6238) for Google Authenticator compatible 2FA.
 */

function totp_base32_decode($input) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $input = strtoupper(rtrim(preg_replace('/[^A-Z2-7]/', '', $input), '='));
    $out = '';
    $v = 0;
    $vbits = 0;
    for ($i = 0; $i < strlen($input); $i++) {
        $pos = strpos($alphabet, $input[$i]);
        if ($pos === false) continue;
        $v = ($v << 5) | $pos;
        $vbits += 5;
        if ($vbits >= 8) {
            $vbits -= 8;
            $out .= chr(($v >> $vbits) & 0xFF);
        }
    }
    return $out;
}

function totp_base32_encode($input) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $out = '';
    $v = 0;
    $vbits = 0;
    for ($i = 0; $i < strlen($input); $i++) {
        $v = ($v << 8) | (ord($input[$i]) & 0xFF);
        $vbits += 8;
        while ($vbits >= 5) {
            $vbits -= 5;
            $out .= $alphabet[($v >> $vbits) & 0x1F];
        }
    }
    if ($vbits > 0) $out .= $alphabet[($v << (5 - $vbits)) & 0x1F];
    return $out;
}

function totp_generate_secret($length = 16) {
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= chr(random_int(0, 255));
    }
    return totp_base32_encode($secret);
}

function totp_get_code($secret_base32, $time_slice = null) {
    if ($time_slice === null) $time_slice = floor(time() / 30);
    $secret = totp_base32_decode($secret_base32);
    if ($secret === '') return '';
    $time = pack('N*', 0) . pack('N', $time_slice);
    $hash = hash_hmac('sha1', $time, $secret, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $code = (
        ((ord($hash[$offset]) & 0x7F) << 24) |
        ((ord($hash[$offset + 1]) & 0xFF) << 16) |
        ((ord($hash[$offset + 2]) & 0xFF) << 8) |
        (ord($hash[$offset + 3]) & 0xFF)
    ) % 1000000;
    return str_pad((string)$code, 6, '0', STR_PAD_LEFT);
}

function totp_verify($secret_base32, $code, $window = 1) {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return false;
    $time_slice = floor(time() / 30);
    for ($i = -$window; $i <= $window; $i++) {
        if (totp_get_code($secret_base32, $time_slice + $i) === $code) {
            return true;
        }
    }
    return false;
}
