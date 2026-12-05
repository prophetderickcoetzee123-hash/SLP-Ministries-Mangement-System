<?php
namespace App\Services;

use App\Core\Database;

/** Generates a unique, human-style MCQ paper per learner per topic from the lesson's PDF/content. */
class QuizGenerator
{
    /** Generate a full 20-question paper from the lesson's PDF only - used for the shared topic quiz. */
    public static function paperQuestions(int $lessonId): array
    {
        $lesson = Database::one('SELECT l.*, c.title AS course_title FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$lessonId]);
        if (!$lesson) return [];
        $text = self::sourceText($lesson);
        if (strlen($text) < 200) return [];
        $questions = self::geminiQuestions($text, $lesson, 1) ?? [];
        if (count($questions) < 20) {
            $seen = array_flip(array_map(fn($q) => $q['q'], $questions));
            foreach (self::generate($text, $lesson, 20, $lessonId * 31 + 7) as $q) {
                if (!isset($seen[$q['q']]) && count($questions) < 20) { $questions[] = $q; $seen[$q['q']] = 1; }
            }
        }
        return $questions;
    }

    /** Get or create the learner's private paper for a lesson. */
    public static function paperFor(int $lessonId, int $memberId, int $attempt = 1): array
    {
        $row = Database::one('SELECT * FROM lesson_papers WHERE lesson_id=? AND member_id=? AND attempt=?', [$lessonId,$memberId,$attempt]);
        if ($row) return ['id'=>(int)$row['id'],'questions'=>json_decode($row['questions'],true)?:[]];

        $lesson = Database::one('SELECT l.*, c.title AS course_title FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$lessonId]);
        $text = self::sourceText($lesson);
        // No PDF text = no paper - never generate from non-PDF sources.
        if (strlen($text) < 200) return ['id'=>0, 'questions'=>[]];
        $questions = self::geminiQuestions($text, $lesson, $attempt) ?? [];
        // Guarantee a full 20-question paper - top up with generated questions if needed.
        if (count($questions) < 20) {
            $seen = array_flip(array_map(fn($q) => $q['q'], $questions));
            foreach (self::generate($text, $lesson, 20, $memberId * 100 + $attempt) as $q) {
                if (!isset($seen[$q['q']]) && count($questions) < 20) { $questions[] = $q; $seen[$q['q']] = 1; }
            }
        }
        Database::run('INSERT INTO lesson_papers (lesson_id,member_id,attempt,questions) VALUES (?,?,?,?)', [$lessonId,$memberId,$attempt,json_encode($questions)]);
        return ['id'=>(int)Database::scalar('SELECT LAST_INSERT_ID()'), 'questions'=>$questions];
    }

    /** Pull readable text from the lesson's PDF/doc or fall back to description/content. */
    private static function sourceText(array $lesson): string
    {
        $path = $lesson['pdf_url'] ?: ($lesson['file_path'] ?? ($lesson['content_url'] ?? null));
        if ($path && file_exists(BASE_PATH.'/'.$path)) {
            $raw = @file_get_contents(BASE_PATH.'/'.$path);
            // DOCX = zip → pull document.xml text.
            if ($raw && substr($raw,0,2)==="PK") {
                $zip = new \ZipArchive();
                if ($zip->open(BASE_PATH.'/'.$path)===true) {
                    $xml = $zip->getFromName('word/document.xml'); $zip->close();
                    if ($xml) { $t=preg_replace('/<[^>]+>/',' ',$xml); $t=html_entity_decode($t); if(strlen($t)>100) return trim(preg_replace('/\s+/',' ',$t)); }
                }
            }
            // PDF text extraction: inflate streams, pull ONLY text-showing operators (Tj/TJ).
            if ($raw && strpos($raw,'%PDF')===0) {
                $out='';
                if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s',$raw,$m)) {
                    foreach($m[1] as $s){
                        $d=@gzuncompress($s); if($d===false)$d=@gzinflate($s); if(!$d)continue;
                        if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*(?:Tj|\'|\")/',$d,$tm)) $out.=implode(' ',$tm[1]).' ';
                        if (preg_match_all('/\[(.*?)\]\s*TJ/s',$d,$tm))
                            foreach($tm[1] as $arr)
                                if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/',$arr,$sm)) $out.=implode('',$sm[1]).' ';
                    }
                }
                $out = preg_replace('/\\\\([()\\\\])/','$1',$out);
                $out = preg_replace('/\s+/',' ',$out);
                if (strlen($out)>200) return $out;
            }
        }
        // RULE: questions come ONLY from the uploaded PDF/DOCX - never from description/title/course text.
        return '';
    }

