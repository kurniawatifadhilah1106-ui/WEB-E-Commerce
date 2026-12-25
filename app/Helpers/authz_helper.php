<?php
declare(strict_types=1);

if (!function_exists('can')) {
    /** Memeriksa izin pengguna yang sedang masuk (hasil di-cache per permintaan). */
    function can(string $permission): bool
    {
        static $cache = [];
        $userId = (int) session('user_id');
        $key = $userId . '|' . $permission;
        if (!array_key_exists($key, $cache)) {
            $cache[$key] = $userId > 0 && (new \App\Libraries\Authorization())->hasPermission($userId, $permission);
        }
        return $cache[$key];
    }
}
