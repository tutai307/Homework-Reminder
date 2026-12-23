@extends('layouts.app')

@section('title', 'Học sinh lớp ' . $class->name)

@section('content')
<div class="page-header no-print">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h1 class="page-title mb-0">
                <i class="bi bi-person-vcard me-2 text-primary"></i>Học sinh lớp {{ $class->name }}
            </h1>
            <p class="text-muted mb-0 mt-2">
                Mỗi học sinh có một <strong>mã 6 số</strong>. Lần đầu vào, học sinh tự đặt <strong>PIN 4 số</strong>, nên lộ phiếu mã sau đó cũng không bị dùng trộm.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('teacher.exercises.index', ['class_id' => $class->id]) }}" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left me-1"></i>Bài tập trực tuyến
            </a>
            @if($students->isNotEmpty())
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i>In phiếu mã
                </button>
            @endif
        </div>
    </div>
</div>

<div class="row g-4 no-print">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <i class="bi bi-person-plus me-2"></i>Thêm học sinh
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('teacher.students.store') }}">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $class->id }}">
                    <label class="form-label" for="names">Mỗi dòng một học sinh (có thể dán cột tên từ Excel):</label>
                    <textarea id="names" name="names" rows="10" class="form-control @error('names') is-invalid @enderror"
                              placeholder="Nguyễn Văn An&#10;Trần Thị Bình&#10;Lê Hoàng Cường">{{ old('names') }}</textarea>
                    @error('names')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Số thứ tự đầu dòng sẽ được bỏ qua. Tên đã có trong lớp sẽ không thêm lại.</div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">
                        <i class="bi bi-plus-lg me-1"></i>Thêm và tạo mã
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-list-ol me-2"></i>Danh sách ({{ $students->count() }})</span>
            </div>
            <div class="card-body p-0">
                @if($students->isEmpty())
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-people fs-1 d-block mb-2"></i>
                        Chưa có học sinh. Dán danh sách lớp ở khung bên trái để bắt đầu.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 60px">#</th>
                                    <th>Họ tên</th>
                                    <th style="width: 120px">Mã làm bài</th>
                                    <th style="width: 120px">PIN</th>
                                    <th style="width: 130px">Lần vào gần nhất</th>
                                    <th class="text-end" style="width: 170px">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($students as $student)
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('teacher.students.update', $student) }}" class="d-flex gap-2 rename-form">
                                                @csrf @method('PUT')
                                                <input type="text" name="name" value="{{ $student->name }}" class="form-control form-control-sm border-0 bg-transparent px-0" maxlength="100" required>
                                                <button class="btn btn-sm btn-success d-none" title="Lưu tên"><i class="bi bi-check-lg"></i></button>
                                            </form>
                                        </td>
                                        <td><code class="fs-6">{{ $student->access_code }}</code></td>
                                        <td>
                                            @if($student->hasPin())
                                                <span class="badge bg-success-subtle text-success"><i class="bi bi-shield-check me-1"></i>Đã đặt</span>
                                            @else
                                                <span class="badge bg-light text-muted border">Chưa đặt</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">{{ $student->last_login_at?->format('H:i d/m') ?? '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            @if($student->hasPin())
                                                <form method="POST" action="{{ route('teacher.students.reset-pin', $student) }}" class="d-inline confirm-form"
                                                      data-confirm="Đặt lại PIN cho {{ $student->name }}? Lần vào sau em dùng mã học sinh và tự đặt PIN mới.">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-warning" title="Đặt lại PIN (học sinh quên PIN)"><i class="bi bi-shield-lock"></i></button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('teacher.students.reset-code', $student) }}" class="d-inline confirm-form"
                                                  data-confirm="Cấp mã mới cho {{ $student->name }}? Mã cũ sẽ không dùng được nữa.">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary" title="Cấp mã mới"><i class="bi bi-arrow-repeat"></i></button>
                                            </form>
                                            <form method="POST" action="{{ route('teacher.students.destroy', $student) }}" class="d-inline confirm-form"
                                                  data-confirm="Xoá {{ $student->name }} khỏi lớp? Các bài đã nộp của học sinh này cũng bị xoá.">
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
    </div>
</div>

{{-- Phiếu mã để cắt và phát cho học sinh (chỉ hiện khi in) --}}
<div class="print-only">
    <div class="slip-grid">
        @foreach($students as $student)
            <div class="slip">
                <div class="small">Lớp {{ $class->name }} · Bài tập trực tuyến</div>
                <div class="fw-bold fs-5 my-1">{{ $student->name }}</div>
                <div>Mã của em: <span class="code">{{ $student->access_code }}</span></div>
                <div class="small mt-1">Vào: {{ $portalUrl }}</div>
                <div class="small fst-italic">Lần đầu vào, em tự đặt PIN 4 số và giữ bí mật PIN đó.</div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('styles')
<style>
    .print-only { display: none; }
    @media print {
        nav, .no-print, footer { display: none !important; }
        .print-only { display: block; }
        body { background: #fff !important; }
        .slip-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; }
        .slip { border: 1px dashed #999; padding: 10px 14px; break-inside: avoid; }
        .slip .code { font-family: monospace; font-size: 1.4rem; font-weight: bold; letter-spacing: 3px; }
    }
</style>
@endpush

@push('scripts')
<script>
    document.querySelectorAll('.rename-form').forEach(function (form) {
        const input = form.querySelector('input[name="name"]');
        const button = form.querySelector('button');
        const original = input.value;
        input.addEventListener('input', function () {
            button.classList.toggle('d-none', input.value.trim() === original);
        });
    });

    document.querySelectorAll('.confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed) return;
            e.preventDefault();
            Swal.fire({
                text: form.dataset.confirm,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Đồng ý',
                cancelButtonText: 'Huỷ',
            }).then(function (r) {
                if (r.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); }
            });
        });
    });
</script>
@endpush
