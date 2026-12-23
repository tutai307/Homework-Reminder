{{-- Hiển thị công thức LaTeX ($...$) bằng KaTeX. Gọi window.renderMath(element) sau khi chèn nội dung động. --}}
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
<style>
    .math-content { white-space: pre-wrap; word-break: break-word; }
    .math-content .katex { font-size: 1.05em; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
<script>
    window.renderMath = function (element) {
        if (!element || typeof renderMathInElement !== 'function') return;
        renderMathInElement(element, {
            delimiters: [
                { left: '$$', right: '$$', display: true },
                { left: '$', right: '$', display: false },
                { left: '\\(', right: '\\)', display: false },
            ],
            throwOnError: false,
        });
    };
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.math-content').forEach(function (el) { window.renderMath(el); });
    });
</script>
@endpush
