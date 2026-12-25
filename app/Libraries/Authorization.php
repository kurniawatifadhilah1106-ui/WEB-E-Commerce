<?php
declare(strict_types=1);

namespace App\Libraries;

/** Authorization backed by role/permission tables (RBAC). */
final class Authorization
{
    /**
     * Peran induk memperoleh izin seluruh peran turunannya (anak, cucu, dst).
     * $parentByCode memetakan kode peran => kode peran induknya.
     */
    public static function expandRoleCodes(array $roleCodes, array $parentByCode): array
    {
        $held = [];
        foreach ($roleCodes as $code) {
            if (is_string($code) && $code !== '') {
                $held[$code] = true;
            }
        }
        $expanded = $held;
        foreach (array_keys($parentByCode) as $code) {
            $cursor = $code;
            $seen = [];
            while (is_string($cursor) && $cursor !== '' && !isset($seen[$cursor])) {
                $seen[$cursor] = true;
                $cursor = $parentByCode[$cursor] ?? null;
                if (is_string($cursor) && isset($held[$cursor])) {
                    $expanded[$code] = true; // $code adalah turunan dari peran yang dimiliki
                    break;
                }
            }
        }
        return array_keys($expanded);
    }

    public function hasPermission(int $userId, string $permission): bool
    {
        if ($userId < 1 || $permission === '') {
            return false;
        }
        $db = db_connect();
        $user = $db->table('pengguna')->select('peran,aktif')->where('id', $userId)->get()->getRowArray();
        if (!$user || !(bool) $user['aktif']) {
            return false;
        }
        $roleRows = $db->table('pengguna_peran pp')
            ->select('r.kode,r.parent_id')
            ->join('peran r', 'r.id=pp.peran_id')
            ->where('pp.pengguna_id', $userId)->get()->getResultArray();
        $roleRows[] = ['kode' => $user['peran'], 'parent_id' => null]; // legacy compatibility
        $roleCodes = array_values(array_unique(array_column($roleRows, 'kode')));
        if (in_array('admin_utama', $roleCodes, true)) return true;
        $parentById = [];
        foreach ($db->table('peran')->select('id,kode,parent_id')->get()->getResultArray() as $row) {
            $parentById[$row['kode']] = null;
            if ($row['parent_id']) {
                $parent = $db->table('peran')->select('kode')->where('id', $row['parent_id'])->get()->getRowArray();
                $parentById[$row['kode']] = $parent['kode'] ?? null;
            }
        }
        $expanded = self::expandRoleCodes($roleCodes, $parentById);
        if ($expanded === []) {
            return false;
        }
        $granted = $db->table('peran_izin pi')
            ->join('peran r', 'r.id=pi.peran_id')
            ->join('izin i', 'i.id=pi.izin_id')
            ->whereIn('r.kode', $expanded)
            ->where('i.kode', $permission)
            ->countAllResults() > 0;
        if ($granted) return true;
        return $db->table('izin_sementara izs')
            ->join('izin i','i.id=izs.izin_id')
            ->where('izs.pengguna_id',$userId)
            ->where('i.kode',$permission)
            ->where('izs.berlaku_mulai <=',date('Y-m-d H:i:s'))
            ->where('izs.berakhir_pada >',date('Y-m-d H:i:s'))
            ->where('izs.dicabut_pada',null)
            ->countAllResults() > 0;
    }

    public function permissionsForUser(int $userId): array
    {
        $db = db_connect();
        $user = $db->table('pengguna')->select('peran,aktif')->where('id', $userId)->get()->getRowArray();
        if (!$user || !(bool) $user['aktif']) return [];
        $codes = $db->table('pengguna_peran pp')->select('r.kode')->join('peran r','r.id=pp.peran_id')->where('pp.pengguna_id',$userId)->get()->getResultArray();
        $codes[] = ['kode' => $user['peran']];
        $roleCodes = array_values(array_unique(array_column($codes, 'kode')));
        if (in_array('admin_utama', $roleCodes, true)) return ['*'];
        $parentByCode = [];
        foreach ($db->table('peran')->select('id,kode,parent_id')->get()->getResultArray() as $r) {
            $parentByCode[$r['kode']] = null;
            if ($r['parent_id']) {
                $p = $db->table('peran')->select('kode')->where('id',$r['parent_id'])->get()->getRowArray();
                $parentByCode[$r['kode']] = $p['kode'] ?? null;
            }
        }
        $expanded = self::expandRoleCodes($roleCodes, $parentByCode);
        if (!$expanded) return [];
        $codes = array_column($db->table('peran_izin pi')->select('i.kode')->join('peran r','r.id=pi.peran_id')->join('izin i','i.id=pi.izin_id')->whereIn('r.kode',$expanded)->get()->getResultArray(),'kode');
        $temporary = $db->table('izin_sementara izs')->select('i.kode')->join('izin i','i.id=izs.izin_id')->where('izs.pengguna_id',$userId)->where('izs.berlaku_mulai <=',date('Y-m-d H:i:s'))->where('izs.berakhir_pada >',date('Y-m-d H:i:s'))->where('izs.dicabut_pada',null)->get()->getResultArray();
        return array_values(array_unique(array_merge($codes,array_column($temporary,'kode'))));
    }
}
