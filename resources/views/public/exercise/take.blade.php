@extends('layouts.app')

@section('title', $exercise->title . ' - Lớp ' . $class->name)
@section('meta_robots', 'noindex, nofollow')

@include('partials.katex')

@php
    $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
    $gradable = $exercise->questions->filter->isGradable()->count();
@endphp

@section('content')
<div class="mx-auto" style="max-width: 760px">
    @include('public.exercise._header')

    @if(!$exercise->isOpenForSubmission())
        <div class="alert alert-secondary text-center p-4">
            <i class="bi bi-lock fs-2 d-block mb-2"></i>
            Bài tập đã {{ $exercise->status === 'closed' ? 'đóng' : 'hết hạn nộp' }}. Em hỏi thầy cô nếu cần làm bù nhé.
        </div>
    @else
        @if($exercise->instructions)
            <div class="alert alert-info"><i class="bi bi-chat-quote me-2"></i>{{ $exercise->instructions }}</div>
        @endif

        <form method="POST" action="{{ route('public.exercise.submit', [$code, $exercise]) }}" id="take-form">
            @csrf
            @foreach($exercise->questions as $question)
                <div class="card shadow-sm mb-3 question" id="q-{{ $loop->iteration }}" data-gradable="{{ $question->isGradable() ? 1 : 0 }}" data-id="{{ $question->id }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary">Câu {{ $loop->iteration }}</span>
                            <span class="small text-muted">
                                {{ $question->isGradable() ? rtrim(rtrim(number_format($question->points, 2, ',', ''), '0'), ',') . ' điểm' : 'Tự luận · làm vào vở' }}
                            </span>
                        </div>
                        <div class="math-content mb-3">{{ $question->content }}</div>
                        @if($question->hasImage())
                            <img src="{{ route('public.exercise.question-image', [$code, $exercise, $question, 'v' => $question->updated_at?->timestamp]) }}"
                                 alt="Hình minh hoạ câu {{ $loop->iteration }}" class="question-figure mb-3" loading="lazy">
                        @endif

                        @if($question->type === 'multiple_choice')
                            @foreach($question->options ?? [] as $k => $option)
                                <label class="option d-flex align-items-center gap-2 p-2 mb-2 border rounded">
                                    <input class="visually-hidden" type="radio" name="answers[{{ $question->id }}]" value="{{ $letters[$k] }}">
                                    <span class="option-letter">{{ $letters[$k] }}</span>
                                    <span class="math-content">{{ $option }}</span>
                                </label>
                            @endforeach
                        @elseif($question->type === 'true_false')
                            <div class="d-flex gap-2">
                                <label class="option flex-fill text-center py-2 px-3 border rounded fw-semibold">
                                    <input class="visually-hidden" type="radio" name="answers[{{ $question->id }}]" value="true"><i class="bi bi-check-lg me-1"></i>Đúng
                                </label>
                                <label class="option flex-fill text-center py-2 px-3 border rounded fw-semibold">
                                    <input class="visually-hidden" type="radio" name="answers[{{ $question->id }}]" value="false"><i class="bi bi-x-lg me-1"></i>Sai
                                </label>
                            </div>
                        @elseif($question->type === 'short_answer')
                            <input type="text" name="answers[{{ $question->id }}]" class="form-control" maxlength="500" autocomplete="off" placeholder="Nhập đáp án của em">
                        @else
                            <p class="small text-muted mb-0"><i class="bi bi-pencil me-1"></i>Em làm câu này vào vở. Sau khi nộp sẽ có gợi ý đáp án để tự kiểm tra.</p>
                        @endif
                    </div>
                </div>
            @endforeach

            <div class="submit-bar card shadow">
                <div class="card-body py-2">
                    <div class="question-nav mb-2" id="question-nav" aria-label="Chuyển nhanh tới câu">
                        @foreach($exercise->questions as $question)
                            <a href="#q-{{ $loop->iteration }}" class="nav-chip {{ $question->isGradable() ? '' : 'is-essay' }}" data-target="{{ $loop->iteration }}"
                               title="{{ $question->isGradable() ? 'Câu ' . $loop->iteration : 'Câu ' . $loop->iteration . ' · tự luận' }}">{{ $loop->iteration }}</a>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-1">
                            <div class="small">Đã làm <strong id="answered-count">0</strong>/{{ $gradable }} câu
                                <span class="text-muted ms-1 d-none" id="draft-status"><i class="bi bi-cloud-check me-1"></i>đã lưu tạm</span>
                            </div>
                            <div class="progress mt-1" style="height: 6px" role="progressbar" aria-label="Tiến độ làm bài">
                                <div class="progress-bar bg-success" id="answered-bar" style="width: 0%"></div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success px-4" id="submit-btn"><i class="bi bi-send me-1"></i>Nộp bài</button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>
