<?php

namespace Tests\Feature;

use App\Models\ClassModel;
use App\Models\Exercise;
use App\Models\ExerciseSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\AIService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Chạy trên SQLite in-memory, chỉ với các migration cần thiết
 * (migration đổi kiểu cột role dùng ->change() không chạy được trên SQLite).
 */
class OnlineExerciseTest extends TestCase
{
    private const MIGRATIONS = [
        '2014_10_12_000000_create_users_table.php',
        '2024_01_01_000001_add_role_to_users_table.php',
        '2024_01_01_000002_create_classes_table.php',
        '2024_01_01_000003_create_subjects_table.php',
        '2024_01_01_000004_create_timetables_table.php',
        '2024_01_01_000005_create_homework_table.php',
        '2024_01_01_000006_create_homework_items_table.php',
        '2024_01_01_000008_create_user_classes_table.php',
        '2025_12_14_150023_create_permission_tables.php',
        '2025_12_18_000001_add_public_share_token_to_classes_table.php',
        '2025_12_18_000002_add_public_share_slug_to_classes_table.php',
        '2026_04_14_104638_create_activity_logs_table.php',
        '2026_12_23_000001_create_students_table.php',
        '2026_12_23_000002_create_exercises_tables.php',
        '2026_12_23_000003_add_student_pin_and_devices.php',
        '2026_12_23_000004_add_image_to_exercise_questions.php',
    ];

