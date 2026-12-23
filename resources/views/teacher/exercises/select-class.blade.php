@extends('layouts.app')

@section('title', $title)

@section('content')
<div class="page-header">
    <h1 class="page-title mb-0">
        <i class="bi bi-ui-checks me-2 text-primary"></i>{{ $title }}
    </h1>
    <p class="text-muted mb-0 mt-2">Chọn lớp để tiếp tục.</p>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
    @foreach($classes as $class)
        <div class="col">
            <a href="{{ route($targetRoute, ['class_id' => $class->id]) }}" class="card h-100 shadow-sm text-decoration-none text-reset">
                <div class="card-body p-4 d-flex align-items-center">
                    <div class="icon-circle bg-primary bg-opacity-10 text-primary me-3">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold">{{ $class->name }}</h5>
                        <small class="text-muted">Năm học: {{ $class->school_year }}</small>
                    </div>
                    <i class="bi bi-arrow-right ms-auto text-primary"></i>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection
