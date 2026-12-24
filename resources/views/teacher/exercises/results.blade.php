@extends('layouts.app')

@section('title', 'Kết quả - ' . $exercise->title)

@include('partials.katex')

@php
    $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
    $displayAnswer = function ($question, $answer) use ($letters) {
        if ($answer === null || $answer === '') return '—';
        if ($question->type === 'true_false') return $answer === 'true' ? 'Đúng' : 'Sai';
        return $answer;
    };
    $link = route('public.exercise.show', [$exercise->classModel->ensurePublicShareSlug(), $exercise]);
@endphp

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="page-title mb-0"><i class="bi bi-bar-chart me-2 text-primary"></i>{{ $exercise->title }}</h1>
            <p class="text-muted mb-0 mt-2">
                {{ $exercise->classModel->name }} · {{ $exercise->subject?->name ?? 'Không rõ môn' }}
                · Hạn: {{ $exercise->due_date?->format('d/m/Y') ?? 'không giới hạn' }}
                · <span class="badge bg-secondary">{{ \App\Models\Exercise::STATUS_LABELS[$exercise->status] }}</span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('teacher.exercises.index', ['class_id' => $exercise->class_id]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Danh sách
            </a>
            @if($exercise->status !== 'draft')
                <button type="button" class="btn btn-outline-success" id="copy-link" data-link="{{ $link }}">
                    <i class="bi bi-link-45deg me-1"></i>Link cho học sinh
                </button>
            @endif
            <a href="{{ route('teacher.exercises.edit', $exercise) }}" class="btn btn-outline-primary">
                <i class="bi bi-pencil me-1"></i>Sửa đề / đáp án
            </a>
        </div>
    </div>
</div>

{{-- Tổng quan --}}
<div class="row g-3 mb-4">
    @foreach([
        ['Đã nộp', $summary['submitted'] . '/' . $summary['total'], 'bi-people', 'primary'],
        ['Điểm trung bình', $summary['average'] ?? '—', 'bi-graph-up', 'success'],
        ['Cao nhất', $summary['highest'] ?? '—', 'bi-trophy', 'warning'],
        ['Thấp nhất', $summary['lowest'] ?? '—', 'bi-arrow-down-circle', 'danger'],
    ] as [$label, $value, $icon, $color])
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="icon-circle bg-{{ $color }} bg-opacity-10 text-{{ $color }} me-3"><i class="bi {{ $icon }} fs-4"></i></div>
                    <div>
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fs-4 fw-bold">{{ $value }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

@if($hardest->isNotEmpty())
    <div class="alert alert-warning">
        <div class="fw-semibold mb-1"><i class="bi bi-lightning-charge me-1"></i>Nên chữa lại trên lớp</div>
        @foreach($hardest as $stat)
            @php $pos = $exercise->questions->search(fn ($q) => $q->id === $stat['question']->id) + 1; @endphp
            <div>
                Câu {{ $pos }}: chỉ <strong>{{ $stat['rate'] }}%</strong> làm đúng
                @if($stat['common_wrong'])
                    · nhiều em chọn sai <strong>{{ $displayAnswer($stat['question'], $stat['common_wrong']) }}</strong>
                @endif
            </div>
        @endforeach
    </div>
@endif

@if($sharedDevices->isNotEmpty() || $newDeviceSubmissions->isNotEmpty())
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-shield-exclamation me-1"></i>Cần kiểm tra: có thể làm hộ hoặc dùng mã của bạn khác</div>
        @foreach($sharedDevices as $names)
            <div><i class="bi bi-phone me-1"></i>Cùng một máy đã nộp bài cho: <strong>{{ $names->join(', ') }}</strong></div>
        @endforeach
        @if($newDeviceSubmissions->isNotEmpty())
            <div><i class="bi bi-phone-vibrate me-1"></i>Nộp từ máy mới (khác máy thường dùng):
                <strong>{{ $newDeviceSubmissions->map(fn ($s) => $s->student?->name)->filter()->join(', ') }}</strong>
            </div>
        @endif
        <div class="small mt-1 text-body-secondary">
            Có thể là trường hợp bình thường (anh chị em dùng chung điện thoại, máy phòng tin, đổi máy).
            Nên hỏi lại học sinh trước khi kết luận; dùng nút <i class="bi bi-arrow-counterclockwise"></i> để cho làm lại.
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-person-lines-fill me-2"></i>Kết quả từng học sinh</div>
            <div class="card-body p-0">
                @if($students->isEmpty())
                    <div class="p-4 text-muted text-center">
                        Lớp chưa có danh sách học sinh.
                        <a href="{{ route('teacher.students.index', ['class_id' => $exercise->class_id]) }}">Thêm học sinh</a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Học sinh</th>
                                    <th class="text-center">Điểm (/10)</th>
                                    <th class="text-center">Số câu đúng</th>
                                    <th>Nộp lúc</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students->sortByDesc(fn ($s) => $submissions->get($s->id)?->scoreOutOfTen() ?? -1) as $student)
                                    @php $submission = $submissions->get($student->id); @endphp
                                    <tr class="{{ $submission ? '' : 'table-light text-muted' }}">
                                        <td>
                                            {{ $student->name }}
                                            @if($submission && in_array($student->id, $sharedStudentIds, true))
                                                <span class="badge bg-danger-subtle text-danger ms-1" title="Cùng máy với học sinh khác"><i class="bi bi-phone"></i> Chung máy</span>
                                            @endif
                                            @if($submission?->from_new_device)
                                                <span class="badge bg-warning-subtle text-warning-emphasis ms-1" title="Nộp từ máy mới"><i class="bi bi-phone-vibrate"></i> Máy mới</span>
                                            @endif
                                        </td>
                                        @if($submission)
                                            @php $score = $submission->scoreOutOfTen(); @endphp
                                            <td class="text-center fw-bold text-{{ $score >= 8 ? 'success' : ($score >= 5 ? 'primary' : 'danger') }}">{{ $score }}</td>
                                            <td class="text-center">{{ $submission->correct_count }}/{{ $exercise->questions->filter->isGradable()->count() }}</td>
                                            <td class="small">{{ $submission->submitted_at?->format('H:i d/m') }}</td>
                                            <td class="text-end text-nowrap">
                                                <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#detail-{{ $submission->id }}" title="Xem bài làm">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <form method="POST" action="{{ route('teacher.exercises.submissions.reset', [$exercise, $submission]) }}" class="d-inline confirm-form"
                                                      data-confirm="Xoá bài nộp của {{ $student->name }} để em làm lại?">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-secondary" title="Cho làm lại"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                </form>
                                            </td>
                                        @else
                                            <td class="text-center" colspan="3"><span class="badge bg-light text-muted border">Chưa nộp</span></td>
                                            <td></td>
                                        @endif
                                    </tr>
                                    @if($submission)
                                        <tr class="collapse" id="detail-{{ $submission->id }}">
                                            <td colspan="5" class="bg-light">
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach($exercise->questions as $question)
                                                        @php $r = $submission->results[$question->id] ?? null; @endphp
                                                        <span class="badge {{ !$question->isGradable() ? 'bg-secondary' : (!empty($r['correct']) ? 'bg-success' : 'bg-danger') }}"
                                                              title="Trả lời: {{ $displayAnswer($question, $r['answer'] ?? null) }}">
                                                            Câu {{ $loop->iteration }}: {{ $displayAnswer($question, $r['answer'] ?? null) }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-percent me-2"></i>Tỉ lệ làm đúng từng câu</div>
            <div class="card-body">
                @forelse($questionStats as $stat)
                    @php
                        $q = $stat['question'];
                        $pos = $exercise->questions->search(fn ($x) => $x->id === $q->id) + 1;
                        $rate = $stat['rate'];
                        $bar = $rate === null ? 'secondary' : ($rate >= 80 ? 'success' : ($rate >= 50 ? 'primary' : 'danger'));
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small">
                            <span class="fw-semibold">Câu {{ $pos }}
                                <span class="text-muted fw-normal">· Đáp án: {{ $q->type === 'multiple_choice' || $q->type === 'true_false' ? $displayAnswer($q, $q->correct_answer) : explode('|', (string) $q->correct_answer)[0] }}</span>
                            </span>
                            <span>{{ $rate === null ? 'Chưa có bài' : $rate . '% (' . $stat['correct'] . '/' . $stat['answered'] . ')' }}</span>
                        </div>
                        <div class="progress" style="height: 8px">
                            <div class="progress-bar bg-{{ $bar }}" style="width: {{ $rate ?? 0 }}%"></div>
                        </div>
                        {{-- Không cắt ngắn đề có công thức: cắt giữa $...$ sẽ hiện mã thô --}}
                        <div class="small text-muted math-content mt-1 {{ str_contains($q->content, '$') ? 'text-truncate-2' : '' }}">{{ str_contains($q->content, '$') ? $q->content : \Illuminate\Support\Str::limit($q->content, 140) }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Bài tập chỉ có câu tự luận, không có thống kê tự động.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
@endpush

@push('scripts')
<script>
    const copyBtn = document.getElementById('copy-link');
    if (copyBtn) copyBtn.addEventListener('click', function () {
        navigator.clipboard.writeText(copyBtn.dataset.link).then(function () {
            Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'success', title: 'Đã sao chép link' });
        });
    });
    document.querySelectorAll('.confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed) return;
            e.preventDefault();
            Swal.fire({ text: form.dataset.confirm, icon: 'warning', showCancelButton: true, confirmButtonText: 'Đồng ý', cancelButtonText: 'Huỷ' })
                .then(function (r) { if (r.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); } });
        });
    });
</script>
@endpush
