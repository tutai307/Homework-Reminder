@extends('layouts.app')

@section('title', 'Bài tập trực tuyến - ' . $class->name)

@php
    $slug = $class->ensurePublicShareSlug();
    $statusClasses = ['draft' => 'secondary', 'published' => 'success', 'closed' => 'dark'];
@endphp

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="page-title mb-0">
                <i class="bi bi-ui-checks me-2 text-primary"></i>Bài tập trực tuyến · {{ $class->name }}
            </h1>
            <p class="text-muted mb-0 mt-2">Chụp đề hoặc trang sách, AI chuyển thành bài làm trên điện thoại và chấm điểm tự động.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('teacher.students.index', ['class_id' => $class->id]) }}" class="btn btn-outline-primary">
                <i class="bi bi-person-vcard me-1"></i>Học sinh ({{ $studentCount }})
            </a>
            <a href="{{ route('teacher.exercises.create', ['class_id' => $class->id]) }}" class="btn btn-primary">
                <i class="bi bi-camera me-1"></i>Quét đề tạo bài mới
            </a>
        </div>
    </div>
</div>

@if($studentCount === 0)
    <div class="alert alert-warning d-flex align-items-center">
        <i class="bi bi-exclamation-triangle me-2 fs-5"></i>
        <div>
            Lớp chưa có danh sách học sinh nên học sinh chưa làm bài được.
            <a href="{{ route('teacher.students.index', ['class_id' => $class->id]) }}" class="alert-link">Thêm danh sách học sinh</a>.
        </div>
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-body p-0">
        @if($exercises->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-camera fs-1 d-block mb-2"></i>
                <p class="mb-3">Chưa có bài tập trực tuyến nào.</p>
                <a href="{{ route('teacher.exercises.create', ['class_id' => $class->id]) }}" class="btn btn-primary">
                    <i class="bi bi-camera me-1"></i>Quét đề đầu tiên
                </a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bài tập</th>
                            <th>Hạn nộp</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Đã nộp</th>
                            <th class="text-center">Điểm TB</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($exercises as $exercise)
                            @php
                                $avg = ($exercise->submissions_avg_max_score ?? 0) > 0
                                    ? round($exercise->submissions_avg_score / $exercise->submissions_avg_max_score * 10, 1)
                                    : null;
                                $link = route('public.exercise.show', [$slug, $exercise]);
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $exercise->title }}</div>
                                    <small class="text-muted">
                                        {{ $exercise->subject?->name ?? 'Không rõ môn' }} · {{ $exercise->questions_count }} câu
                                    </small>
                                </td>
                                <td>{{ $exercise->due_date?->format('d/m/Y') ?? '—' }}</td>
                                <td>
                                    <span class="badge bg-{{ $statusClasses[$exercise->status] ?? 'secondary' }}">
                                        {{ \App\Models\Exercise::STATUS_LABELS[$exercise->status] ?? $exercise->status }}
                                    </span>
                                </td>
                                <td class="text-center">{{ $exercise->submissions_count }}/{{ $studentCount }}</td>
                                <td class="text-center">{{ $avg !== null ? $avg : '—' }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('teacher.exercises.results', $exercise) }}" class="btn btn-sm btn-primary" title="Kết quả">
                                        <i class="bi bi-bar-chart"></i>
                                    </a>
                                    @if($exercise->status !== 'draft')
                                        <button type="button" class="btn btn-sm btn-outline-success copy-link" data-link="{{ $link }}" title="Sao chép link cho học sinh">
                                            <i class="bi bi-link-45deg"></i>
                                        </button>
                                    @endif
                                    <a href="{{ route('teacher.exercises.edit', $exercise) }}" class="btn btn-sm btn-outline-secondary" title="Sửa">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="{{ route('teacher.exercises.status', $exercise) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        @if($exercise->status === 'published')
                                            <input type="hidden" name="status" value="closed">
                                            <button class="btn btn-sm btn-outline-dark" title="Đóng, không nhận bài nữa"><i class="bi bi-lock"></i></button>
                                        @else
                                            <input type="hidden" name="status" value="published">
                                            <button class="btn btn-sm btn-outline-success" title="Mở cho học sinh làm"><i class="bi bi-send"></i></button>
                                        @endif
                                    </form>
                                    <form method="POST" action="{{ route('teacher.exercises.destroy', $exercise) }}" class="d-inline confirm-form"
                                          data-confirm="Xoá bài tập này và toàn bộ bài nộp?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.copy-link').forEach(function (btn) {
        btn.addEventListener('click', function () {
            navigator.clipboard.writeText(btn.dataset.link).then(function () {
                Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'success', title: 'Đã sao chép link' });
            });
        });
    });
    document.querySelectorAll('.confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed) return;
            e.preventDefault();
            Swal.fire({ text: form.dataset.confirm, icon: 'warning', showCancelButton: true, confirmButtonText: 'Xoá', cancelButtonText: 'Huỷ', confirmButtonColor: '#dc3545' })
                .then(function (r) { if (r.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); } });
        });
    });
</script>
@endpush
