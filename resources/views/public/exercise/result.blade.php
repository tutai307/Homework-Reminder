@extends('layouts.app')

@section('title', 'Kết quả - ' . $exercise->title)
@section('meta_robots', 'noindex, nofollow')

@include('partials.katex')

@php
    $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
    $score = $submission->scoreOutOfTen();
    $gradable = $exercise->questions->filter->isGradable()->count();
    $tone = $score >= 8 ? 'success' : ($score >= 5 ? 'primary' : 'danger');
    $cheer = $score >= 8 ? 'Xuất sắc! Em nắm bài rất chắc.' : ($score >= 5 ? 'Khá tốt! Xem lại các câu sai để tiến bộ hơn nhé.' : 'Không sao, đọc kỹ lời giải bên dưới rồi hỏi thầy cô chỗ chưa hiểu nhé.');
    $show = function ($question, $value) {
        if ($value === null || $value === '') return 'Bỏ trống';
        return $question->type === 'true_false' ? ($value === 'true' ? 'Đúng' : 'Sai') : $value;
    };
@endphp

@section('content')
<div class="mx-auto" style="max-width: 760px">
    @include('public.exercise._header')

    <div class="card shadow-sm mb-4 text-center">
        <div class="card-body p-4">
            <div class="text-muted small">Điểm của em</div>
            <div class="display-3 fw-bold text-{{ $tone }}">{{ $score }}<span class="fs-4 text-muted">/10</span></div>
            <div>Đúng <strong>{{ $submission->correct_count }}/{{ $gradable }}</strong> câu · nộp lúc {{ $submission->submitted_at?->format('H:i d/m/Y') }}</div>
            <p class="mt-2 mb-0">{{ $cheer }}</p>

            <div class="result-nav justify-content-center mt-3">
                @foreach($exercise->questions as $question)
                    @php
                        $ok = $submission->results[$question->id]['correct'] ?? null;
                        $chip = !$question->isGradable() ? 'is-essay' : (!empty($ok) ? 'is-correct' : 'is-wrong');
                    @endphp
                    <a href="#r-{{ $loop->iteration }}" class="nav-chip {{ $chip }}" title="Câu {{ $loop->iteration }}">{{ $loop->iteration }}</a>
                @endforeach
            </div>
            @php $wrong = $gradable - $submission->correct_count; @endphp
            @if($wrong > 0)
                <div class="form-check form-switch d-inline-flex align-items-center gap-2 mt-3 mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="only-wrong">
                    <label class="form-check-label small" for="only-wrong">Chỉ xem {{ $wrong }} câu chưa đúng</label>
                </div>
            @endif
        </div>
    </div>

    @foreach($exercise->questions as $question)
        @php
            $r = $submission->results[$question->id] ?? ['answer' => null, 'correct' => $question->isGradable() ? false : null];
            $border = !$question->isGradable() ? 'secondary' : (!empty($r['correct']) ? 'success' : 'danger');
        @endphp
        <div class="card shadow-sm mb-3 border-start border-4 border-{{ $border }} result-card" id="r-{{ $loop->iteration }}"
             data-wrong="{{ $question->isGradable() && empty($r['correct']) ? 1 : 0 }}">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge bg-{{ $border }}">Câu {{ $loop->iteration }}</span>
                    @if($question->isGradable())
                        <span class="small fw-semibold text-{{ $border }}">
                            <i class="bi {{ !empty($r['correct']) ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>{{ !empty($r['correct']) ? 'Đúng' : 'Chưa đúng' }}
                        </span>
                    @else
                        <span class="small text-muted">Tự luận</span>
                    @endif
                </div>
                <div class="math-content mb-2">{{ $question->content }}</div>
                @if($question->hasImage())
                    <img src="{{ route('public.exercise.question-image', [$code, $exercise, $question, 'v' => $question->updated_at?->timestamp]) }}"
                         alt="Hình minh hoạ câu {{ $loop->iteration }}" class="d-block mx-auto mb-2 rounded border" style="max-width: 100%; max-height: 360px" loading="lazy">
                @endif

                @if($question->type === 'multiple_choice')
                    @foreach($question->options ?? [] as $k => $option)
                        @php
                            $letter = $letters[$k];
                            $isCorrect = $letter === $question->correct_answer;
                            $isChosen = $letter === ($r['answer'] ?? null);
                        @endphp
                        <div class="p-2 mb-1 rounded border {{ $isCorrect ? 'border-success bg-success bg-opacity-10' : ($isChosen ? 'border-danger bg-danger bg-opacity-10' : '') }}">
                            <span class="fw-semibold">{{ $letter }}.</span> <span class="math-content">{{ $option }}</span>
                            @if($isChosen)<span class="badge bg-light text-dark border ms-1">Em chọn</span>@endif
                        </div>
                    @endforeach
                @elseif($question->isGradable())
                    <div class="small">Em trả lời: <strong>{{ $show($question, $r['answer'] ?? null) }}</strong></div>
                    @if(empty($r['correct']))
                        <div class="small text-success">Đáp án: <strong>{{ $show($question, explode('|', (string) $question->correct_answer)[0]) }}</strong></div>
                    @endif
                @elseif($question->correct_answer)
                    <div class="small bg-light p-2 rounded"><strong>Gợi ý đáp án:</strong> <span class="math-content">{{ $question->correct_answer }}</span></div>
                @endif

                @if($question->explanation)
                    <div class="small text-muted mt-2"><i class="bi bi-lightbulb me-1 text-warning"></i><span class="math-content">{{ $question->explanation }}</span></div>
                @endif
            </div>
        </div>
    @endforeach

    <div class="text-center mb-4">
        <a href="{{ route('public.class.portal', $code) }}" class="btn btn-outline-primary"><i class="bi bi-house me-1"></i>Về trang lớp</a>
    </div>
</div>
@endsection

@push('styles')
<style>
    .result-nav { display: flex; flex-wrap: wrap; gap: 6px; }
    .nav-chip {
        width: 30px; height: 30px; border-radius: 50%; font-size: .8rem; font-weight: 600; text-decoration: none;
        display: inline-flex; align-items: center; justify-content: center; border: 1.5px solid #ced4da; color: #6c757d;
    }
    .nav-chip.is-correct { background: #198754; border-color: #198754; color: #fff; }
    .nav-chip.is-wrong { background: #dc3545; border-color: #dc3545; color: #fff; }
    .nav-chip.is-essay { border-style: dashed; }
    .result-card { scroll-margin-top: 16px; }
    .only-wrong .result-card[data-wrong="0"] { display: none; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Bài đã nộp thành công: xoá bản lưu tạm trên máy
    try { localStorage.removeItem('exercise-draft-{{ $exercise->id }}-{{ $student->id }}'); } catch (e) {}
    const toggle = document.getElementById('only-wrong');
    if (toggle) toggle.addEventListener('change', () => document.body.classList.toggle('only-wrong', toggle.checked));
})();
</script>
@endpush
