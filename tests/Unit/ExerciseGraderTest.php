<?php

namespace Tests\Unit;

use App\Http\Controllers\Teacher\StudentController;
use App\Models\ExerciseQuestion;
use App\Services\AIService;
use App\Services\ExerciseGrader;
use Tests\TestCase;

class ExerciseGraderTest extends TestCase
{
    private function question(int $id, string $type, ?string $answer, float $points = 1, array $options = []): ExerciseQuestion
    {
        $question = new ExerciseQuestion([
            'type' => $type,
            'content' => 'Câu ' . $id,
            'options' => $options,
            'correct_answer' => $answer,
            'points' => $points,
        ]);
        $question->id = $id;

        return $question;
    }

    public function test_grades_each_question_type_and_ignores_essays(): void
    {
        $questions = collect([
            $this->question(1, 'multiple_choice', 'B', 1, ['a', 'b', 'c', 'd']),
            $this->question(2, 'true_false', 'false'),
            $this->question(3, 'short_answer', '0,5|1/2', 2),
            $this->question(4, 'essay', 'Gợi ý', 0),
        ]);

        $result = (new ExerciseGrader())->grade($questions, [
            1 => 'b',
            2 => 'true',
            3 => '0.5',
            4 => 'bài làm',
        ]);

        $this->assertSame(3.0, $result['score']);
        $this->assertSame(4.0, $result['max_score']);
        $this->assertSame(2, $result['correct_count']);
        $this->assertTrue($result['results'][1]['correct']);
        $this->assertFalse($result['results'][2]['correct']);
        $this->assertTrue($result['results'][3]['correct']);
        $this->assertNull($result['results'][4]['correct']);
    }

    public function test_blank_answers_score_zero(): void
    {
        $questions = collect([$this->question(1, 'short_answer', '12')]);

        $result = (new ExerciseGrader())->grade($questions, [1 => '   ']);

        $this->assertSame(0.0, $result['score']);
        $this->assertNull($result['results'][1]['answer']);
        $this->assertFalse($result['results'][1]['correct']);
    }

    /**
     * @dataProvider shortAnswerProvider
     */
    public function test_short_answer_matching(string $expected, string $given, bool $correct): void
    {
        $question = $this->question(1, 'short_answer', $expected);

        $this->assertSame($correct, (new ExerciseGrader())->isCorrect($question, $given));
    }

    public static function shortAnswerProvider(): array
    {
        return [
            'case and spaces' => ['Hà Nội', '  hà   nội ', true],
            'trailing dot' => ['quang hợp', 'Quang hợp.', true],
            'decimal comma' => ['2,5', '2.5', true],
            'fraction equals decimal' => ['1/2', '0,5', true],
            'alternative answer' => ['12 cm|12', '12', true],
            'spaces around operator' => ['x=3', 'x = 3', true],
            'wrong number' => ['12', '13', false],
            'diacritics matter' => ['Hà Nội', 'ha noi', false],
        ];
    }

    public function test_normalizes_ai_questions(): void
    {
        $questions = (new AIService())->normalizeGeneratedQuestions([
            ['type' => 'multiple_choice', 'content' => '1 + 1 = ?', 'options' => ['A. 1', 'B. 2', 'C. 3'], 'answer' => 'b'],
            ['type' => 'multiple_choice', 'content' => 'Đáp án ngoài phạm vi', 'options' => ['x', 'y'], 'answer' => 'D'],
            ['type' => 'true_false', 'content' => 'Trái Đất quay', 'answer' => 'Đúng'],
            ['type' => 'unknown', 'content' => 'Trình bày...'],
            ['type' => 'short_answer', 'content' => '   '],
            ['type' => 'multiple_choice', 'content' => 'Thiếu phương án', 'options' => ['chỉ một']],
        ]);

        $this->assertCount(5, $questions);
        $this->assertSame(['1', '2', '3'], $questions[0]['options']);
        $this->assertSame('B', $questions[0]['answer']);
        $this->assertFalse($questions[0]['uncertain']);
        $this->assertSame('', $questions[1]['answer']);
        $this->assertTrue($questions[1]['uncertain']);
        $this->assertSame('true', $questions[2]['answer']);
        $this->assertSame('essay', $questions[3]['type']);
        $this->assertSame(0, $questions[3]['points']);
        $this->assertSame('essay', $questions[4]['type']);
    }

    public function test_normalizes_ai_figure_regions(): void
    {
        $questions = (new AIService())->normalizeGeneratedQuestions([
            ['type' => 'essay', 'content' => 'Có hình', 'figure' => ['image' => 2, 'box' => [800, 600, 100, 200]]],
            ['type' => 'essay', 'content' => 'Ảnh không tồn tại', 'figure' => ['image' => 9, 'box' => [-50, 0, 1200, 500]]],
            ['type' => 'essay', 'content' => 'Khung quá nhỏ', 'figure' => ['image' => 1, 'box' => [10, 10, 15, 15]]],
            ['type' => 'essay', 'content' => 'Không hình', 'figure' => null],
        ], 2);

        $this->assertSame(['image' => 1, 'box' => [100, 200, 800, 600]], $questions[0]['figure']);
        $this->assertSame(['image' => 0, 'box' => [0, 0, 1000, 500]], $questions[1]['figure']);
        $this->assertNull($questions[2]['figure']);
        $this->assertNull($questions[3]['figure']);
    }

    public function test_exercise_request_uses_configured_reasoning_model(): void
    {
        config(['openai.exercise_model' => 'anthropic/claude-opus-5.6', 'openai.exercise_reasoning' => 'high']);
        $body = (new AIService())->exerciseRequestBody([['type' => 'text', 'text' => 'x']], 'extract');

        $this->assertSame('anthropic/claude-opus-5.6', $body['model']);
        $this->assertSame('high', $body['reasoning']['effort']);
        $this->assertArrayNotHasKey('temperature', $body);

        config(['openai.exercise_model' => 'openai/gpt-4o', 'openai.exercise_reasoning' => 'none']);
        $body = (new AIService())->exerciseRequestBody([['type' => 'text', 'text' => 'x']], 'extract');

        $this->assertSame('openai/gpt-4o', $body['model']);
        $this->assertArrayNotHasKey('reasoning', $body);
        $this->assertSame(0, $body['temperature']);
    }

    public function test_parses_pasted_student_names(): void
    {
        $names = StudentController::parseNames("1. Nguyễn Văn An\r\n2) Trần Thị Bình\n\n3\tLê Hoàng Cường\tNam\nnguyễn văn an\n");

        $this->assertSame(['Nguyễn Văn An', 'Trần Thị Bình', 'Lê Hoàng Cường'], $names);
    }
}
