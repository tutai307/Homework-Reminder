<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Teacher\Concerns\ResolvesManagedClass;
use App\Models\ActivityLog;
use App\Models\Exercise;
use App\Models\ExerciseQuestion;
use App\Models\ExerciseSubmission;
use App\Models\Subject;
use App\Services\AIService;
use App\Services\ExerciseGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExerciseController extends Controller
{
    use ResolvesManagedClass;

    private const MAX_QUESTIONS = 60;
    private const MAX_IMAGES = 3;

    public function __construct(
        private AIService $aiService,
        private ExerciseGrader $grader,
    ) {
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $class = $this->resolveClass($request, $user);

        if (!$class) {
            return view('teacher.exercises.select-class', [
                'classes' => $this->managedClasses($user),
                'targetRoute' => 'teacher.exercises.index',
                'title' => 'Bài tập trực tuyến',
            ]);
        }

        $exercises = $class->exercises()
            ->with('subject')
            ->withCount(['questions', 'submissions'])
            ->withAvg('submissions', 'score')
            ->withAvg('submissions', 'max_score')
            ->orderByDesc('created_at')
            ->get();

        $studentCount = $class->students()->count();

        return view('teacher.exercises.index', compact('class', 'exercises', 'studentCount'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $class = $this->resolveClass($request, $user);

        if (!$class) {
            return view('teacher.exercises.select-class', [
                'classes' => $this->managedClasses($user),
                'targetRoute' => 'teacher.exercises.create',
                'title' => 'Tạo bài tập trực tuyến',
            ]);
        }

        return view('teacher.exercises.form', [
            'class' => $class,
            'exercise' => new Exercise(['subject_id' => $request->integer('subject_id') ?: null]),
            'questions' => [],
            'subjects' => Subject::orderBy('name')->get(),
            'hasSubmissions' => false,
        ]);
    }

    /**
     * AJAX: quét ảnh đề bằng AI, trả về câu hỏi để giáo viên duyệt (chưa lưu).
     */
    public function scan(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'images' => 'required|array|min:1|max:' . self::MAX_IMAGES,
            // Ảnh đã được nén phía trình duyệt; ~8MB base64 là giới hạn an toàn
            'images.*' => ['required', 'string', 'max:8000000', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,/'],
            'mode' => 'required|in:extract,generate',
            'subject_id' => 'nullable|exists:subjects,id',
            'question_count' => 'nullable|integer|min:3|max:30',
        ], [
            'images.required' => 'Vui lòng chọn ít nhất một ảnh.',
            'images.max' => 'Chỉ quét tối đa ' . self::MAX_IMAGES . ' ảnh mỗi lần.',
            'images.*.regex' => 'Ảnh không hợp lệ (chỉ hỗ trợ JPG, PNG, WEBP).',
        ]);

        $this->authorizeClass(Auth::user(), (int) $validated['class_id']);

        @set_time_limit(config('openai.exercise_timeout', 280) + 30);

        $subjectName = !empty($validated['subject_id'])
            ? Subject::find($validated['subject_id'])?->name
            : null;

        $result = $this->aiService->generateExerciseFromImages(
            $validated['images'],
            $validated['mode'],
            $subjectName,
            (int) ($validated['question_count'] ?? 10),
        );

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => $this->aiService->lastErrorMessage
                    ?? 'AI chưa đọc được đề từ ảnh. Hãy chụp lại rõ nét, đủ sáng, không bị nghiêng rồi thử lại.',
            ], $this->aiService->lastErrorMessage ? 503 : 422);
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function store(Request $request)
    {
        $classId = (int) $request->input('class_id');
        $this->authorizeClass(Auth::user(), $classId);

        [$attributes, $questions] = $this->validateExercise($request);

        $exercise = DB::transaction(function () use ($attributes, $questions, $classId) {
            $exercise = Exercise::create($attributes + [
                'class_id' => $classId,
                'created_by' => Auth::id(),
            ]);
            $this->syncQuestions($exercise, $questions);

            return $exercise;
        });

        ActivityLog::create([
            'user_id' => Auth::id(),
            'class_id' => $classId,
            'action' => 'create_exercise',
            'description' => 'đã tạo bài tập trực tuyến "' . $exercise->title . '"',
        ]);

        return redirect()->route('teacher.exercises.index', ['class_id' => $classId])
            ->with('success', $exercise->status === Exercise::STATUS_PUBLISHED
                ? 'Đã đăng bài tập. Học sinh có thể làm ngay trên trang lớp.'
                : 'Đã lưu bản nháp.');
    }

    public function edit(Exercise $exercise)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);

        return view('teacher.exercises.form', [
            'class' => $exercise->classModel,
            'exercise' => $exercise,
            'questions' => $exercise->questions->map(fn ($q) => $this->questionToArray($q))->values()->all(),
            'subjects' => Subject::orderBy('name')->get(),
            'hasSubmissions' => $exercise->submissions()->exists(),
        ]);
    }

    public function update(Request $request, Exercise $exercise)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);

        [$attributes, $questions] = $this->validateExercise($request);

        $regraded = DB::transaction(function () use ($exercise, $attributes, $questions) {
            $exercise->update($attributes);
            $this->syncQuestions($exercise, $questions);

            return $this->regradeSubmissions($exercise);
        });

        $message = 'Đã cập nhật bài tập.';
        if ($regraded > 0) {
            $message .= " Đã chấm lại {$regraded} bài nộp theo đáp án mới.";
        }

        return redirect()->route('teacher.exercises.index', ['class_id' => $exercise->class_id])
            ->with('success', $message);
    }

    public function updateStatus(Request $request, Exercise $exercise)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);

        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Exercise::STATUS_LABELS)),
        ]);

        if ($validated['status'] === Exercise::STATUS_PUBLISHED && !$exercise->questions()->exists()) {
            return back()->with('error', 'Bài tập chưa có câu hỏi nào.');
        }

        $exercise->update(['status' => $validated['status']]);

        return back()->with('success', 'Trạng thái: ' . Exercise::STATUS_LABELS[$validated['status']] . '.');
    }

    public function destroy(Exercise $exercise)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);

        $classId = $exercise->class_id;
        $exercise->delete();

        return redirect()->route('teacher.exercises.index', ['class_id' => $classId])
            ->with('success', 'Đã xoá bài tập.');
    }

    /**
     * Kết quả của cả lớp: ai đã nộp, điểm, câu nào sai nhiều nhất.
     */
    public function results(Exercise $exercise)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);

        $exercise->load(['questions', 'subject', 'classModel']);
        $students = $exercise->classModel->students()->get();
        $submissions = $exercise->submissions()->with('student')->get()->keyBy('student_id');

        $questionStats = $exercise->questions
            ->filter(fn ($q) => $q->isGradable())
            ->map(function ($question) use ($submissions) {
                $answered = 0;
                $correct = 0;
                $answerCounts = [];
                foreach ($submissions as $submission) {
                    $result = $submission->results[$question->id] ?? null;
                    if (!$result) {
                        continue;
                    }
                    $answered++;
                    $correct += !empty($result['correct']) ? 1 : 0;
                    if (!empty($result['answer']) && empty($result['correct'])) {
                        $key = (string) $result['answer'];
                        $answerCounts[$key] = ($answerCounts[$key] ?? 0) + 1;
                    }
                }
                arsort($answerCounts);

                return [
                    'question' => $question,
                    'answered' => $answered,
                    'correct' => $correct,
                    'rate' => $answered > 0 ? round($correct / $answered * 100) : null,
                    'common_wrong' => array_key_first($answerCounts),
                ];
            })
            ->values();

        $scores = $submissions->map(fn ($s) => $s->scoreOutOfTen());

        $summary = [
            'submitted' => $submissions->count(),
            'total' => $students->count(),
            'average' => $scores->count() ? round($scores->avg(), 1) : null,
            'highest' => $scores->max(),
            'lowest' => $scores->min(),
        ];

        $hardest = $questionStats->filter(fn ($s) => $s['rate'] !== null && $s['rate'] < 50)
            ->sortBy('rate')->take(3)->values();

        // Dấu hiệu làm hộ: một máy nộp cho nhiều học sinh, hoặc nộp từ máy mới xuất hiện của học sinh đó
        $sharedGroups = $submissions->filter(fn ($s) => $s->device_hash)
            ->groupBy('device_hash')
            ->filter(fn ($group) => $group->count() > 1);
        $sharedDevices = $sharedGroups
            ->map(fn ($group) => $group->map(fn ($s) => $s->student?->name)->filter()->values())
            ->values();
        $sharedStudentIds = $sharedGroups->flatten()->pluck('student_id')->all();
        $newDeviceSubmissions = $submissions->filter(fn ($s) => $s->from_new_device)->values();

        return view('teacher.exercises.results', compact(
            'exercise', 'students', 'submissions', 'questionStats', 'summary', 'hardest',
            'sharedDevices', 'sharedStudentIds', 'newDeviceSubmissions'
        ));
    }

    /**
     * Xoá bài nộp để học sinh làm lại.
     */
    public function resetSubmission(Exercise $exercise, ExerciseSubmission $submission)
    {
        $this->authorizeClass(Auth::user(), $exercise->class_id);
        abort_unless($submission->exercise_id === $exercise->id, 404);

        $name = $submission->student?->name;
        $submission->delete();

        return back()->with('success', "Đã cho {$name} làm lại bài.");
    }

    /**
     * @return array{0: array, 1: array}
     */
    private function validateExercise(Request $request): array
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'title' => 'required|string|max:255',
            'subject_id' => 'nullable|exists:subjects,id',
            'due_date' => 'nullable|date',
            'instructions' => 'nullable|string|max:2000',
            'status' => 'required|in:draft,published',
            'questions_json' => 'required|string',
        ], [
            'title.required' => 'Vui lòng nhập tên bài tập.',
        ]);

        $questions = $this->validateQuestions(json_decode($validated['questions_json'], true));

        return [[
            'title' => $validated['title'],
            'subject_id' => $validated['subject_id'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'status' => $validated['status'],
        ], $questions];
    }

    private function validateQuestions($raw): array
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['questions_json' => $message]);

        if (!is_array($raw) || count($raw) === 0) {
            $fail('Bài tập cần ít nhất một câu hỏi.');
        }
        if (count($raw) > self::MAX_QUESTIONS) {
            $fail('Mỗi bài tập tối đa ' . self::MAX_QUESTIONS . ' câu hỏi.');
        }

        $questions = [];
        foreach (array_values($raw) as $index => $q) {
            $label = 'Câu ' . ($index + 1);
            $type = $q['type'] ?? null;
            $content = trim((string) ($q['content'] ?? ''));
            $answer = trim((string) ($q['answer'] ?? ''));

            if (!array_key_exists($type, ExerciseQuestion::TYPES)) {
                $fail("{$label}: loại câu hỏi không hợp lệ.");
            }
            if ($content === '' || mb_strlen($content) > 5000) {
                $fail("{$label}: nội dung câu hỏi trống hoặc quá dài.");
            }

            $options = null;
            if ($type === ExerciseQuestion::TYPE_MULTIPLE_CHOICE) {
                $options = array_values(array_filter(
                    array_map(fn ($o) => trim((string) $o), is_array($q['options'] ?? null) ? $q['options'] : []),
                    fn ($o) => $o !== ''
                ));
                if (count($options) < 2 || count($options) > 6) {
                    $fail("{$label}: câu trắc nghiệm cần từ 2 đến 6 phương án.");
                }
                $answer = strtoupper($answer);
                $answerIndex = strlen($answer) === 1 ? ord($answer) - ord('A') : -1;
                if ($answerIndex < 0 || $answerIndex >= count($options)) {
                    $fail("{$label}: chưa chọn đáp án đúng.");
                }
            } elseif ($type === ExerciseQuestion::TYPE_TRUE_FALSE) {
                if (!in_array($answer, ['true', 'false'], true)) {
                    $fail("{$label}: chưa chọn Đúng hay Sai.");
                }
            } elseif ($type === ExerciseQuestion::TYPE_SHORT_ANSWER) {
                if ($answer === '') {
                    $fail("{$label}: chưa nhập đáp án.");
                }
            }

            $image = isset($q['image']) && $q['image'] !== '' ? (string) $q['image'] : null;
            if ($image !== null && !ExerciseQuestion::isValidImageDataUrl($image)) {
                $fail("{$label}: hình minh hoạ không hợp lệ hoặc quá lớn (tối đa khoảng 1MB).");
            }

            $points = $type === ExerciseQuestion::TYPE_ESSAY ? 0 : (float) ($q['points'] ?? 1);
            if ($type !== ExerciseQuestion::TYPE_ESSAY && ($points <= 0 || $points > 100)) {
                $fail("{$label}: điểm phải lớn hơn 0.");
            }

            $questions[] = [
                'id' => isset($q['id']) ? (int) $q['id'] : null,
                'type' => $type,
                'content' => $content,
                'image' => $image,
                'options' => $options,
                'correct_answer' => $answer === '' ? null : mb_substr($answer, 0, 2000),
                'explanation' => mb_substr(trim((string) ($q['explanation'] ?? '')), 0, 3000) ?: null,
                'points' => $points,
            ];
        }

        return $questions;
    }

    /**
     * Cập nhật câu có sẵn theo id (giữ nguyên id để bài nộp cũ chấm lại được), thêm câu mới, xoá câu bị bỏ.
     */
    private function syncQuestions(Exercise $exercise, array $questions): void
    {
        $existing = $exercise->questions()->get()->keyBy('id');
        $keptIds = [];

        foreach ($questions as $position => $data) {
            $id = $data['id'];
            unset($data['id']);
            $data['position'] = $position;

            if ($id && $existing->has($id)) {
                $existing->get($id)->update($data);
                $keptIds[] = $id;
            } else {
                $exercise->questions()->create($data);
            }
        }

        $removedIds = $existing->keys()->diff($keptIds)->all();
        if ($removedIds) {
            ExerciseQuestion::whereIn('id', $removedIds)->delete();
        }
    }

    private function regradeSubmissions(Exercise $exercise): int
    {
        $questions = $exercise->questions()->get();
        $count = 0;

        foreach ($exercise->submissions()->get() as $submission) {
            $graded = $this->grader->grade($questions, $submission->answers ?? []);
            $submission->update([
                'results' => $graded['results'],
                'score' => $graded['score'],
                'max_score' => $graded['max_score'],
                'correct_count' => $graded['correct_count'],
            ]);
            $count++;
        }

        return $count;
    }

    private function questionToArray(ExerciseQuestion $question): array
    {
        return [
            'id' => $question->id,
            'type' => $question->type,
            'content' => $question->content,
            'image' => $question->image,
            'options' => $question->options ?? [],
            'answer' => (string) $question->correct_answer,
            'explanation' => (string) $question->explanation,
            'points' => $question->points,
            'uncertain' => false,
        ];
    }
}
