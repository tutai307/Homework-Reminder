@extends('layouts.app')

@section('title', $exercise->exists ? 'Sửa bài tập trực tuyến' : 'Quét đề tạo bài tập trực tuyến')

@include('partials.katex')

@php
    $initialQuestions = old('questions_json') ? (json_decode(old('questions_json'), true) ?: []) : $questions;
@endphp

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="page-title mb-0">
                <i class="bi bi-camera me-2 text-primary"></i>{{ $exercise->exists ? 'Sửa bài tập trực tuyến' : 'Quét đề tạo bài tập' }}
                <span class="badge bg-primary-subtle text-primary align-middle ms-2">{{ $class->name }}</span>
            </h1>
            <p class="text-muted mb-0 mt-2">Chụp đề → AI chuyển thành câu hỏi → thầy cô kiểm tra đáp án → đăng cho học sinh làm.</p>
        </div>
        <a href="{{ route('teacher.exercises.index', ['class_id' => $class->id]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Quay lại
        </a>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-octagon me-2"></i>{{ $errors->first() }}
    </div>
@endif

@if($hasSubmissions)
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>Đã có học sinh nộp bài. Khi lưu, các bài nộp sẽ được <strong>chấm lại tự động</strong> theo đáp án mới.
    </div>
@endif

<form method="POST" id="exercise-form"
      action="{{ $exercise->exists ? route('teacher.exercises.update', $exercise) : route('teacher.exercises.store') }}">
    @csrf
    @if($exercise->exists) @method('PUT') @endif
    <input type="hidden" name="class_id" value="{{ $class->id }}">
    <input type="hidden" name="questions_json" id="questions_json">

    <div class="row g-4">
        {{-- Cột trái: thông tin + quét đề --}}
        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-card-text me-2"></i>Thông tin bài tập</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="title">Tên bài tập <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" maxlength="255" required
                               value="{{ old('title', $exercise->title) }}" placeholder="VD: Phiếu bài tập Toán tuần 15">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="subject_id">Môn học</label>
                        <select class="form-select" id="subject_id" name="subject_id">
                            <option value="">— Chọn môn —</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" @selected(old('subject_id', $exercise->subject_id) == $subject->id)>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="due_date">Hạn nộp</label>
                        <input type="text" class="form-control datepicker" id="due_date" name="due_date"
                               value="{{ old('due_date', $exercise->due_date?->format('Y-m-d')) }}" placeholder="Không giới hạn">
                        <div class="form-text">Học sinh nộp được đến hết ngày này.</div>
                    </div>
                    <div>
                        <label class="form-label" for="instructions">Lời dặn cho học sinh</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="2" maxlength="2000"
                                  placeholder="VD: Làm cẩn thận, câu tự luận làm vào vở.">{{ old('instructions', $exercise->instructions) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-primary border-opacity-25">
                <div class="card-header bg-primary bg-opacity-10 fw-semibold text-primary">
                    <i class="bi bi-stars me-2"></i>Quét đề bằng AI
                </div>
                <div class="card-body">
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="scan_mode" id="mode-extract" value="extract" checked>
                        <label class="btn btn-outline-primary" for="mode-extract"><i class="bi bi-file-earmark-text me-1"></i>Chép đề</label>
                        <input type="radio" class="btn-check" name="scan_mode" id="mode-generate" value="generate">
                        <label class="btn btn-outline-primary" for="mode-generate"><i class="bi bi-lightbulb me-1"></i>Tạo câu ôn tập</label>
                    </div>
                    <p class="small text-muted mb-2" id="mode-hint">Chụp phiếu bài tập / đề kiểm tra. AI chép lại từng câu và tự giải để gợi ý đáp án.</p>

                    <div class="mb-3 d-none" id="question-count-group">
                        <label class="form-label small mb-1" for="question_count">Số câu cần tạo</label>
                        <select id="question_count" class="form-select form-select-sm">
                            @foreach([5, 10, 15, 20] as $n)
                                <option value="{{ $n }}" @selected($n === 10)>{{ $n }} câu</option>
                            @endforeach
                        </select>
                    </div>

                    <label class="upload-zone w-100" for="scan-images">
                        <i class="bi bi-camera fs-2 d-block"></i>
                        <span class="fw-semibold">Chụp hoặc chọn ảnh</span>
                        <span class="d-block small text-muted">hoặc <kbd>Ctrl</kbd> + <kbd>V</kbd> để dán ảnh · kéo thả vào đây</span>
                        <span class="d-block small text-muted">Tối đa 3 ảnh · JPG, PNG</span>
                    </label>
                    <input type="file" id="scan-images" accept="image/*" multiple class="d-none">
                    <div id="image-previews" class="d-flex flex-wrap gap-2 mt-2"></div>

                    <button type="button" class="btn btn-primary w-100 mt-3" id="scan-btn" disabled>
                        <i class="bi bi-magic me-1"></i>Quét bằng AI
                    </button>
                    <div id="scan-progress" class="scan-progress mt-3 d-none" aria-live="polite">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="spinner-border spinner-border-sm text-primary"></span>
                            <span class="fw-semibold small" id="scan-stage">Đang gửi ảnh...</span>
                            <span class="ms-auto small text-muted" id="scan-elapsed">0 giây</span>
                        </div>
                        <ol class="scan-steps small mb-2">
                            <li data-step="0">Đọc chữ và công thức trong ảnh</li>
                            <li data-step="1">Tự giải từng câu để tìm đáp án</li>
                            <li data-step="2">Kiểm tra lại đáp án và tìm hình minh hoạ</li>
                        </ol>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Thầy cô cứ điền thông tin bài trong lúc chờ.</span>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="scan-cancel">Huỷ</button>
                        </div>
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        <i class="bi bi-hourglass-split me-1"></i>AI tự giải và kiểm tra lại từng câu nên mất khoảng 30 giây – 2 phút.<br>
                        <i class="bi bi-shield-check me-1"></i>AI vẫn có thể đọc nhầm hoặc giải sai. Hãy kiểm tra đáp án trước khi đăng.
                    </p>
                </div>
            </div>
        </div>

        {{-- Cột phải: danh sách câu hỏi --}}
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 sticky-summary">
                    <span class="fw-semibold"><i class="bi bi-list-check me-2"></i>Câu hỏi <span id="summary" class="text-muted fw-normal"></span></span>
                    <span class="d-flex gap-1">
                        <button type="button" id="missing-badge" class="badge border-0 bg-danger d-none" title="Bấm để tới câu chưa có đáp án"></button>
                        <button type="button" id="uncertain-badge" class="badge border-0 bg-warning text-dark d-none" title="Bấm để tới câu cần kiểm tra"></button>
                    </span>
                </div>
                <div class="card-body bg-light">
                    <div id="empty-state" class="text-center text-muted py-5">
                        <div class="empty-idle">
                            <i class="bi bi-image fs-1 d-block mb-2"></i>
                            Quét ảnh đề ở khung bên trái, hoặc thêm câu hỏi thủ công.
                        </div>
                        <div class="empty-scanning d-none">
                            <div class="spinner-border text-primary mb-2"></div>
                            <div>AI đang đọc đề, câu hỏi sẽ hiện ở đây...</div>
                        </div>
                    </div>
                    <div id="questions"></div>

                    <div class="dropdown mt-3">
                        <button class="btn btn-outline-primary w-100 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-plus-lg me-1"></i>Thêm câu hỏi
                        </button>
                        <ul class="dropdown-menu w-100">
                            @foreach(\App\Models\ExerciseQuestion::TYPES as $type => $label)
                                <li><a class="dropdown-item add-question" href="#" data-type="{{ $type }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end align-items-center gap-2 flex-wrap sticky-actions">
                    <span class="small text-muted me-auto d-none" id="dirty-hint"><i class="bi bi-circle-fill text-warning me-1" style="font-size:.5rem"></i>Có thay đổi chưa lưu</span>
                    <button type="submit" name="status" value="draft" class="btn btn-outline-secondary">
                        <i class="bi bi-save me-1"></i>Lưu nháp
                    </button>
                    <button type="submit" name="status" value="published" class="btn btn-success">
                        <i class="bi bi-send me-1"></i>{{ $exercise->exists && $exercise->status !== 'draft' ? 'Lưu và mở cho học sinh' : 'Đăng cho học sinh' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Xem lại ảnh trước khi quét --}}
<div class="modal fade" id="image-preview-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title fs-6">Ảnh <span id="preview-counter"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body bg-dark p-2 position-relative text-center">
                <img id="preview-image" src="" alt="Xem trước ảnh đề" class="preview-full">
                <button type="button" class="btn btn-light preview-nav start-0 ms-2" id="preview-prev" title="Ảnh trước"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="btn btn-light preview-nav end-0 me-2" id="preview-next" title="Ảnh sau"><i class="bi bi-chevron-right"></i></button>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <span class="small text-muted">Ảnh rõ nét, thẳng, đủ sáng giúp AI đọc chính xác hơn.</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="preview-rotate"><i class="bi bi-arrow-clockwise me-1"></i>Xoay ảnh</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" id="preview-remove"><i class="bi bi-trash me-1"></i>Xoá ảnh này</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Cắt hình minh hoạ cho câu hỏi từ ảnh đề --}}
<div class="modal fade" id="crop-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title fs-6"><i class="bi bi-crop me-1"></i>Cắt hình cho <span id="crop-title"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-2">
                <div id="crop-sources" class="d-flex gap-2 mb-2"></div>
                <div class="crop-stage"><img id="crop-image" src="" alt="Ảnh đề"></div>
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <span class="small text-muted">Kéo khung xanh để bao trọn hình (cả nhãn Hình 1, Hình 2...).</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Huỷ</button>
                    <button type="button" class="btn btn-primary btn-sm" id="crop-confirm"><i class="bi bi-check2 me-1"></i>Dùng vùng này</button>
                </div>
            </div>
        </div>
    </div>
</div>
<input type="file" id="question-image-input" accept="image/*" class="d-none">
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<style>
    .upload-zone {
        border: 2px dashed #9ec5fe; border-radius: 12px; padding: 1.25rem; text-align: center;
        color: #0d6efd; cursor: pointer; background: #f8fbff; transition: background .2s;
    }
    .upload-zone:hover, .upload-zone.is-active { background: #e2eeff; border-color: #0d6efd; }
    .image-thumb { position: relative; width: 84px; height: 84px; }
    .image-thumb img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; border: 1px solid #dee2e6; cursor: zoom-in; }
    .image-thumb img:hover { outline: 2px solid #0d6efd; }
    .image-thumb .thumb-index { position: absolute; left: 4px; bottom: 4px; font-size: .7rem; }
    .preview-full { max-width: 100%; max-height: 75vh; object-fit: contain; }
    .preview-nav { position: absolute; top: 50%; transform: translateY(-50%); border-radius: 50%; opacity: .85; }
    .image-thumb button { position: absolute; top: -8px; right: -8px; padding: 0 6px; border-radius: 50%; }
    .question-card { border-left: 4px solid #0d6efd; }
    .question-card.is-uncertain { border-left-color: #ffc107; box-shadow: 0 0 0 2px rgba(255,193,7,.35) !important; }
    .question-card .option-letter { width: 2rem; font-weight: 600; }
    .math-display { cursor: text; height: auto; min-height: calc(1.5em + .75rem + 2px); white-space: pre-wrap; }
    .math-display:hover { border-color: #86b7fe; background: #f8fbff; }
    .input-group > .math-display { flex: 1 1 auto; width: 1%; min-width: 0; }
    .sticky-summary { position: sticky; top: 0; z-index: 5; }
    .question-card:focus { outline: none; }
    .question-card:focus-within, .question-card:focus { box-shadow: 0 0 0 .2rem rgba(13,110,253,.15) !important; }
    .figure-thumb { max-width: 100%; max-height: 260px; border: 1px solid #dee2e6; border-radius: 8px; background: #fff; }
    .crop-stage { max-height: 70vh; background: #f1f3f5; }
    .crop-stage img { display: block; max-width: 100%; }
    .crop-source { width: 64px; height: 64px; object-fit: cover; border-radius: 6px; border: 2px solid transparent; cursor: pointer; }
    .crop-source.active { border-color: #0d6efd; }
    .scan-progress { background: #f8fbff; border: 1px solid #cfe2ff; border-radius: 10px; padding: .75rem; }
    .scan-steps { padding-left: 1.25rem; color: #adb5bd; }
    .scan-steps li.is-active { color: #0d6efd; font-weight: 600; }
    .scan-steps li.is-done { color: #198754; }
    .scan-steps li.is-done::marker { content: "✓  "; }
    .question-card.is-missing-answer { border-left-color: #dc3545; }
    .question-card.is-flash { animation: flash 1.2s ease; }
    @keyframes flash { 0%, 100% { box-shadow: 0 0 0 0 rgba(13,110,253,0); } 30% { box-shadow: 0 0 0 .35rem rgba(13,110,253,.35); } }
    .sticky-actions { position: sticky; bottom: 0; z-index: 5; box-shadow: 0 -4px 12px rgba(0,0,0,.06); }
    #missing-badge, #uncertain-badge { cursor: pointer; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
(function () {
    const TYPES = @json(\App\Models\ExerciseQuestion::TYPES);
    const SCAN_URL = @json(route('teacher.exercises.scan'));
    const CLASS_ID = {{ $class->id }};
    const MAX_IMAGES = 3;
    const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    let uid = 0;
    let questions = (@json($initialQuestions) || []).map(normalizeQuestion);
    let images = [];
    // Ảnh đề đã quét trong phiên soạn này: dùng để tự cắt / cắt lại hình cho câu hỏi
    let sources = [];

    const container = document.getElementById('questions');

    function normalizeQuestion(q, sourceOffset = null) {
        const figure = q.figure && Array.isArray(q.figure.box) && sourceOffset !== null
            ? { src: sourceOffset + (q.figure.image || 0), box: q.figure.box } : null;
        return {
            _uid: ++uid,
            id: q.id || null,
            type: TYPES[q.type] ? q.type : 'multiple_choice',
            content: q.content || '',
            options: Array.isArray(q.options) ? q.options.slice() : [],
            answer: q.answer || '',
            explanation: q.explanation || '',
            points: q.type === 'essay' ? 0 : (parseFloat(q.points) || 1),
            uncertain: !!q.uncertain,
            image: q.image || null,
            _source: figure,
            _autoFigure: false,
        };
    }

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    // ---------- Render ----------
    // Ô có công thức ($...$) chỉ hiện dạng đã hiển thị; bấm vào mới hiện mã để sửa
    const hasMath = text => String(text ?? '').includes('$');
    function mathAttrs(text, key) {
        return `data-math="${key}" class="${hasMath(text) ? 'd-none ' : ''}`;
    }
    function mathDisplay(text, key, extraClass = '') {
        return `<div class="form-control math-display math-content ${extraClass} ${hasMath(text) ? '' : 'd-none'}" data-display="${key}" title="Bấm để sửa">${esc(text)}</div>`;
    }

    function answerFields(q, i) {
        if (q.type === 'multiple_choice') {
            const rows = q.options.map((opt, k) => `
                <div class="input-group input-group-sm mb-2">
                    <div class="input-group-text">
                        <input class="form-check-input mt-0" type="radio" name="correct-${q._uid}" data-action="set-answer" data-value="${LETTERS[k]}" ${q.answer === LETTERS[k] ? 'checked' : ''} title="Đáp án đúng">
                    </div>
                    <span class="input-group-text option-letter">${LETTERS[k]}</span>
                    <input type="text" ${mathAttrs(opt, 'option-' + k)}form-control" data-field="option" data-option="${k}" value="${esc(opt)}" placeholder="Phương án ${LETTERS[k]}">
                    ${mathDisplay(opt, 'option-' + k)}
                    <button type="button" class="btn btn-outline-danger" data-action="remove-option" data-option="${k}" ${q.options.length <= 2 ? 'disabled' : ''}><i class="bi bi-x"></i></button>
                </div>`).join('');
            return `<label class="form-label small text-muted mb-1">Phương án (chọn ô tròn ở đáp án đúng)</label>${rows}
                ${q.options.length < 6 ? '<button type="button" class="btn btn-sm btn-link px-0" data-action="add-option"><i class="bi bi-plus"></i> Thêm phương án</button>' : ''}`;
        }
        if (q.type === 'true_false') {
            return `<label class="form-label small text-muted mb-1 d-block">Đáp án</label>
                <div class="btn-group btn-group-sm" role="group">
                    <input type="radio" class="btn-check" name="tf-${q._uid}" id="tf-t-${q._uid}" data-action="set-answer" data-value="true" ${q.answer === 'true' ? 'checked' : ''}>
                    <label class="btn btn-outline-success" for="tf-t-${q._uid}">Đúng</label>
                    <input type="radio" class="btn-check" name="tf-${q._uid}" id="tf-f-${q._uid}" data-action="set-answer" data-value="false" ${q.answer === 'false' ? 'checked' : ''}>
                    <label class="btn btn-outline-danger" for="tf-f-${q._uid}">Sai</label>
                </div>`;
        }
        if (q.type === 'short_answer') {
            return `<label class="form-label small text-muted mb-1">Đáp án chấp nhận</label>
                <input type="text" class="form-control form-control-sm" data-field="answer" value="${esc(q.answer)}" placeholder="VD: 12 hoặc 0,5|1/2">
                <div class="form-text">Nhiều cách viết đúng thì ngăn cách bằng dấu <code>|</code>. Không phân biệt hoa thường; số 0,5 và 0.5 được coi là như nhau.</div>`;
        }
        return `<label class="form-label small text-muted mb-1">Gợi ý đáp án (hiện cho học sinh sau khi nộp)</label>
            <textarea ${mathAttrs(q.answer, 'answer')}form-control form-control-sm" rows="2" data-field="answer">${esc(q.answer)}</textarea>
            ${mathDisplay(q.answer, 'answer', 'form-control-sm')}
            <div class="form-text">Câu tự luận không chấm điểm, học sinh làm vào vở.</div>`;
    }

    function figureBlock(q, i) {
        if (q.image) {
            return `<div class="d-flex align-items-start gap-2 flex-wrap">
                <img src="${esc(q.image)}" class="figure-thumb" alt="Hình minh hoạ câu ${i + 1}">
                <div class="d-flex flex-column gap-1">
                    ${q._autoFigure ? '<span class="badge bg-info-subtle text-info-emphasis"><i class="bi bi-scissors me-1"></i>AI tự cắt, kiểm tra lại</span>' : ''}
                    <button type="button" class="btn btn-sm btn-outline-primary" data-action="crop-figure"><i class="bi bi-crop me-1"></i>Cắt lại</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-action="add-figure"><i class="bi bi-arrow-repeat me-1"></i>Thay ảnh</button>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-action="remove-figure"><i class="bi bi-x-lg me-1"></i>Xoá hình</button>
                </div>
            </div>`;
        }
        return `<div class="d-flex gap-2 align-items-center flex-wrap small">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-action="add-figure"><i class="bi bi-image me-1"></i>Thêm hình</button>
            ${sources.length ? '<button type="button" class="btn btn-sm btn-outline-secondary" data-action="crop-figure"><i class="bi bi-crop me-1"></i>Cắt từ ảnh đề</button>' : ''}
            <span class="text-muted">hoặc bấm vào câu này rồi dán ảnh (Ctrl + V)</span>
        </div>`;
    }

    const isMissingAnswer = q => q.type !== 'essay' && !String(q.answer).trim();

    function cardHtml(q, i) {
        const typeOptions = Object.entries(TYPES).map(([k, v]) => `<option value="${k}" ${k === q.type ? 'selected' : ''}>${v}</option>`).join('');
        return `
        <div class="card shadow-sm mb-3 question-card ${q.uncertain ? 'is-uncertain' : ''} ${isMissingAnswer(q) ? 'is-missing-answer' : ''}" data-index="${i}" tabindex="-1">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                    <span class="badge bg-primary">Câu ${i + 1}</span>
                    <select class="form-select form-select-sm w-auto" data-field="type">${typeOptions}</select>
                    ${q.type !== 'essay' ? `<div class="input-group input-group-sm w-auto"><input type="number" class="form-control" style="width:70px" min="0.25" max="100" step="0.25" data-field="points" value="${q.points}"><span class="input-group-text">điểm</span></div>` : ''}
                    ${isMissingAnswer(q) ? '<span class="badge bg-danger-subtle text-danger-emphasis missing-tag"><i class="bi bi-exclamation-circle me-1"></i>Chưa có đáp án</span>' : ''}
                    ${q.uncertain ? `<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>AI chưa chắc</span>
                        <button type="button" class="btn btn-sm btn-outline-warning" data-action="confirm"><i class="bi bi-check2"></i> Đã kiểm tra</button>` : ''}
                    <div class="ms-auto btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" data-action="up" ${i === 0 ? 'disabled' : ''} title="Lên"><i class="bi bi-arrow-up"></i></button>
                        <button type="button" class="btn btn-outline-secondary" data-action="down" ${i === questions.length - 1 ? 'disabled' : ''} title="Xuống"><i class="bi bi-arrow-down"></i></button>
                        <button type="button" class="btn btn-outline-danger" data-action="remove" title="Xoá câu"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
                <textarea ${mathAttrs(q.content, 'content')}form-control mb-2" rows="2" data-field="content" placeholder="Nội dung câu hỏi. Công thức viết trong $...$, VD: $x^2 + 1$">${esc(q.content)}</textarea>
                ${mathDisplay(q.content, 'content', 'mb-2')}
                <div class="mb-3">${figureBlock(q, i)}</div>
                <div class="mb-2">${answerFields(q, i)}</div>
                ${q.type !== 'essay' ? `<textarea ${mathAttrs(q.explanation, 'explanation')}form-control form-control-sm" rows="1" data-field="explanation" placeholder="Giải thích ngắn (hiện cho học sinh sau khi nộp)">${esc(q.explanation)}</textarea>
                    ${mathDisplay(q.explanation, 'explanation', 'form-control-sm')}` : ''}
            </div>
        </div>`;
    }

    function render() {
        container.innerHTML = questions.map(cardHtml).join('');
        container.querySelectorAll('.math-display').forEach(el => window.renderMath && window.renderMath(el));
        updateSummary();
    }

    function rerenderCard(i) {
        const old = container.querySelector(`.question-card[data-index="${i}"]`);
        const wrapper = document.createElement('div');
        wrapper.innerHTML = cardHtml(questions[i], i);
        const fresh = wrapper.firstElementChild;
        old.replaceWith(fresh);
        fresh.querySelectorAll('.math-display').forEach(el => window.renderMath && window.renderMath(el));
        updateSummary();
    }

    function updateSummary() {
        document.getElementById('empty-state').classList.toggle('d-none', questions.length > 0);
        const total = questions.reduce((s, q) => s + (q.type === 'essay' ? 0 : (parseFloat(q.points) || 0)), 0);
        document.getElementById('summary').textContent = questions.length ? `· ${questions.length} câu · ${+total.toFixed(2)} điểm` : '';
        const uncertain = questions.filter(q => q.uncertain).length;
        const badge = document.getElementById('uncertain-badge');
        badge.classList.toggle('d-none', uncertain === 0);
        badge.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>${uncertain} câu cần kiểm tra`;
        const missing = questions.filter(isMissingAnswer).length;
        const missingBadge = document.getElementById('missing-badge');
        missingBadge.classList.toggle('d-none', missing === 0);
        missingBadge.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i>${missing} câu chưa có đáp án`;
    }

    // Cập nhật nhãn "Chưa có đáp án" của một thẻ mà không vẽ lại (giữ con trỏ đang gõ)
    function refreshMissing(i) {
        const card = container.querySelector(`.question-card[data-index="${i}"]`);
        if (!card) return;
        const missing = isMissingAnswer(questions[i]);
        card.classList.toggle('is-missing-answer', missing);
        const tag = card.querySelector('.missing-tag');
        if (tag) tag.classList.toggle('d-none', !missing);
        updateSummary();
    }

    function scrollToCard(i) {
        const card = container.querySelector(`.question-card[data-index="${i}"]`);
        if (!card) return;
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.classList.remove('is-flash');
        void card.offsetWidth;
        card.classList.add('is-flash');
    }

    // Bấm nhãn tổng -> lần lượt nhảy tới từng câu cần xử lý
    const jumpCursor = { missing: -1, uncertain: -1 };
    function jumpTo(kind, test) {
        const list = questions.map((q, k) => test(q) ? k : -1).filter(k => k !== -1);
        if (!list.length) return;
        const next = list.find(k => k > jumpCursor[kind]);
        jumpCursor[kind] = next === undefined ? list[0] : next;
        scrollToCard(jumpCursor[kind]);
    }
    document.getElementById('missing-badge').addEventListener('click', () => jumpTo('missing', isMissingAnswer));
    document.getElementById('uncertain-badge').addEventListener('click', () => jumpTo('uncertain', q => q.uncertain));

    // ---------- Cảnh báo rời trang khi chưa lưu ----------
    let dirty = false;
    function markDirty() {
        dirty = true;
        document.getElementById('dirty-hint').classList.remove('d-none');
    }
    window.addEventListener('beforeunload', function (e) {
        if (!dirty) return;
        e.preventDefault();
        e.returnValue = '';
    });
    document.querySelectorAll('#title, #subject_id, #due_date, #instructions').forEach(el => {
        el.addEventListener('input', markDirty);
        el.addEventListener('change', markDirty);
    });

    // ---------- Sự kiện trong danh sách câu hỏi ----------
    const previewTimers = {};
    // Bấm vào ô công thức -> hiện ô nhập để sửa
    container.addEventListener('click', function (e) {
        const display = e.target.closest('.math-display');
        if (!display) return;
        const input = display.closest('.question-card').querySelector(`[data-math="${display.dataset.display}"]`);
        display.classList.add('d-none');
        input.classList.remove('d-none');
        input.focus();
    });

    // Rời ô nhập -> nếu có công thức thì quay về dạng hiển thị
    container.addEventListener('focusout', function (e) {
        const input = e.target.closest('[data-math]');
        if (!input || !hasMath(input.value)) return;
        const display = input.closest('.question-card').querySelector(`[data-display="${input.dataset.math}"]`);
        display.textContent = input.value;
        window.renderMath && window.renderMath(display);
        input.classList.add('d-none');
        display.classList.remove('d-none');
    });

    container.addEventListener('input', function (e) {
        const card = e.target.closest('.question-card');
        if (!card) return;
        const i = +card.dataset.index;
        const q = questions[i];
        const field = e.target.dataset.field;
        if (field) markDirty();

        if (field === 'content') {
            q.content = e.target.value;
        } else if (field === 'option') {
            const k = +e.target.dataset.option;
            q.options[k] = e.target.value;
        } else if (field === 'answer') {
            q.answer = e.target.value;
            refreshMissing(i);
        } else if (field === 'explanation') {
            q.explanation = e.target.value;
        } else if (field === 'points') {
            q.points = parseFloat(e.target.value) || 0;
            updateSummary();
        }
    });

    container.addEventListener('change', function (e) {
        const card = e.target.closest('.question-card');
        if (!card) return;
        const i = +card.dataset.index;
        const q = questions[i];
        markDirty();

        if (e.target.dataset.field === 'type') {
            q.type = e.target.value;
            q.answer = '';
            if (q.type === 'multiple_choice' && q.options.length < 2) q.options = ['', '', '', ''];
            q.points = q.type === 'essay' ? 0 : (q.points || 1);
            rerenderCard(i);
        } else if (e.target.dataset.action === 'set-answer') {
            q.answer = e.target.dataset.value;
            if (q.uncertain) { q.uncertain = false; rerenderCard(i); }
            else refreshMissing(i);
        }
    });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;
        const card = btn.closest('.question-card');
        const i = +card.dataset.index;
        const q = questions[i];
        if (btn.dataset.action !== 'crop-figure' && btn.dataset.action !== 'add-figure') markDirty();

        switch (btn.dataset.action) {
            case 'up':
                [questions[i - 1], questions[i]] = [questions[i], questions[i - 1]]; render(); break;
            case 'down':
                [questions[i + 1], questions[i]] = [questions[i], questions[i + 1]]; render(); break;
            case 'remove': {
                const [removed] = questions.splice(i, 1);
                render();
                Swal.fire({
                    toast: true, position: 'bottom-end', timer: 6000, timerProgressBar: true,
                    icon: 'info', title: `Đã xoá câu ${i + 1}`,
                    showConfirmButton: true, confirmButtonText: 'Hoàn tác',
                }).then(function (r) {
                    if (!r.isConfirmed) return;
                    questions.splice(Math.min(i, questions.length), 0, removed);
                    render();
                    scrollToCard(i);
                });
                break;
            }
            case 'confirm':
                q.uncertain = false; rerenderCard(i); break;
            case 'add-option':
                q.options.push(''); rerenderCard(i); break;
            case 'add-figure':
                figureTarget = i;
                document.getElementById('question-image-input').click();
                break;
            case 'crop-figure':
                openCrop(i); break;
            case 'remove-figure':
                q.image = null; q._autoFigure = false; rerenderCard(i); break;
            case 'remove-option': {
                const k = +btn.dataset.option;
                const answerIndex = LETTERS.indexOf(q.answer);
                q.options.splice(k, 1);
                if (answerIndex === k) q.answer = '';
                else if (answerIndex > k) q.answer = LETTERS[answerIndex - 1];
                rerenderCard(i);
                break;
            }
        }
    });

    document.querySelectorAll('.add-question').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const type = link.dataset.type;
            questions.push(normalizeQuestion({ type, options: type === 'multiple_choice' ? ['', '', '', ''] : [], points: 1 }));
            render();
            markDirty();
            container.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'center' });
            container.lastElementChild.querySelector('[data-field="content"]').focus({ preventScroll: true });
        });
    });

    // ---------- Quét ảnh ----------
    document.querySelectorAll('input[name="scan_mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            const generate = radio.value === 'generate' && radio.checked;
            document.getElementById('question-count-group').classList.toggle('d-none', !generate);
            document.getElementById('mode-hint').textContent = generate
                ? 'Chụp trang sách giáo khoa / vở ghi. AI soạn câu hỏi ôn tập bám sát nội dung bài học.'
                : 'Chụp phiếu bài tập / đề kiểm tra. AI chép lại từng câu và tự giải để gợi ý đáp án.';
        });
    });

    // Nén ảnh: cạnh dài tối đa maxSide px, JPEG 85%
    function compressImage(file, maxSide = 1600) {
        return new Promise(function (resolve, reject) {
            const reader = new FileReader();
            reader.onerror = reject;
            reader.onload = function () {
                const img = new Image();
                img.onerror = reject;
                img.onload = function () {
                    const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL('image/jpeg', 0.85));
                };
                img.src = reader.result;
            };
            reader.readAsDataURL(file);
        });
    }

    function renderImages() {
        const box = document.getElementById('image-previews');
        box.innerHTML = images.map((src, k) => `
            <div class="image-thumb"><img src="${src}" alt="Ảnh ${k + 1}" data-preview-image="${k}" title="Bấm để xem lớn">
                <span class="badge bg-dark bg-opacity-75 thumb-index">${k + 1}</span>
                <button type="button" class="btn btn-danger btn-sm" data-remove-image="${k}" title="Xoá ảnh">&times;</button></div>`).join('');
        document.getElementById('scan-btn').disabled = images.length === 0;
    }

    document.getElementById('image-previews').addEventListener('click', function (e) {
        const remove = e.target.closest('[data-remove-image]');
        if (remove) {
            images.splice(+remove.dataset.removeImage, 1);
            renderImages();
            return;
        }
        const thumb = e.target.closest('[data-preview-image]');
        if (thumb) openPreview(+thumb.dataset.previewImage);
    });

    // ---------- Xem lại ảnh ----------
    const previewModalEl = document.getElementById('image-preview-modal');
    const previewModal = new bootstrap.Modal(previewModalEl);
    let previewIndex = 0;

    function showPreview() {
        document.getElementById('preview-image').src = images[previewIndex];
        document.getElementById('preview-counter').textContent = `${previewIndex + 1}/${images.length}`;
        document.getElementById('preview-prev').classList.toggle('d-none', images.length < 2);
        document.getElementById('preview-next').classList.toggle('d-none', images.length < 2);
    }

    function openPreview(index) {
        if (!images[index]) return;
        previewIndex = index;
        showPreview();
        previewModal.show();
    }

    function stepPreview(delta) {
        if (images.length < 2) return;
        previewIndex = (previewIndex + delta + images.length) % images.length;
        showPreview();
    }

    // Xoay 90° theo chiều kim đồng hồ (ảnh chụp điện thoại hay bị nằm ngang)
    function rotateImage(src) {
        return new Promise(function (resolve, reject) {
            const img = new Image();
            img.onerror = reject;
            img.onload = function () {
                const canvas = document.createElement('canvas');
                canvas.width = img.height;
                canvas.height = img.width;
                const ctx = canvas.getContext('2d');
                ctx.translate(canvas.width / 2, canvas.height / 2);
                ctx.rotate(Math.PI / 2);
                ctx.drawImage(img, -img.width / 2, -img.height / 2);
                resolve(canvas.toDataURL('image/jpeg', 0.9));
            };
            img.src = src;
        });
    }

    document.getElementById('preview-prev').addEventListener('click', () => stepPreview(-1));
    document.getElementById('preview-next').addEventListener('click', () => stepPreview(1));
    document.getElementById('preview-rotate').addEventListener('click', async function () {
        try {
            images[previewIndex] = await rotateImage(images[previewIndex]);
            showPreview();
            renderImages();
        } catch (err) { console.error(err); }
    });
    document.getElementById('preview-remove').addEventListener('click', function () {
        images.splice(previewIndex, 1);
        renderImages();
        if (images.length === 0) { previewModal.hide(); return; }
        previewIndex = Math.min(previewIndex, images.length - 1);
        showPreview();
    });
    previewModalEl.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') stepPreview(-1);
        if (e.key === 'ArrowRight') stepPreview(1);
    });

    // Dùng chung cho chọn file, dán (Ctrl+V) và kéo thả
    async function addImageFiles(files) {
        files = files.filter(f => f && f.type && f.type.startsWith('image/'));
        if (files.length === 0) return 0;
        if (images.length + files.length > MAX_IMAGES) {
            Swal.fire({ icon: 'info', text: `Chỉ quét tối đa ${MAX_IMAGES} ảnh mỗi lần.` });
        }
        let added = 0;
        for (const file of files.slice(0, Math.max(0, MAX_IMAGES - images.length))) {
            try { images.push(await compressImage(file)); added++; } catch (err) { console.error(err); }
        }
        renderImages();
        return added;
    }

    document.getElementById('scan-images').addEventListener('change', function (e) {
        const files = Array.from(e.target.files || []);
        e.target.value = '';
        addImageFiles(files);
    });

    // Dán ảnh từ clipboard (ảnh chụp màn hình, ảnh copy từ Zalo/Messenger/web). Dán chữ vẫn hoạt động bình thường.
    document.addEventListener('paste', async function (e) {
        const items = Array.from((e.clipboardData && e.clipboardData.items) || []);
        const files = items.filter(item => item.kind === 'file' && item.type.startsWith('image/')).map(item => item.getAsFile());
        if (files.length === 0) return;
        e.preventDefault();

        // Đang ở trong một câu hỏi -> gắn làm hình minh hoạ của câu đó
        const card = e.target && e.target.closest ? e.target.closest('.question-card') : null;
        if (card) {
            const i = +card.dataset.index;
            try {
                await setQuestionImage(i, await compressImage(files[0], FIGURE_MAX_SIDE));
                Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'success', title: `Đã gắn hình vào câu ${i + 1}` });
            } catch (err) { console.error(err); }
            return;
        }

        const added = await addImageFiles(files);
        if (added > 0) {
            openPreview(images.length - added);
            uploadZone.classList.add('is-active');
            setTimeout(() => uploadZone.classList.remove('is-active'), 600);
            Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'success', title: `Đã dán ${added} ảnh` });
        }
    });

    // Kéo thả ảnh vào khung tải lên
    const uploadZone = document.querySelector('.upload-zone');
    ['dragenter', 'dragover'].forEach(type => uploadZone.addEventListener(type, function (e) {
        e.preventDefault();
        uploadZone.classList.add('is-active');
    }));
    ['dragleave', 'drop'].forEach(type => uploadZone.addEventListener(type, function () {
        uploadZone.classList.remove('is-active');
    }));
    uploadZone.addEventListener('drop', function (e) {
        e.preventDefault();
        addImageFiles(Array.from((e.dataTransfer && e.dataTransfer.files) || []));
    });

    // Tiến trình quét: AI không báo tiến độ thật nên đổi bước theo thời gian ước lượng
    const STAGES = [
        { at: 0, step: 0, text: 'AI đang đọc đề...' },
        { at: 15, step: 1, text: 'AI đang giải từng câu...' },
        { at: 50, step: 2, text: 'AI đang kiểm tra lại đáp án...' },
        { at: 120, step: 2, text: 'Đề dài nên lâu hơn một chút, sắp xong...' },
    ];
    let scanXhr = null;
    let scanTimer = null;

    function setScanning(on) {
        document.getElementById('scan-btn').classList.toggle('d-none', on);
        document.getElementById('scan-progress').classList.toggle('d-none', !on);
        document.querySelector('#empty-state .empty-idle').classList.toggle('d-none', on);
        document.querySelector('#empty-state .empty-scanning').classList.toggle('d-none', !on);
        document.querySelector('.upload-zone').classList.toggle('pe-none', on);
        clearInterval(scanTimer);
        if (!on) return;
        const started = Date.now();
        const tick = function () {
            const sec = Math.floor((Date.now() - started) / 1000);
            const stage = STAGES.filter(st => sec >= st.at).pop();
            document.getElementById('scan-stage').textContent = stage.text;
            document.getElementById('scan-elapsed').textContent = sec < 60 ? `${sec} giây` : `${Math.floor(sec / 60)} phút ${sec % 60} giây`;
            document.querySelectorAll('.scan-steps li').forEach(function (li) {
                const k = +li.dataset.step;
                li.classList.toggle('is-done', k < stage.step);
                li.classList.toggle('is-active', k === stage.step);
            });
        };
        tick();
        scanTimer = setInterval(tick, 1000);
    }

    document.getElementById('scan-cancel').addEventListener('click', function () {
        if (scanXhr) scanXhr.abort();
    });

    document.getElementById('scan-btn').addEventListener('click', function () {
        const mode = document.querySelector('input[name="scan_mode"]:checked').value;
        const sentImages = images.slice();

        setScanning(true);
        scanXhr = $.ajax({
            global: false, // không bật màn chờ toàn trang: tiến trình hiện ngay trong khung quét
            url: SCAN_URL,
            method: 'POST',
            contentType: 'application/json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: JSON.stringify({
                class_id: CLASS_ID,
                images: images,
                mode: mode,
                subject_id: document.getElementById('subject_id').value || null,
                question_count: +document.getElementById('question_count').value,
            }),
            timeout: 330000, // model suy luận có thể mất 1-4 phút
        }).always(function () {
            scanXhr = null;
            setScanning(false);
        }).done(async function (res) {
            const offset = sources.length;
            const incoming = (res.data.questions || []).map(q => normalizeQuestion(q, offset));

            if (questions.length > 0) {
                const choice = await Swal.fire({
                    icon: 'question',
                    text: `AI đọc được ${incoming.length} câu. Thêm vào cuối hay thay thế ${questions.length} câu hiện có?`,
                    showDenyButton: true, showCancelButton: true,
                    confirmButtonText: 'Thêm vào cuối', denyButtonText: 'Thay thế', cancelButtonText: 'Huỷ',
                });
                if (choice.isConfirmed) questions = questions.concat(incoming);
                else if (choice.isDenied) questions = incoming;
                else return;
            } else {
                questions = incoming;
            }

            const title = document.getElementById('title');
            if (!title.value.trim() && res.data.title) title.value = res.data.title;

            // Tự cắt hình minh hoạ theo vùng AI chỉ ra
            sources = sources.concat(sentImages);
            await Promise.all(incoming.filter(q => q._source && sources[q._source.src]).map(async function (q) {
                try {
                    q.image = await cropRegion(sources[q._source.src], q._source.box);
                    q._autoFigure = true;
                } catch (err) { console.error(err); }
            }));

            render();
            markDirty();
            images = [];
            renderImages();

            const uncertain = incoming.filter(q => q.uncertain).length;
            const figures = incoming.filter(q => q._autoFigure).length;
            const notes = [];
            if (uncertain) notes.push(`${uncertain} câu AI chưa chắc (viền vàng)`);
            if (figures) notes.push(`${figures} câu có hình AI tự cắt`);
            Swal.fire({
                icon: 'success',
                title: `Đã tạo ${incoming.length} câu hỏi`,
                text: notes.length ? `Có ${notes.join(' và ')}. Thầy cô kiểm tra kỹ các câu này nhé.` : 'Thầy cô kiểm tra lại đáp án trước khi đăng nhé.',
            });
        }).fail(function (xhr, textStatus) {
            if (textStatus === 'abort') {
                Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'info', title: 'Đã huỷ quét. Ảnh vẫn được giữ lại.' });
                return;
            }
            let message = 'Không kết nối được tới AI. Vui lòng thử lại.';
            if (xhr.responseJSON) {
                message = xhr.responseJSON.message || message;
                if (xhr.responseJSON.errors) message = Object.values(xhr.responseJSON.errors)[0][0];
            } else if (xhr.status === 429) {
                message = 'Bạn quét quá nhiều lần, vui lòng đợi một phút.';
            } else if (textStatus === 'timeout') {
                message = 'AI phản hồi quá lâu. Thử chia đề thành ít ảnh hơn rồi quét lại.';
            }
            Swal.fire({ icon: 'error', text: message });
        });
    });

    // ---------- Hình minh hoạ câu hỏi ----------
    const FIGURE_MAX_SIDE = 1200;
    let figureTarget = null;

    function loadImage(src) {
        return new Promise(function (resolve, reject) {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = src;
        });
    }

    // Cắt vùng box (thang 0-1000) từ ảnh nguồn, chừa lề 2% để không mất nét viền / nhãn hình
    async function cropRegion(src, box, pad = 20) {
        const img = await loadImage(src);
        const x1 = Math.max(0, box[0] - pad) / 1000 * img.width;
        const y1 = Math.max(0, box[1] - pad) / 1000 * img.height;
        const x2 = Math.min(1000, box[2] + pad) / 1000 * img.width;
        const y2 = Math.min(1000, box[3] + pad) / 1000 * img.height;
        const w = x2 - x1, h = y2 - y1;
        const scale = Math.min(1, FIGURE_MAX_SIDE / Math.max(w, h));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(w * scale);
        canvas.height = Math.round(h * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, x1, y1, w, h, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.85);
    }

    async function setQuestionImage(i, dataUrl) {
        questions[i].image = dataUrl;
        questions[i]._autoFigure = false;
        markDirty();
        rerenderCard(i);
    }

    document.getElementById('question-image-input').addEventListener('change', async function (e) {
        const file = (e.target.files || [])[0];
        e.target.value = '';
        if (!file || figureTarget === null || !file.type.startsWith('image/')) return;
        try { await setQuestionImage(figureTarget, await compressImage(file, FIGURE_MAX_SIDE)); } catch (err) { console.error(err); }
    });

    // Khung cắt: ảnh đề đã quét (hoặc chính hình hiện tại nếu đang sửa bài cũ)
    const cropModalEl = document.getElementById('crop-modal');
    const cropModal = new bootstrap.Modal(cropModalEl);
    const cropImage = document.getElementById('crop-image');
    let cropper = null;
    let crop = { question: null, list: [], index: 0, box: null };

    function openCrop(i) {
        const q = questions[i];
        const list = sources.length ? sources : (q.image ? [q.image] : []);
        if (list.length === 0) {
            figureTarget = i;
            document.getElementById('question-image-input').click();
            return;
        }
        const useSource = sources.length && q._source && sources[q._source.src];
        crop = { question: i, list, index: useSource ? q._source.src : 0, box: useSource ? q._source.box : null };
        document.getElementById('crop-title').textContent = `câu ${i + 1}`;
        document.getElementById('crop-sources').innerHTML = list.length > 1
            ? list.map((src, k) => `<img src="${esc(src)}" class="crop-source" data-crop-source="${k}" alt="Ảnh đề ${k + 1}">`).join('')
            : '';
        cropModal.show();
    }

    function startCropper() {
        if (cropper) { cropper.destroy(); cropper = null; }
        document.querySelectorAll('[data-crop-source]').forEach(el => el.classList.toggle('active', +el.dataset.cropSource === crop.index));
        cropImage.onload = function () {
            const box = crop.box;
            cropper = new Cropper(cropImage, {
                viewMode: 1,
                autoCropArea: 0.6,
                background: false,
                zoomable: false,
                ready() {
                    if (!box) return;
                    const d = cropper.getImageData();
                    cropper.setData({
                        x: box[0] / 1000 * d.naturalWidth,
                        y: box[1] / 1000 * d.naturalHeight,
                        width: (box[2] - box[0]) / 1000 * d.naturalWidth,
                        height: (box[3] - box[1]) / 1000 * d.naturalHeight,
                    });
                },
            });
        };
        cropImage.src = crop.list[crop.index];
    }

    cropModalEl.addEventListener('shown.bs.modal', startCropper);
    cropModalEl.addEventListener('hidden.bs.modal', function () {
        if (cropper) { cropper.destroy(); cropper = null; }
        cropImage.onload = null;
        cropImage.src = '';
    });
    document.getElementById('crop-sources').addEventListener('click', function (e) {
        const thumb = e.target.closest('[data-crop-source]');
        if (!thumb) return;
        crop.index = +thumb.dataset.cropSource;
        crop.box = null;
        startCropper();
    });
    document.getElementById('crop-confirm').addEventListener('click', function () {
        if (!cropper) return;
        const canvas = cropper.getCroppedCanvas({ maxWidth: FIGURE_MAX_SIDE, maxHeight: FIGURE_MAX_SIDE, fillColor: '#fff' });
        if (!canvas) return;
        const q = questions[crop.question];
        if (sources.length) {
            const d = cropper.getData();
            const n = cropper.getImageData();
            q._source = { src: crop.index, box: [
                Math.round(d.x / n.naturalWidth * 1000), Math.round(d.y / n.naturalHeight * 1000),
                Math.round((d.x + d.width) / n.naturalWidth * 1000), Math.round((d.y + d.height) / n.naturalHeight * 1000),
            ] };
        }
        cropModal.hide();
        setQuestionImage(crop.question, canvas.toDataURL('image/jpeg', 0.85));
    });

    // ---------- Gửi form ----------
    document.getElementById('exercise-form').addEventListener('submit', function (e) {
        const form = this;
        const publishing = e.submitter && e.submitter.value === 'published';

        if (questions.length === 0) {
            e.preventDefault();
            Swal.fire({ icon: 'warning', text: 'Bài tập cần ít nhất một câu hỏi.' });
            return;
        }

        const missing = questions.findIndex(isMissingAnswer);
        if (missing !== -1) {
            e.preventDefault();
            const count = questions.filter(isMissingAnswer).length;
            Swal.fire({ icon: 'warning', text: count > 1 ? `Còn ${count} câu chưa có đáp án (viền đỏ), bắt đầu từ câu ${missing + 1}.` : `Câu ${missing + 1} chưa có đáp án.` })
                .then(() => scrollToCard(missing));
            return;
        }

        document.getElementById('questions_json').value = JSON.stringify(
            questions.map(({ _uid, uncertain, _source, _autoFigure, ...q }) => q)
        );

        const uncertain = questions.filter(q => q.uncertain).length;
        if (publishing && uncertain > 0 && !form.dataset.confirmed) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                text: `Còn ${uncertain} câu AI chưa chắc chưa được kiểm tra. Vẫn đăng cho học sinh?`,
                showCancelButton: true, confirmButtonText: 'Vẫn đăng', cancelButtonText: 'Kiểm tra lại',
            }).then(function (r) {
                if (!r.isConfirmed) return;
                form.dataset.confirmed = '1';
                const status = document.createElement('input');
                status.type = 'hidden'; status.name = 'status'; status.value = 'published';
                form.appendChild(status);
                dirty = false;
                lockSubmit(e.submitter);
                form.submit();
            });
            return;
        }

        if (!e.defaultPrevented) {
            dirty = false;
            // Khoá sau khi trình duyệt đã lấy dữ liệu form (kể cả giá trị status của nút bấm)
            setTimeout(() => lockSubmit(e.submitter), 0);
        }
    });

    function lockSubmit(submitter) {
        document.querySelectorAll('#exercise-form [type="submit"]').forEach(b => b.disabled = true);
        if (submitter) submitter.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1"></span>');
    }

    render();
    // Quay lại sau lỗi kiểm tra: dữ liệu trên trang vẫn chưa được lưu
    @if(old('questions_json')) markDirty(); @endif
})();
</script>
@endpush