    private ClassModel $class;
    private User $teacher;
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
        ]);
        DB::purge('sqlite');
        // Không phụ thuộc APP_URL của máy dev
        URL::forceRootUrl('http://localhost');

        $this->artisan('migrate', [
            '--path' => array_map(fn ($file) => 'database/migrations/' . $file, self::MIGRATIONS),
            '--force' => true,
        ]);

        $this->class = ClassModel::create(['name' => '7C', 'school_year' => '2026-2027']);
        $this->class->ensurePublicShareSlug();
        $this->subject = Subject::create(['name' => 'Toán', 'code' => 'MATH']);
        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->teacher->classes()->attach($this->class);
    }

    private function questionsPayload(): array
    {
        return [
            ['type' => 'multiple_choice', 'content' => '$1+1$ bằng?', 'options' => ['1', '2', '3', '4'], 'answer' => 'B', 'points' => 1],
            ['type' => 'true_false', 'content' => '7 là số nguyên tố', 'answer' => 'true', 'points' => 1],
            ['type' => 'short_answer', 'content' => '$\\frac{1}{2}$ viết dạng thập phân', 'answer' => '0,5', 'points' => 2],
            ['type' => 'essay', 'content' => 'Trình bày lời giải bài 3', 'answer' => 'Gợi ý', 'points' => 0],
        ];
    }

    private function createExercise(string $status = 'published', ?ClassModel $class = null): Exercise
    {
        $class ??= $this->class;

        $this->actingAs($this->teacher)->post(route('teacher.exercises.store'), [
            'class_id' => $class->id,
            'title' => 'Phiếu tuần 15',
            'subject_id' => $this->subject->id,
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => $status,
            'questions_json' => json_encode($this->questionsPayload()),
        ])->assertRedirect();

        return Exercise::latest('id')->firstOrFail();
    }

    private function student(string $code = '123456'): Student
    {
        return Student::create(['class_id' => $this->class->id, 'name' => 'Nguyễn Văn An', 'access_code' => $code]);
    }

    /**
     * Học sinh đăng nhập trên một máy (cookie thiết bị) bằng mã + PIN; lần đầu tự đặt PIN.
     */
    private function loginStudent(Exercise $exercise, string $code = '123456', string $pin = '2580', string $device = 'deviceAAAAAAAAAAAAAAAAAAAA'): void
    {
        $this->flushSession();
        $this->withCookie('hr_device', $device);

        $this->post($this->exerciseUrl($exercise, 'identify'), ['access_code' => $code]);
        $student = Student::where('access_code', $code)->firstOrFail();
        $payload = $student->hasPin() ? ['pin' => $pin] : ['pin' => $pin, 'pin_confirmation' => $pin];
        $this->post($this->exerciseUrl($exercise, 'pin'), $payload)->assertSessionHasNoErrors();
    }

    private function exerciseUrl(Exercise $exercise, string $action = 'show'): string
    {
        return route('public.exercise.' . $action, [$this->class->public_share_slug, $exercise]);
    }

    public function test_teacher_creates_exercise_with_questions(): void
    {
        $exercise = $this->createExercise();

        $this->assertSame('published', $exercise->status);
        $this->assertSame(4, $exercise->questions()->count());
        $this->assertSame(['1', '2', '3', '4'], $exercise->questions()->first()->options);
        $this->assertDatabaseHas('activity_logs', ['action' => 'create_exercise', 'class_id' => $this->class->id]);
    }

    public function test_invalid_questions_are_rejected(): void
    {
        $payload = $this->questionsPayload();
        $payload[0]['answer'] = 'E'; // ngoài 4 phương án

        $this->actingAs($this->teacher)->post(route('teacher.exercises.store'), [
            'class_id' => $this->class->id,
            'title' => 'Sai đáp án',
            'status' => 'published',
            'questions_json' => json_encode($payload),
        ])->assertSessionHasErrors('questions_json');

        $this->assertSame(0, Exercise::count());
    }

    public function test_class_monitor_and_other_teachers_cannot_manage_exercises(): void
    {
        $monitor = User::factory()->create(['role' => 'class_monitor']);
        $monitor->classes()->attach($this->class);
        $this->actingAs($monitor)->get(route('teacher.exercises.index', ['class_id' => $this->class->id]))->assertForbidden();

        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher->classes()->attach(ClassModel::create(['name' => '8A', 'school_year' => '2026-2027']));
        $exercise = $this->createExercise();
        $this->actingAs($otherTeacher)->get(route('teacher.exercises.results', $exercise))->assertForbidden();
    }

    public function test_scan_returns_ai_questions_for_review(): void
    {
        $this->mock(AIService::class, function ($mock) {
            $mock->shouldReceive('generateExerciseFromImages')
                ->once()
                ->withArgs(fn ($images, $mode, $subject) => count($images) === 1 && $mode === 'extract' && $subject === 'Toán')
                ->andReturn(['title' => 'Đề quét', 'questions' => [['type' => 'true_false', 'content' => 'x', 'answer' => 'true']]]);
        });

        $this->actingAs($this->teacher)->postJson(route('teacher.exercises.scan'), [
            'class_id' => $this->class->id,
            'images' => ['data:image/jpeg;base64,' . base64_encode('fake')],
            'mode' => 'extract',
            'subject_id' => $this->subject->id,
        ])->assertOk()->assertJsonPath('data.title', 'Đề quét');

        $this->assertSame(0, Exercise::count(), 'Quét đề chỉ trả về bản xem trước, không tự lưu');
    }

    public function test_scan_reports_ai_provider_errors_instead_of_blaming_the_photo(): void
    {
        $this->mock(AIService::class, function ($mock) {
            $mock->lastErrorMessage = 'API key AI không hợp lệ hoặc đã bị thu hồi.';
            $mock->shouldReceive('generateExerciseFromImages')->once()->andReturn(null);
        });

        $this->actingAs($this->teacher)->postJson(route('teacher.exercises.scan'), [
            'class_id' => $this->class->id,
            'images' => ['data:image/jpeg;base64,' . base64_encode('fake')],
            'mode' => 'extract',
        ])->assertStatus(503)->assertJsonPath('message', 'API key AI không hợp lệ hoặc đã bị thu hồi.');
    }

    public function test_scan_rejects_non_image_payload(): void
    {
        $this->actingAs($this->teacher)->postJson(route('teacher.exercises.scan'), [
            'class_id' => $this->class->id,
            'images' => ['data:text/html;base64,PHNjcmlwdD4='],
            'mode' => 'extract',
        ])->assertStatus(422)->assertJsonValidationErrors('images.0');
    }

    public function test_student_identifies_with_code_takes_and_submits_exercise(): void
    {
        $exercise = $this->createExercise();
        $student = $this->student();
        $questions = $exercise->questions;

        $this->get($this->exerciseUrl($exercise))->assertOk()->assertSee('Nhập mã học sinh');

        $this->post($this->exerciseUrl($exercise, 'identify'), ['access_code' => '000000'])
            ->assertSessionHasErrors('access_code');

        $this->post($this->exerciseUrl($exercise, 'identify'), ['access_code' => '123 456'])
            ->assertRedirect($this->exerciseUrl($exercise));

        // Lần đầu: tự đặt PIN
        $this->get($this->exerciseUrl($exercise))->assertOk()->assertSee('tự đặt mã PIN 4 số', false);
        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '2580', 'pin_confirmation' => '2580'])
            ->assertRedirect($this->exerciseUrl($exercise));
        $this->assertTrue($student->fresh()->hasPin());

        // Trang làm bài không lộ đáp án
        $this->get($this->exerciseUrl($exercise))->assertOk()->assertSee('Nộp bài')->assertDontSee('Gợi ý');

        $answers = [
            $questions[0]->id => 'B',     // đúng, 1 điểm
            $questions[1]->id => 'false', // sai
            $questions[2]->id => '0.5',   // đúng, 2 điểm
        ];
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => $answers])
            ->assertRedirect($this->exerciseUrl($exercise));

        $submission = ExerciseSubmission::where('student_id', $student->id)->firstOrFail();
        $this->assertSame(3.0, $submission->score);
        $this->assertSame(4.0, $submission->max_score);
        $this->assertSame(7.5, $submission->scoreOutOfTen());

        // Nộp lại lần nữa không tạo bài mới, không đổi điểm
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => [$questions[1]->id => 'true']]);
        $this->assertSame(1, ExerciseSubmission::count());
        $this->assertSame(3.0, $submission->fresh()->score);

        $this->get($this->exerciseUrl($exercise))->assertOk()->assertSee('7.5')->assertSee('Gợi ý');
    }

    public function test_pin_rules_on_first_login(): void
    {
        $exercise = $this->createExercise();
        $this->student();
        $this->post($this->exerciseUrl($exercise, 'identify'), ['access_code' => '123456']);

        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '1234', 'pin_confirmation' => '1234'])
            ->assertSessionHasErrors('pin');
        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '2580', 'pin_confirmation' => '2581'])
            ->assertSessionHasErrors('pin');
        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '25a0', 'pin_confirmation' => '25a0'])
            ->assertSessionHasErrors('pin');

        $this->assertFalse(Student::firstOrFail()->hasPin());
        $this->get($this->exerciseUrl($exercise))->assertSee('tự đặt mã PIN 4 số', false);
    }

    public function test_leaked_code_is_useless_without_pin(): void
    {
        $exercise = $this->createExercise();
        $student = $this->student();
        $this->loginStudent($exercise); // chủ mã đặt PIN 2580

        // Bạn khác biết mã nhưng không biết PIN
        $this->flushSession();
        $this->post($this->exerciseUrl($exercise, 'identify'), ['access_code' => '123456']);
        $this->get($this->exerciseUrl($exercise))->assertSee('Nhập mã PIN 4 số em đã tự đặt');

        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '1111'])->assertSessionHasErrors('pin');
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => []]);
        $this->assertSame(0, ExerciseSubmission::count(), 'Chưa qua bước PIN thì không nộp được');

        // Sai 5 lần thì khoá, kể cả nhập đúng PIN sau đó
        for ($i = 0; $i < 4; $i++) {
            $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '0000']);
        }
        $this->post($this->exerciseUrl($exercise, 'pin'), ['pin' => '2580'])->assertSessionHasErrors('pin');
        $this->get($this->exerciseUrl($exercise))->assertDontSee('Nộp bài');

        // Giáo viên đặt lại PIN: mở khoá, học sinh tự đặt PIN mới
        $this->actingAs($this->teacher)->post(route('teacher.students.reset-pin', $student))->assertRedirect();
        $this->assertFalse($student->fresh()->hasPin());
        $this->assertFalse(RateLimiter::tooManyAttempts('portal-pin:' . $student->id, 5));
    }

    public function test_correct_pin_logs_in_and_shows_previous_login(): void
    {
        $exercise = $this->createExercise();
        $this->student();
        $this->loginStudent($exercise);
        $this->get($this->exerciseUrl($exercise))->assertSee('Lần đầu em vào hệ thống');

        $this->travel(1)->hours();
        $this->loginStudent($exercise);
        $this->get($this->exerciseUrl($exercise))->assertSee('Lần trước vào')->assertSee('Nộp bài');
    }

    public function test_results_flag_shared_device_and_new_device(): void
    {
        $exercise = $this->createExercise();
        $an = $this->student('111111');
        $binh = Student::create(['class_id' => $this->class->id, 'name' => 'Trần Thị Bình', 'access_code' => '222222']);
        Student::create(['class_id' => $this->class->id, 'name' => 'Lê Văn Cường', 'access_code' => '333333']);

        // An và Bình nộp từ cùng một máy
        $this->loginStudent($exercise, '111111', '2580', 'sharedPhoneAAAAAAAAAAAAAA');
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => []]);
        $this->loginStudent($exercise, '222222', '3690', 'sharedPhoneAAAAAAAAAAAAAA');
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => []]);

        // Cường thường dùng máy riêng, hôm sau nộp từ một máy lạ
        $exercise2 = $this->createExercise();
        $this->loginStudent($exercise2, '333333', '1470', 'cuongPhoneAAAAAAAAAAAAAAA');
        $this->travel(1)->days(); // vẫn trong hạn nộp (2 ngày)
        $this->loginStudent($exercise2, '333333', '1470', 'strangerPhoneAAAAAAAAAAAA');
        $this->post($this->exerciseUrl($exercise2, 'submit'), ['answers' => []]);

        $this->assertSame($an->submissions()->first()->device_hash, $binh->submissions()->first()->device_hash);
        $this->assertNotNull($an->submissions()->first()->ip_address);

        $this->actingAs($this->teacher);
        $this->get(route('teacher.exercises.results', $exercise))
            ->assertSee('Cùng một máy đã nộp bài cho')
            ->assertSee('Nguyễn Văn An, Trần Thị Bình')
            ->assertSee('Chung máy');

        $this->get(route('teacher.exercises.results', $exercise2))
            ->assertSee('Nộp từ máy mới')
            ->assertSee('Máy mới');
    }

    public function test_first_device_is_not_flagged_as_new(): void
    {
        $exercise = $this->createExercise();
        $this->student();
        $this->loginStudent($exercise);
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => []]);

        $this->assertFalse(ExerciseSubmission::firstOrFail()->from_new_device);
        $this->actingAs($this->teacher)->get(route('teacher.exercises.results', $exercise))
            ->assertDontSee('Cần kiểm tra');
    }

    public function test_draft_and_other_class_exercises_are_hidden_from_portal(): void
    {
        $draft = $this->createExercise('draft');
        $this->get($this->exerciseUrl($draft))->assertNotFound();

        $otherClass = ClassModel::create(['name' => '8A', 'school_year' => '2026-2027']);
        $this->teacher->classes()->attach($otherClass);
        $other = $this->createExercise('published', $otherClass);
        $this->get($this->exerciseUrl($other))->assertNotFound();
    }

    public function test_closed_exercise_does_not_accept_submissions(): void
    {
        $exercise = $this->createExercise();
        $this->student();
        $exercise->update(['status' => Exercise::STATUS_CLOSED]);

        $this->loginStudent($exercise);
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => []]);

        $this->assertSame(0, ExerciseSubmission::count());
    }

    public function test_fixing_answer_key_regrades_existing_submissions(): void
    {
        $exercise = $this->createExercise();
        $student = $this->student();
        $questions = $exercise->questions;

        $this->loginStudent($exercise);
        $this->post($this->exerciseUrl($exercise, 'submit'), ['answers' => [
            $questions[0]->id => 'C',
            $questions[1]->id => 'true',
            $questions[2]->id => '0.5',
        ]]);
        $this->assertSame(3.0, ExerciseSubmission::firstOrFail()->score);

        // Giáo viên phát hiện AI giải sai câu 1: đáp án đúng là C
        $payload = $questions->map(fn ($q) => [
            'id' => $q->id,
            'type' => $q->type,
            'content' => $q->content,
            'options' => $q->options,
            'answer' => $q->correct_answer,
            'points' => $q->points,
        ])->all();
        $payload[0]['answer'] = 'C';

        $this->actingAs($this->teacher)->put(route('teacher.exercises.update', $exercise), [
            'class_id' => $this->class->id,
            'title' => $exercise->title,
            'status' => 'published',
            'questions_json' => json_encode($payload),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(4.0, ExerciseSubmission::where('student_id', $student->id)->firstOrFail()->score);
        $this->assertSame($questions->pluck('id')->all(), $exercise->questions()->pluck('id')->all(), 'Giữ nguyên id câu hỏi khi sửa');
    }

    public function test_results_page_and_portal_list_exercise(): void
    {
        $exercise = $this->createExercise();
        $this->student();

        $this->actingAs($this->teacher)->get(route('teacher.exercises.results', $exercise))
            ->assertOk()->assertSee('Nguyễn Văn An')->assertSee('Chưa nộp');

        $this->get(route('public.class.portal', $this->class->public_share_slug))
            ->assertOk()->assertSee('Phiếu tuần 15')->assertDontSee('Nguyễn Văn An');
    }

    public function test_teacher_pages_render(): void
    {
        $exercise = $this->createExercise();
        $this->student();

        $this->actingAs($this->teacher);
        $this->get(route('teacher.exercises.index'))->assertOk()->assertSee('Phiếu tuần 15')->assertSee('0/1', false);
        $this->get(route('teacher.exercises.create'))->assertOk()->assertSee('Quét bằng AI');
        $this->get(route('teacher.exercises.edit', $exercise))->assertOk()->assertSee('frac', false);
        $this->get(route('teacher.students.index'))->assertOk()->assertSee('123456');
    }

    private function pngDataUrl(): string
    {
        $img = imagecreatetruecolor(4, 4);
        ob_start();
        imagepng($img);
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    public function test_question_figure_is_saved_and_served_to_students(): void
    {
        $payload = $this->questionsPayload();
        $payload[0]['image'] = $this->pngDataUrl();

        $this->actingAs($this->teacher)->post(route('teacher.exercises.store'), [
            'class_id' => $this->class->id,
            'title' => 'Có hình',
            'status' => 'published',
            'questions_json' => json_encode($payload),
        ])->assertSessionHasNoErrors();

        $exercise = Exercise::latest('id')->firstOrFail();
        $question = $exercise->questions()->first();
        $this->assertTrue($question->hasImage());
        $this->assertFalse($exercise->questions()->skip(1)->first()->hasImage());

        $response = $this->get(route('public.exercise.question-image', [$this->class->public_share_slug, $exercise, $question]));
        $response->assertOk()->assertHeader('Content-Type', 'image/png');

        // Câu của bài khác không lấy được qua URL bài này
        $other = $this->createExercise();
        $this->get(route('public.exercise.question-image', [$this->class->public_share_slug, $other, $question]))->assertNotFound();

        // Học sinh thấy thẻ ảnh trong trang làm bài
        $this->student();
        $this->loginStudent($exercise);
        $this->get($this->exerciseUrl($exercise))->assertSee('Hình minh hoạ câu 1');
    }

    public function test_fake_or_non_image_figures_are_rejected(): void
    {
        foreach (['data:image/png;base64,' . base64_encode('<script>alert(1)</script>'), 'data:text/html;base64,PGI+'] as $bad) {
            $payload = $this->questionsPayload();
            $payload[0]['image'] = $bad;

            $this->actingAs($this->teacher)->post(route('teacher.exercises.store'), [
                'class_id' => $this->class->id,
                'title' => 'Ảnh giả',
                'status' => 'published',
                'questions_json' => json_encode($payload),
            ])->assertSessionHasErrors('questions_json');
        }
        $this->assertSame(0, Exercise::count());
    }

    public function test_teacher_adds_students_from_pasted_list(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.students.store'), [
            'class_id' => $this->class->id,
            'names' => "1. Nguyễn Văn An\n2. Trần Thị Bình",
        ])->assertRedirect();

        $students = Student::where('class_id', $this->class->id)->get();
        $this->assertCount(2, $students);
        $this->assertTrue($students->every(fn ($s) => preg_match('/^\d{6}$/', $s->access_code) === 1));
        $this->assertCount(2, $students->pluck('access_code')->unique());
    }
}
