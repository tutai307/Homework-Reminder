<div class="exercise-header card shadow-sm mb-3">
    <div class="card-body">
        <div class="small text-muted mb-1">
            <a href="{{ route('public.class.portal', $code) }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Lớp {{ $class->name }}</a>
        </div>
        <h1 class="h4 fw-bold mb-1">{{ $exercise->title }}</h1>
        <div class="text-muted small">
            {{ $exercise->subject?->name ?? 'Bài tập' }}
            · {{ $exercise->questions->count() }} câu
            @if($exercise->due_date)
                · Hạn nộp: <strong>{{ $exercise->due_date->format('d/m/Y') }}</strong>
            @endif
        </div>
        @if($student)
            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top">
                <span>
                    <i class="bi bi-person-circle me-1 text-primary"></i>{{ $student->name }}
                    <span class="d-block small text-muted">
                        @if($student->previous_login_at)
                            Lần trước vào: {{ $student->previous_login_at->format('H:i d/m/Y') }}
                            <span class="text-nowrap">· Không phải em? Báo thầy cô ngay.</span>
                        @else
                            Lần đầu em vào hệ thống.
                        @endif
                    </span>
                </span>
                <form method="POST" action="{{ route('public.exercise.forget', [$code, $exercise]) }}">
                    @csrf
                    <button class="btn btn-sm btn-link text-muted p-0">Không phải em?</button>
                </form>
            </div>
        @endif
    </div>
</div>