@endsection

@push('styles')
<style>
    .option { cursor: pointer; background: #fff; transition: background .15s, border-color .15s; min-height: 48px; }
    .option:hover { border-color: #86b7fe !important; }
    .option:has(input:checked) { background: #e7f1ff; border-color: #0d6efd !important; box-shadow: 0 0 0 1px #0d6efd; }
    .option:has(input:focus-visible) { outline: 2px solid #0d6efd; outline-offset: 2px; }
    .option-letter {
        flex: 0 0 auto; width: 2rem; height: 2rem; border-radius: 50%; border: 2px solid #adb5bd;
        display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #495057;
    }
    .option:has(input:checked) .option-letter { background: #0d6efd; border-color: #0d6efd; color: #fff; }
    .option:has(input[value="true"]:checked) { background: #d1e7dd; border-color: #198754 !important; box-shadow: 0 0 0 1px #198754; }
    .option:has(input[value="false"]:checked) { background: #f8d7da; border-color: #dc3545 !important; box-shadow: 0 0 0 1px #dc3545; }
    .question { scroll-margin-top: 16px; transition: box-shadow .3s; }
    .question.is-missing { box-shadow: 0 0 0 3px rgba(255, 193, 7, .6) !important; }
    .submit-bar { position: sticky; bottom: 12px; z-index: 10; }
    .question-nav { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 2px; scrollbar-width: thin; }
    .nav-chip {
        flex: 0 0 auto; width: 30px; height: 30px; border-radius: 50%; font-size: .8rem; font-weight: 600;
        display: inline-flex; align-items: center; justify-content: center; text-decoration: none;
        border: 1.5px solid #ced4da; color: #6c757d; background: #fff;
    }
    .nav-chip.is-done { background: #198754; border-color: #198754; color: #fff; }
    .nav-chip.is-essay { border-style: dashed; }
    .question-figure { display: block; max-width: 100%; max-height: 420px; margin: 0 auto; border-radius: 8px; border: 1px solid #dee2e6; cursor: zoom-in; }
    .question-figure.is-zoomed { max-height: none; cursor: zoom-out; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const form = document.getElementById('take-form');
    if (!form) return;
    const draftKey = 'exercise-draft-{{ $exercise->id }}-{{ $student->id }}';
    const total = {{ $gradable }};
    const questions = Array.from(form.querySelectorAll('.question'));
    const chips = Array.from(document.querySelectorAll('#question-nav .nav-chip'));
    const draftStatus = document.getElementById('draft-status');

    function isAnswered(q) {
        const text = q.querySelector('input[type="text"]');
        return !!q.querySelector('input[type="radio"]:checked') || !!(text && text.value.trim() !== '');
    }
    function unanswered() {
        return questions.filter(q => q.dataset.gradable === '1' && !isAnswered(q));
    }

    // Lưu tạm bài làm trên máy để lỡ tải lại trang không mất bài
    let draftTimer = null;
    function saveDraft() {
        const data = {};
        new FormData(form).forEach(function (value, key) { if (key.startsWith('answers')) data[key] = value; });
        try {
            localStorage.setItem(draftKey, JSON.stringify(data));
            draftStatus.classList.remove('d-none');
            clearTimeout(draftTimer);
            draftTimer = setTimeout(() => draftStatus.classList.add('d-none'), 2500);
        } catch (e) {}
    }
    function restoreDraft() {
        let data = {};
        try { data = JSON.parse(localStorage.getItem(draftKey) || '{}'); } catch (e) {}
        Object.entries(data).forEach(function ([name, value]) {
            form.querySelectorAll(`[name="${CSS.escape(name)}"]`).forEach(function (input) {
                if (input.type === 'radio') input.checked = input.value === value;
                else input.value = value;
            });
        });
        return Object.keys(data).length > 0;
    }

    function update() {
        let done = 0;
        questions.forEach(function (q, k) {
            const answered = q.dataset.gradable === '1' && isAnswered(q);
            if (answered) { done++; q.classList.remove('is-missing'); }
            chips[k] && chips[k].classList.toggle('is-done', answered);
        });
        document.getElementById('answered-count').textContent = done;
        document.getElementById('answered-bar').style.width = (total ? done / total * 100 : 100) + '%';
    }

    function focusQuestion(q) {
        q.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const input = q.querySelector('input:not([type="hidden"])');
        if (input) setTimeout(() => input.focus({ preventScroll: true }), 400);
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function (e) {
            e.preventDefault();
            focusQuestion(questions[+chip.dataset.target - 1]);
        });
    });

    // Bấm vào hình để phóng to / thu nhỏ
    form.querySelectorAll('.question-figure').forEach(function (img) {
        img.addEventListener('click', () => img.classList.toggle('is-zoomed'));
    });

    if (restoreDraft()) {
        Swal.fire({ toast: true, position: 'top', timer: 2500, showConfirmButton: false, icon: 'info', title: 'Đã khôi phục bài em đang làm dở' });
    }
    update();
    form.addEventListener('input', function () { update(); saveDraft(); });
    form.addEventListener('change', function () { update(); saveDraft(); });

    // Chọn xong một câu trắc nghiệm thì nhẹ nhàng cuộn tới câu tiếp theo chưa làm
    form.addEventListener('change', function (e) {
        if (e.target.type !== 'radio') return;
        const current = e.target.closest('.question');
        const next = questions.slice(questions.indexOf(current) + 1).find(q => q.dataset.gradable === '1' && !isAnswered(q));
        if (next && next.getBoundingClientRect().top > window.innerHeight * 0.75) {
            setTimeout(() => next.scrollIntoView({ behavior: 'smooth', block: 'start' }), 250);
        }
    });

    form.addEventListener('submit', function (e) {
        if (form.dataset.confirmed) return;
        e.preventDefault();
        const missing = unanswered();
        Swal.fire({
            icon: missing.length ? 'warning' : 'question',
            title: missing.length ? `Còn ${missing.length} câu chưa làm` : 'Nộp bài ngay?',
            text: missing.length ? 'Câu bỏ trống sẽ bị tính là sai. Nộp rồi không sửa được.' : 'Nộp rồi không sửa được nữa.',
            showCancelButton: true,
            showDenyButton: missing.length > 0,
            confirmButtonText: missing.length ? 'Vẫn nộp bài' : 'Nộp bài',
            denyButtonText: 'Làm câu còn thiếu',
            denyButtonColor: '#0d6efd',
            cancelButtonText: 'Làm tiếp',
            reverseButtons: true,
        }).then(function (r) {
            if (r.isDenied) {
                missing.forEach(q => q.classList.add('is-missing'));
                focusQuestion(missing[0]);
                return;
            }
            if (!r.isConfirmed) return;
            form.dataset.confirmed = '1';
            const btn = document.getElementById('submit-btn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang nộp...';
            form.submit();
        });
    });
})();
</script>
@endpush
