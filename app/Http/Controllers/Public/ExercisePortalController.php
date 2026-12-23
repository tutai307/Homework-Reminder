<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Exercise;
use App\Models\ExerciseQuestion;
use App\Models\ExerciseSubmission;
use App\Models\Student;
use App\Services\DeviceIdentifier;
use App\Services\ExerciseGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Học sinh làm bài tập trực tuyến qua link lớp.
 *
 * Đăng nhập 2 bước: mã 6 số do giáo viên phát, rồi PIN 4 số do học sinh tự đặt ở lần đầu.
 * Nhờ vậy, lộ phiếu mã sau khi học sinh đã đặt PIN không còn dùng được.
 */
class ExercisePortalController extends Controller
{
    private const MAX_PIN_ATTEMPTS = 5;
    private const PIN_LOCK_SECONDS = 15 * 60;

    public function __construct(
        private ExerciseGrader $grader,
        private DeviceIdentifier $devices,
    ) {
    }

    public function show(Request $request, string $code, Exercise $exercise)
    {
        $class = $this->findClass($code, $exercise);
        $student = $this->currentStudent($request, $class);
        $this->devices->hash($request); // cấp cookie thiết bị ngay từ lần đầu mở trang

        $view = [
            'class' => $class,
            'code' => $code,
            'exercise' => $exercise->load(['questions', 'subject']),
            'student' => $student,
            'submission' => null,
        ];

        if (!$student) {
            $pending = $this->pendingStudent($request, $class);

            return view('public.exercise.identify', $view + [
                'step' => $pending ? ($pending->hasPin() ? 'enter_pin' : 'set_pin') : 'code',
                'pendingStudent' => $pending,
            ]);
        }

        $view['submission'] = ExerciseSubmission::where('exercise_id', $exercise->id)
            ->where('student_id', $student->id)
            ->first();

        if ($view['submission']) {
            return view('public.exercise.result', $view);
        }

        return view('public.exercise.take', $view);
    }

