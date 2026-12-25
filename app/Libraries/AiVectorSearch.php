<?php
declare(strict_types=1);
namespace App\Libraries;

/** Cosine similarity for stored embedding vectors; embedding generation is delegated to a provider adapter. */
final class AiVectorSearch
{
    public static function cosineSimilarity(array $left, array $right): float
    {
        if ($left === [] || count($left) !== count($right)) throw new \InvalidArgumentException('Vektor harus memiliki panjang sama dan tidak kosong.');
        $dot=0.0;$a=0.0;$b=0.0;
        foreach ($left as $i=>$value) {
            if (!is_numeric($value) || !is_numeric($right[$i])) throw new \InvalidArgumentException('Vektor hanya boleh berisi angka.');
            $x=(float)$value;$y=(float)$right[$i];$dot+=$x*$y;$a+=$x*$x;$b+=$y*$y;
        }
        if ($a<=0.0 || $b<=0.0) return 0.0;
        return max(-1.0,min(1.0,$dot/(sqrt($a)*sqrt($b))));
    }

    public function search(int $userId, array $queryVector, int $limit=10): array
    {
        if ($userId<1 || $queryVector===[]) return [];
        $rows=db_connect()->table('ai_embedding')->where('pengguna_id',$userId)->get()->getResultArray();
        $scored=[];
        foreach($rows as $row){$vector=json_decode((string)$row['vektor'],true);if(!is_array($vector))continue;
            try{$score=self::cosineSimilarity($queryVector,$vector);}catch(\InvalidArgumentException){continue;}
            $scored[]=['jenis_dokumen'=>$row['jenis_dokumen'],'dokumen_id'=>(int)$row['dokumen_id'],'skor'=>round($score,6)];
        }
        usort($scored,static fn(array $a,array $b):int=>$b['skor']<=>$a['skor']);
        return array_slice($scored,0,max(1,min(50,$limit)));
    }
}