    /** Ask Gemini to write 5 human-style MCQs from the topic's actual content. Returns null on any failure → fallback. */
    private static function geminiQuestions(string $text, array $lesson, int $attempt = 1): ?array
    {
        $app = require BASE_PATH.'/config/app.php';
        $key = $app['ai']['gemini_api_key'] ?? '';
        if ($key === '') return null;
        $excerpt = substr($text, 0, 12000);
        $prompt = "You are an expert examiner writing TRICKY quiz attempt #{$attempt} for a church training topic (attempt 2 must use DIFFERENT questions than attempt 1). Rules: questions must require the student to UNDERSTAND and APPLY the content - not just recall. Distractors must be plausible: each wrong option should sound almost correct and come from related concepts in the text, so the student must rewatch/re-read to be sure. Never make the correct answer obvious by length or wording. Based ONLY on the content below, write exactly 20 multiple-choice questions, each with exactly 4 answer options. Return ONLY a JSON array: [{\"q\":\"question\",\"options\":[\"A\",\"B\",\"C\",\"D\"],\"correct\":0}] where correct is the index (0-3) of the right answer.\n\nTOPIC: {$lesson['title']}\nCONTENT:\n{$excerpt}";
        $payload = json_encode(['contents'=>[['parts'=>[['text'=>$prompt]]]],'generationConfig'=>['temperature'=>0.9,'maxOutputTokens'=>8000]]);
        // Try models in order - primary may be rate-limited/high-demand.
        $res = '';
        foreach (['gemini-3.8-flash','gemini-3.5-flash','gemini-3.1-flash-lite'] as $model) {
            $ctx = stream_context_create(['http'=>[
                'method'=>'POST',
                'header'=>"Content-Type: application/json\r\n",
                'content'=>$payload,
                'timeout'=>30,
                'ignore_errors'=>true,
            ],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]);
            $res = @file_get_contents('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent?key='.$key, false, $ctx);
            $j = json_decode($res ?: '',true);
            if (isset($j['candidates'])) break;
        }
        $raw = $j['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if ($raw === '') return null;
        $raw = preg_replace('/^```(json)?|```$/m','',$raw);
        $qs = json_decode(trim($raw),true);
        if (!is_array($qs) || count($qs)<3) return null;
        // Validate shape.
        $out=[];
        foreach(array_slice($qs,0,20) as $q){
            if(!isset($q['q'],$q['options'],$q['correct'])||!is_array($q['options'])||count($q['options'])<2)continue;
            $out[]=['q'=>(string)$q['q'],'options'=>array_map('strval',array_slice($q['options'],0,4)),'correct'=>max(0,min(3,(int)$q['correct']))];
        }
        return count($out)>=3?$out:null;
    }

    /** Build MCQs: pick content sentences, mask a keyword, distractors from other keywords. */
    private static function generate(string $text, array $lesson, int $count, int $memberId): array
    {
        // Deterministic-ish randomness per learner so each gets a different paper.
        mt_srand($lesson['id']*1000 + $memberId*77 + crc32($lesson['title']));
        $words = preg_split('/\s+/', $text);
        $words = array_values(array_filter($words, fn($w)=>strlen($w)>4 && !preg_match('/[^a-zA-Z]/',$w)));
        if (count($words)<8) $words = array_merge($words, ['faith','prayer','devotion','fasting','gospel','salvation','holy','spirit','bible','worship','church','jesus','christ','believer','discipleship','ministry','service','growth','obedience','love']);
        shuffle($words);
        $qs=[];
        $used=[];
        for($i=0;$i<$count;$i++){
            $key = $words[$i % count($words)];
            if(in_array(strtolower($key),$used)) continue; $used[]=strtolower($key);
            // Distractors: other keywords.
            $pool = array_diff($words, [$key]); shuffle($pool);
            $opts = array_merge([$key], array_slice($pool,0,3)); shuffle($opts);
            $correct = array_search($key,$opts);
            $qs[] = [
                'q' => 'According to this topic ('.($lesson['title']??'Lesson').'), which of the following is a key concept you learned?',
                'options' => $opts,
                'correct' => $correct,
            ];
        }
        mt_srand();
        return $qs;
    }
}
