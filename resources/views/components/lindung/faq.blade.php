@props(['faqs'])

<x-site.feature-section id="soalan-lazim" :eyebrow="__('lindung.faq.eyebrow')" :title="__('lindung.faq.title')">
    <div class="mx-auto flex max-w-3xl flex-col gap-3">
        @foreach ($faqs as $faq)
            <details class="group rounded-2xl border border-line bg-surface-raised p-5 open:shadow-sm">
                <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-semibold">
                    <span class="min-w-0">{{ $faq['question'] }}</span>
                    <span class="text-gold-600 transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-3 text-sm text-ink-muted">{{ $faq['answer'] }}</p>
            </details>
        @endforeach
    </div>
</x-site.feature-section>
