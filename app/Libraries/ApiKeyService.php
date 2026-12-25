<?php
declare(strict_types=1);
namespace App\Libraries;

/** API tokens are shown once; only SHA-256 hashes are stored. */
final class ApiKeyService
{
    public function issue(int $userId, string $name, array $permissions = ['products.read'], ?string $expiresAt = null): array
    {
        if ($userId < 1 || trim($name) === '') throw new \InvalidArgumentException('Pengguna dan nama kunci wajib diisi.');
        $token = 'sk_live_' . bin2hex(random_bytes(32));
        db_connect()->table('api_key')->insert([
            'pengguna_id' => $userId,
            'nama' => mb_substr(trim($name), 0, 100),
            'key_hash' => hash('sha256', $token),
            'izin' => json_encode(array_values(array_unique($permissions)), JSON_THROW_ON_ERROR),
            'kedaluwarsa_pada' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return ['token' => $token, 'id' => (int) db_connect()->insertID()];
    }

    public function authenticate(string $token): ?array
    {
        if (!preg_match('/^sk_live_[a-f0-9]{64}$/', $token)) return null;
        $row = db_connect()->table('api_key k')->select('k.*,u.aktif,u.nama')
            ->join('pengguna u', 'u.id=k.pengguna_id')->where('k.key_hash', hash('sha256', $token))
            ->where('u.aktif', 1)->get()->getRowArray();
        if (!$row) return null;
        if (!empty($row['kedaluwarsa_pada']) && strtotime($row['kedaluwarsa_pada']) <= time()) return null;
        db_connect()->table('api_key')->where('id', $row['id'])->update(['terakhir_dipakai' => date('Y-m-d H:i:s')]);
        $row['izin'] = json_decode((string) ($row['izin'] ?? '[]'), true) ?: [];
        return $row;
    }

    public function revoke(int $id, int $userId): bool
    {
        return db_connect()->table('api_key')->where(['id' => $id, 'pengguna_id' => $userId])->delete();
    }
}
