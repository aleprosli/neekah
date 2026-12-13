@props(['categories'])

<div class="mx-auto grid max-w-6xl gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($categories as $category)
        <a href="{{ route('lindung.categories.show', $category) }}" class="group flex min-w-0 flex-col gap-3 rounded-3xl border border-line bg-surface-raised p-6 transition hover:border-brand-300 hover:shadow-md">
            <span class="flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                <x-nav-icon :name="$category->icon ?: 'shield'" class="size-6" />
            </span>
            <span class="font-display text-xl font-semibold">{{ $category->name }}</span>
            <span class="text-sm text-ink-muted">{{ $category->summary }}</span>
            <span class="mt-auto text-sm font-semibold text-brand-700 group-hover:underline">{{ __('lindung.categories.cta', ['category' => $category->name]) }} →</span>
        </a>
    @endforeach
</div>
