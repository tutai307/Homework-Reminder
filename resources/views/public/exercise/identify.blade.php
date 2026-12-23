@extends('layouts.app')

@section('title', $exercise->title . ' - Lớp ' . $class->name)
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto" style="max-width: 480px">
    @include('public.exercise._header')

    <div class="card shadow-sm">
        <div class="card-body p-4 text-center">
            @if($step === 'code')
                <div class="icon-circle-lg bg-primary bg-opacity-10 text-primary mx-auto mb-3"><i class="bi bi-key fs-3"></i></div>
                <h2 class="h5 fw-bold">Nhập mã học sinh</h2>
                <p class="text-muted small">Mã gồm 6 chữ số, thầy cô đã phát cho em.</p>

                <form method="POST" action="{{ route('public.exercise.identify', [$code, $exercise]) }}" class="step-form">
                    @csrf
                    <input type="text" name="access_code" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="10" autofocus data-digits
                           class="form-control form-control-lg text-center code-input @error('access_code') is-invalid @enderror"
                           value="{{ old('access_code') }}" placeholder="••••••">
                    @error('access_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">Tiếp tục<i class="bi bi-arrow-right ms-1"></i></button>
                </form>
            @else
                <div class="icon-circle-lg bg-success bg-opacity-10 text-success mx-auto mb-3"><i class="bi bi-shield-lock fs-3"></i></div>
                <h2 class="h5 fw-bold mb-1">Chào {{ $pendingStudent->name }}</h2>

                @if($step === 'set_pin')
                    <p class="text-muted small">
                        Lần đầu vào, em hãy <strong>tự đặt mã PIN 4 số</strong> chỉ mình em biết.
                        Từ lần sau cần cả mã học sinh và PIN, nên bạn khác biết mã của em cũng không vào được.
                    </p>
                @else
                    <p class="text-muted small">Nhập mã PIN 4 số em đã tự đặt.</p>
                @endif

                <form method="POST" action="{{ route('public.exercise.pin', [$code, $exercise]) }}" class="step-form" @if($step === 'enter_pin') data-autosubmit @endif>
                    @csrf
                    <div class="position-relative">
                        <input type="password" name="pin" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="4" autofocus data-digits data-pin
                               class="form-control form-control-lg text-center code-input @error('pin') is-invalid @enderror"
                               placeholder="{{ $step === 'set_pin' ? 'PIN mới' : 'PIN' }}">
                        <button type="button" class="btn btn-link text-muted pin-toggle" id="pin-toggle" aria-label="Hiện mã PIN"><i class="bi bi-eye"></i></button>
                    </div>
                    @if($step === 'set_pin')
                        <input type="password" name="pin_confirmation" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="4" data-digits data-pin
                               class="form-control form-control-lg text-center code-input mt-2" placeholder="Nhập lại PIN">
                    @endif
                    @error('pin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if($step === 'enter_pin')<div class="form-text">Gõ đủ 4 số là tự vào bài.</div>@endif
                    <button type="submit" class="btn btn-success btn-lg w-100 mt-3">
                        {{ $step === 'set_pin' ? 'Đặt PIN và bắt đầu' : 'Vào làm bài' }}
                    </button>
                </form>

                @if($step === 'set_pin')
                    <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Không dùng PIN dễ đoán như 1234, 0000 hay ngày sinh.</p>
                @else
                    <p class="small text-muted mt-3 mb-0">
                        Quên PIN, hoặc <strong>em chưa từng đặt PIN</strong> mà vẫn bị hỏi?
                        Có thể bạn khác đã dùng mã của em. Báo thầy cô để đặt lại nhé.
                    </p>
                @endif

                <form method="POST" action="{{ route('public.exercise.forget', [$code, $exercise]) }}" class="mt-2">
                    @csrf
                    <button class="btn btn-link btn-sm text-muted">Không phải em? Nhập mã khác</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .code-input { letter-spacing: .5rem; font-family: monospace; font-size: 1.75rem; }
    .pin-toggle { position: absolute; right: 4px; top: 50%; transform: translateY(-50%); }
</style>
@endpush

@push('scripts')
<script>
(function () {
    // Chỉ cho gõ số (bàn phím máy tính vẫn gõ được chữ)
    document.querySelectorAll('[data-digits]').forEach(function (input) {
        input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, ''); });
    });

    const toggle = document.getElementById('pin-toggle');
    if (toggle) toggle.addEventListener('click', function () {
        const show = toggle.querySelector('i').classList.contains('bi-eye');
        document.querySelectorAll('[data-pin]').forEach(el => el.type = show ? 'text' : 'password');
        toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        toggle.setAttribute('aria-label', show ? 'Ẩn mã PIN' : 'Hiện mã PIN');
    });

    document.querySelectorAll('.step-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.sent) { e.preventDefault(); return; }
            form.dataset.sent = '1';
            const btn = form.querySelector('[type="submit"]');
            btn.disabled = true;
            btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2"></span>');
        });
        // Nhập PIN đã có: đủ 4 số thì tự gửi
        if (form.hasAttribute('data-autosubmit')) {
            const pin = form.querySelector('[name="pin"]');
            pin.addEventListener('input', function () { if (pin.value.length === 4) form.requestSubmit(); });
        }
    });
})();
</script>
@endpush
