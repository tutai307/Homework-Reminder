<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Teacher\Concerns\ResolvesManagedClass;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class StudentController extends Controller
{
    use ResolvesManagedClass;

    public function index(Request $request)
    {
        $user = Auth::user();
        $class = $this->resolveClass($request, $user);

        if (!$class) {
            return view('teacher.exercises.select-class', [
                'classes' => $this->managedClasses($user),
                'targetRoute' => 'teacher.students.index',
                'title' => 'Danh sách học sinh',
            ]);
        }

        $students = $class->students()->get();
        $portalUrl = url('/p/' . $class->ensurePublicShareSlug());

        return view('teacher.students.index', compact('class', 'students', 'portalUrl'));
    }

    /**
     * Thêm nhiều học sinh một lúc: mỗi dòng một tên (dán từ Excel được).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|exists:classes,id',
            'names' => 'required|string|max:10000',
        ], [
            'names.required' => 'Vui lòng nhập ít nhất một tên học sinh.',
        ]);

        $classId = (int) $validated['class_id'];
        $this->authorizeClass(Auth::user(), $classId);

        $names = self::parseNames($validated['names']);
        $existing = Student::where('class_id', $classId)->pluck('name')
            ->map(fn ($n) => mb_strtolower($n))->all();

        $created = 0;
        foreach ($names as $name) {
            if (in_array(mb_strtolower($name), $existing, true)) {
                continue;
            }
            Student::create([
                'class_id' => $classId,
                'name' => $name,
                'access_code' => Student::generateUniqueCode($classId),
            ]);
            $existing[] = mb_strtolower($name);
            $created++;
        }

        $skipped = count($names) - $created;
        $message = "Đã thêm {$created} học sinh.";
        if ($skipped > 0) {
            $message .= " Bỏ qua {$skipped} tên đã có trong lớp.";
        }

        return redirect()->route('teacher.students.index', ['class_id' => $classId])
            ->with('success', $message);
    }

    public function update(Request $request, Student $student)
    {
        $this->authorizeClass(Auth::user(), $student->class_id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $student->update(['name' => trim($validated['name'])]);

        return redirect()->route('teacher.students.index', ['class_id' => $student->class_id])
            ->with('success', 'Đã cập nhật tên học sinh.');
    }

    /**
     * Cấp mã mới khi học sinh làm lộ mã.
     */
    public function resetCode(Student $student)
    {
        $this->authorizeClass(Auth::user(), $student->class_id);

        $student->update(['access_code' => Student::generateUniqueCode($student->class_id)]);

        return redirect()->route('teacher.students.index', ['class_id' => $student->class_id])
            ->with('success', "Đã cấp mã mới cho {$student->name}: {$student->access_code}");
    }

    /**
     * Xoá PIN khi học sinh quên PIN (hoặc bị người khác đặt PIN trước).
     * Lần vào sau, học sinh dùng mã 6 số và tự đặt PIN mới.
     */
    public function resetPin(Student $student)
    {
        $this->authorizeClass(Auth::user(), $student->class_id);

        $student->update(['pin_hash' => null]);
        RateLimiter::clear('portal-pin:' . $student->id);

        return redirect()->route('teacher.students.index', ['class_id' => $student->class_id])
            ->with('success', "Đã đặt lại PIN cho {$student->name}. Lần vào sau em sẽ tự đặt PIN mới.");
    }

    public function destroy(Student $student)
    {
        $this->authorizeClass(Auth::user(), $student->class_id);

        $classId = $student->class_id;
        $student->delete();

        return redirect()->route('teacher.students.index', ['class_id' => $classId])
            ->with('success', 'Đã xoá học sinh và các bài nộp của học sinh đó.');
    }

    /**
     * Tách danh sách tên, bỏ số thứ tự đầu dòng ("1.", "2)", "3<tab>").
     *
     * @return array<int, string>
     */
    public static function parseNames(string $raw): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $raw))
            ->map(function ($line) {
                $line = trim($line);
                $line = preg_replace('/^\d+\s*[\.\)\-:]?\s*/u', '', $line);
                // Dán từ Excel: lấy cột đầu tiên có chữ
                $line = trim(explode("\t", $line)[0]);
                return mb_substr(preg_replace('/\s+/u', ' ', $line), 0, 100);
            })
            ->filter(fn ($line) => $line !== '')
            ->unique(fn ($line) => mb_strtolower($line))
            ->values()
            ->all();
    }
}
