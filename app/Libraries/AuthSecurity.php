<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Utilitas autentikasi tanpa ketergantungan framework agar aturan keamanan
 * dapat diuji terpisah dan dipakai ulang oleh controller maupun job.
 */
final class AuthSecurity
{
    private const COMMON_PASSWORDS = [
        'password', 'password1', 'password12', 'password123', 'password1234', 'passw0rd', 'p@ssw0rd', 'p@ssword123',
        'qwerty', 'qwerty123', 'qwertyuiop', 'qwerty12345', 'asdfghjkl', 'zxcvbnm123', '1q2w3e4r', '1qaz2wsx',
        'admin', 'admin123', 'admin1234', 'admin12345', 'administrator', 'letmein123', 'welcome123', 'welcome1',
        '12345678', '123456789', '1234567890', '12345678910', '0987654321', '11111111', '00000000', '123123123',
        'iloveyou', 'iloveyou123', 'sayangku123', 'bismillah123', 'indonesia123', 'indonesia1', 'rahasia123', 'katasandi123',
        'monkey123', 'dragon123', 'football123', 'baseball123', 'abc12345', 'abcd1234', 'abc123456', 'master123',
        'toko', 'toko1', 'toko123', 'toko2026', 'polinela123', 'lampung123', 'bandarlampung1',
        'changeme', 'changeme123', 'default123', 'test1234', 'testing123', 'secret123', 'login12345', 'user12345',
    ];

    public const PRIVACY_POLICY_VERSION = '2026.11';

    /** Teks kebijakan yang sama ditampilkan pada pendaftaran, penggantian, dan pengaturan ulang sandi. */
    public static function policyText(): string
    {
        return 'Kata sandi minimal 10 karakter, memuat huruf besar, huruf kecil, angka, dan simbol, serta bukan kata sandi yang umum.';
    }

    /** @return array<string,string> daftar kesalahan berdasarkan aturan */
    public static function passwordErrors(string $password): array
    {
        $errors = [];
        if (strlen($password) < 10) $errors['panjang'] = 'Kata sandi minimal 10 karakter.';
        if (!preg_match('/[a-z]/', $password)) $errors['huruf_kecil'] = 'Wajib memiliki huruf kecil.';
        if (!preg_match('/[A-Z]/', $password)) $errors['huruf_besar'] = 'Wajib memiliki huruf besar.';
        if (!preg_match('/[0-9]/', $password)) $errors['angka'] = 'Wajib memiliki angka.';
        if (!preg_match('/[^a-zA-Z0-9]/', $password)) $errors['simbol'] = 'Wajib memiliki simbol.';
        if (in_array(strtolower($password), self::COMMON_PASSWORDS, true)) {
            $errors['umum'] = 'Kata sandi terlalu umum.';
        }
        return $errors;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function createToken(int $bytes = 32): string
    {
        if ($bytes < 16 || $bytes > 128) {
            throw new \InvalidArgumentException('Panjang token harus 16 sampai 128 byte.');
        }
        return bin2hex(random_bytes($bytes));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function encryptTotpSecret(string $secret): string
    {
        $configured = (string) (getenv('TOKO_ENCRYPTION_KEY') ?: env('encryption.key'));
        if (strlen($configured) < 32) throw new \RuntimeException('TOKO_ENCRYPTION_KEY wajib diisi minimal 32 karakter sebelum 2FA diaktifkan.');
        $key = hash('sha256', $configured, true);
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) throw new \RuntimeException('Secret 2FA gagal dienkripsi.');
        return 'enc:v1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decryptTotpSecret(string $stored): string
    {
        if (!str_starts_with($stored, 'enc:v1:')) throw new \RuntimeException('Secret 2FA lama tidak terenkripsi; nonaktifkan dan aktifkan ulang 2FA.');
        $configured = (string) (getenv('TOKO_ENCRYPTION_KEY') ?: env('encryption.key'));
        if (strlen($configured) < 32) throw new \RuntimeException('TOKO_ENCRYPTION_KEY belum dikonfigurasi.');
        $raw = base64_decode(substr($stored, 7), true);
        if ($raw === false || strlen($raw) < 29) throw new \RuntimeException('Data secret 2FA rusak.');
        $key = hash('sha256', $configured, true);
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) throw new \RuntimeException('Secret 2FA tidak dapat dibuka; periksa kunci enkripsi.');
        return $plain;
    }

    public static function generateTotpSecret(int $length = 32): string
    {
        if ($length < 16 || $length > 64) throw new \InvalidArgumentException('Panjang secret TOTP harus 16 sampai 64 karakter.');
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bytes = random_bytes($length);
        $secret = '';
        for ($i = 0; $i < $length; $i++) $secret .= $alphabet[ord($bytes[$i]) & 31];
        return $secret;
    }


    /** Mengembalikan nomor langkah 30 detik yang cocok dengan kode, atau null. */
    public static function totpMatchStep(string $secret, string $code, ?int $timestamp = null, int $window = 1): ?int
    {
        if (!preg_match('/^\d{6}$/', $code) || $secret === '' || $window < 0 || $window > 2) {
            return null;
        }
        $counter = intdiv($timestamp ?? time(), 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals(self::totpAt($secret, $counter + $offset), $code)) {
                return $counter + $offset;
            }
        }
        return null;
    }

    /** Verifikasi TOTP yang menolak pemakaian ulang langkah yang sama (atau lebih lama) untuk pengguna ini. */
    public static function verifyTotpOnce(int $userId, string $secret, string $code): bool
    {
        $step = self::totpMatchStep($secret, $code);
        if ($step === null || $userId < 1) {
            return false;
        }
        $db = db_connect();
        $db->query('UPDATE pengguna SET totp_langkah_terakhir=? WHERE id=? AND (totp_langkah_terakhir IS NULL OR totp_langkah_terakhir<?)', [$step, $userId, $step]);
        return $db->affectedRows() === 1;
    }

    public static function verifyTotp(string $secret, string $code, ?int $timestamp = null, int $window = 1): bool
    {
        if (!preg_match('/^\d{6}$/', $code) || $secret === '' || $window < 0 || $window > 2) {
            return false;
        }
        $timestamp ??= time();
        $counter = intdiv($timestamp, 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals(self::totpAt($secret, $counter + $offset), $code)) return true;
        }
        return false;
    }

    public static function totpAt(string $secret, int $counter): string
    {
        $key = self::base32Decode($secret);
        $high = intdiv($counter, 0x100000000);
        $low = $counter % 0x100000000;
        $binaryCounter = pack('N2', $high, $low);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
        return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $input): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $input = strtoupper(rtrim($input, '='));
        $buffer = 0;
        $bits = 0;
        $output = '';
        foreach (str_split($input) as $char) {
            $value = strpos($alphabet, $char);
            if ($value === false) throw new \InvalidArgumentException('Secret TOTP bukan Base32 yang valid.');
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $output .= chr(($buffer >> $bits) & 0xff);
            }
        }
        if ($output === '') throw new \InvalidArgumentException('Secret TOTP kosong.');
        return $output;
    }
}