    /**
     * Hình minh hoạ của câu hỏi (lưu dạng data URL trong DB). URL kèm ?v= thời điểm sửa nên cache lâu được.
     */
    public function questionImage(string $code, Exercise $exercise, ExerciseQuestion $question)
    {
        $this->findClass($code, $exercise);
        abort_unless($question->exercise_id === $exercise->id, 404);

        $image = $question->imageBinary();
        abort_if($image === null, 404);

        return response($image[1], 200, [
            'Content-Type' => $image[0],
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Bước 1: nhập mã học sinh. Route được giới hạn số lần thử để chống dò mã.
     */
    public function identify(Request $request, string $code, Exercise $exercise)
    {
        $class = $this->findClass($code, $exercise);

        $validated = $request->validate([
            'access_code' => 'required|string|max:10',
        ], [
            'access_code.required' => 'Vui lòng nhập mã học sinh.',
        ]);

        $student = Student::where('class_id', $class->id)
            ->where('access_code', preg_replace('/\D/', '', $validated['access_code']))
            ->first();

        if (!$student) {
            return back()->withErrors(['access_code' => 'Mã không đúng. Hãy kiểm tra lại hoặc hỏi thầy cô.'])->withInput();
        }

        $request->session()->put($this->pendingKey($class), $student->id);

        return redirect()->route('public.exercise.show', [$code, $exercise]);
    }

    /**
     * Bước 2: đặt PIN (lần đầu) hoặc nhập PIN.
     */
    public function pin(Request $request, string $code, Exercise $exercise)
    {
        $class = $this->findClass($code, $exercise);
        $student = $this->pendingStudent($request, $class);

        if (!$student) {
            return redirect()->route('public.exercise.show', [$code, $exercise]);
        }

        if (!$student->hasPin()) {
            $validated = $request->validate([
                'pin' => ['required', 'digits:4', 'not_in:0000,1111,2222,3333,4444,5555,6666,7777,8888,9999,1234,4321', 'confirmed'],
            ], [
                'pin.required' => 'Vui lòng nhập mã PIN.',
                'pin.digits' => 'Mã PIN gồm đúng 4 chữ số.',
                'pin.not_in' => 'Mã PIN quá dễ đoán, em chọn 4 số khác nhé.',
                'pin.confirmed' => 'Hai lần nhập PIN không giống nhau.',
            ]);

            $student->setPin($validated['pin']);

            return $this->login($request, $class, $student, $code, $exercise);
        }

        $request->validate(['pin' => 'required|string|max:10'], ['pin.required' => 'Vui lòng nhập mã PIN.']);

        // Giới hạn theo từng học sinh (không theo IP) để không dò được PIN bằng nhiều máy
        $limiterKey = 'portal-pin:' . $student->id;
        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PIN_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);
            return back()->withErrors(['pin' => "Nhập sai quá nhiều lần. Em thử lại sau {$minutes} phút hoặc nhờ thầy cô đặt lại PIN."]);
        }

        if (!$student->checkPin((string) $request->input('pin'))) {
            RateLimiter::hit($limiterKey, self::PIN_LOCK_SECONDS);
            $left = max(0, self::MAX_PIN_ATTEMPTS - RateLimiter::attempts($limiterKey));

            return back()->withErrors(['pin' => $left > 0
                ? "Mã PIN không đúng. Em còn {$left} lần thử."
                : 'Nhập sai quá nhiều lần. Em thử lại sau 15 phút hoặc nhờ thầy cô đặt lại PIN.']);
        }

        RateLimiter::clear($limiterKey);

        return $this->login($request, $class, $student, $code, $exercise);
    }

    public function forget(Request $request, string $code, Exercise $exercise)
    {
        $class = $this->findClass($code, $exercise);
        $request->session()->forget([$this->sessionKey($class), $this->pendingKey($class)]);

        return redirect()->route('public.exercise.show', [$code, $exercise]);
    }

    public function submit(Request $request, string $code, Exercise $exercise)
    {
        $class = $this->findClass($code, $exercise);
        $student = $this->currentStudent($request, $class);

        if (!$student) {
            return redirect()->route('public.exercise.show', [$code, $exercise]);
        }

        if (!$exercise->isOpenForSubmission()) {
            return redirect()->route('public.exercise.show', [$code, $exercise])
                ->with('error', 'Bài tập đã hết hạn nộp.');
        }

        $request->validate([
            'answers' => 'nullable|array',
            'answers.*' => 'nullable|string|max:500',
        ]);

        $questions = $exercise->questions()->get();
        $answers = collect($request->input('answers', []))
            ->only($questions->pluck('id')->map(fn ($id) => (string) $id)->all())
            ->all();

        $graded = $this->grader->grade($questions, $answers);

        $deviceHash = $this->devices->hash($request);
        $userAgent = $request->userAgent() ? mb_substr($request->userAgent(), 0, 255) : null;
        $fromNewDevice = $student->touchDevice($deviceHash, $userAgent);

        // firstOrCreate + unique(exercise_id, student_id): bấm nộp hai lần không tạo hai bài
        ExerciseSubmission::firstOrCreate(
            ['exercise_id' => $exercise->id, 'student_id' => $student->id],
            [
                'answers' => $answers,
                'results' => $graded['results'],
                'score' => $graded['score'],
                'max_score' => $graded['max_score'],
                'correct_count' => $graded['correct_count'],
                'submitted_at' => now(),
                'device_hash' => $deviceHash,
                'ip_address' => $request->ip(),
                'user_agent' => $userAgent,
                'from_new_device' => $fromNewDevice,
            ]
        );

        return redirect()->route('public.exercise.show', [$code, $exercise]);
    }

    private function login(Request $request, ClassModel $class, Student $student, string $code, Exercise $exercise)
    {
        $request->session()->forget($this->pendingKey($class));
        $request->session()->regenerate();
        $request->session()->put($this->sessionKey($class), $student->id);

        $student->recordLogin();
        $student->touchDevice($this->devices->hash($request), $request->userAgent());

        return redirect()->route('public.exercise.show', [$code, $exercise]);
    }

    private function findClass(string $code, Exercise $exercise): ClassModel
    {
        $class = ClassModel::where('public_share_slug', $code)
            ->orWhere('public_share_token', $code)
            ->firstOrFail();

        // Bài nháp và bài của lớp khác coi như không tồn tại
        abort_if($exercise->class_id !== $class->id || $exercise->status === Exercise::STATUS_DRAFT, 404);

        return $class;
    }

    private function currentStudent(Request $request, ClassModel $class): ?Student
    {
        $studentId = $request->session()->get($this->sessionKey($class));

        return $studentId ? Student::where('class_id', $class->id)->find($studentId) : null;
    }

    private function pendingStudent(Request $request, ClassModel $class): ?Student
    {
        $studentId = $request->session()->get($this->pendingKey($class));

        return $studentId ? Student::where('class_id', $class->id)->find($studentId) : null;
    }

    private function sessionKey(ClassModel $class): string
    {
        return 'portal_student_' . $class->id;
    }

    private function pendingKey(ClassModel $class): string
    {
        return 'portal_pending_student_' . $class->id;
    }
}
