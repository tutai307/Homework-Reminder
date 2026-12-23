<?php

namespace App\Services;

use App\Models\ExerciseQuestion;
use Illuminate\Support\Collection;

/**
 * Chấm tự động bài làm trực tuyến.
 *
 * Quy ước đáp án lưu trong exercise_questions.correct_answer:
 * - multiple_choice: chữ cái của phương án đúng ("A", "B", ...)
 * - true_false: "true" hoặc "false"
 * - short_answer: các đáp án chấp nhận, ngăn cách bằng "|" (vd: "0,5|1/2")
 * - essay: không chấm (đáp án mẫu chỉ để học sinh tham khảo)
 */
class ExerciseGrader
{
    /**
     * @param Collection<int, ExerciseQuestion> $questions
     * @param array<int|string, mixed> $answers question_id => câu trả lời của học sinh
     * @return array{results: array, score: float, max_score: float, correct_count: int}
     */
    public function grade(Collection $questions, array $answers): array
    {
        $results = [];
        $score = 0.0;
        $maxScore = 0.0;
        $correctCount = 0;

        foreach ($questions as $question) {
            $answer = $answers[$question->id] ?? null;
            $answer = is_string($answer) ? trim($answer) : null;
            $answer = ($answer === '') ? null : $answer;

            if (!$question->isGradable()) {
                $results[$question->id] = ['answer' => $answer, 'correct' => null, 'earned' => 0];
                continue;
            }

            $points = (float) $question->points;
            $isCorrect = $answer !== null && $this->isCorrect($question, $answer);
            $earned = $isCorrect ? $points : 0.0;

            $maxScore += $points;
            $score += $earned;
            $correctCount += $isCorrect ? 1 : 0;

            $results[$question->id] = ['answer' => $answer, 'correct' => $isCorrect, 'earned' => $earned];
        }

        return [
            'results' => $results,
            'score' => round($score, 2),
            'max_score' => round($maxScore, 2),
            'correct_count' => $correctCount,
        ];
    }

    public function isCorrect(ExerciseQuestion $question, string $answer): bool
    {
        $expected = (string) $question->correct_answer;

        return match ($question->type) {
            ExerciseQuestion::TYPE_MULTIPLE_CHOICE => strtoupper($answer) === strtoupper(trim($expected)),
            ExerciseQuestion::TYPE_TRUE_FALSE => strtolower($answer) === strtolower(trim($expected)),
            ExerciseQuestion::TYPE_SHORT_ANSWER => $this->matchesShortAnswer($answer, $expected),
            default => false,
        };
    }

    private function matchesShortAnswer(string $answer, string $expected): bool
    {
        $given = $this->normalize($answer);

        foreach (explode('|', $expected) as $accepted) {
            $accepted = $this->normalize($accepted);
            if ($accepted === '') {
                continue;
            }
            if ($given === $accepted) {
                return true;
            }
            // So sánh số: "0,5" = "0.5" = ".5"
            $givenNumber = $this->toNumber($given);
            $acceptedNumber = $this->toNumber($accepted);
            if ($givenNumber !== null && $acceptedNumber !== null && abs($givenNumber - $acceptedNumber) < 1e-9) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/u', ' ', $value);
        $value = preg_replace('/\s*([\/=+\-*:])\s*/u', '$1', $value);

        return rtrim($value, '.');
    }

    private function toNumber(string $value): ?float
    {
        $value = str_replace([' ', ','], ['', '.'], $value);

        if (preg_match('/^-?\d*\.?\d+$/', $value)) {
            return (float) $value;
        }
        // Phân số đơn giản: 1/2
        if (preg_match('/^(-?\d+)\/(\d+)$/', $value, $m) && (int) $m[2] !== 0) {
            return (int) $m[1] / (int) $m[2];
        }

        return null;
    }
}
