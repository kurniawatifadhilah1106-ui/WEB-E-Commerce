<?php
declare(strict_types=1);
namespace App\Libraries;

/** Records repeatable keyword-based baseline evaluations; human review remains required for semantic quality. */
final class AiEvaluationRunner
{
    public function evaluate(string $feature,string $caseId,string $answer,array $expectedKeywords,string $modelVersion,?int $reviewerId=null): float
    {
        if(trim($feature)===''||trim($caseId)===''||trim($answer)===''||$expectedKeywords===[])throw new \InvalidArgumentException('Data evaluasi belum lengkap.');
        $answer=mb_strtolower(AiGovernance::redact($answer));$matched=0;
        foreach($expectedKeywords as $keyword)if(is_string($keyword)&&$keyword!==''&&str_contains($answer,mb_strtolower($keyword)))$matched++;
        $score=round(100*$matched/count($expectedKeywords),2);
        db_connect()->table('ai_evaluasi')->insert([
            'fitur'=>substr($feature,0,100),'kasus_uji'=>substr($caseId,0,190),'skor'=>$score,
            'catatan'=>'Baseline keyword score; wajib ditinjau manusia untuk kualitas semantik.',
            'dievaluasi_oleh'=>$reviewerId,'model_version'=>substr($modelVersion,0,100),'created_at'=>date('Y-m-d H:i:s'),
        ]);
        return $score;
    }

    public function report(string $feature): array
    {
        return db_connect()->table('ai_evaluasi')->select('model_version,COUNT(*) AS jumlah,AVG(skor) AS skor_rata_rata,MIN(skor) AS skor_minimum,MAX(skor) AS skor_maksimum')
            ->where('fitur',$feature)->groupBy('model_version')->orderBy('model_version')->get()->getResultArray();
    }
}
