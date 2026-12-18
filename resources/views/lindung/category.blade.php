<x-lindung.page :title="$category->name">
    <x-lindung.form-hero :title="$category->name" :lead="(string) $category->summary" :form="$form" :agency="$agency" :crumb="$category->name" :icon="$category->icon ?: 'shield'" />

    <x-site.feature-section id="tentang" tone="raised" :eyebrow="__('lindung.category.about_eyebrow')" :title="__('lindung.category.about_title', ['category' => $category->name])">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            <p class="text-lg text-pretty">{{ $category->description }}</p>

            <div class="rounded-2xl border border-gold-300/70 bg-ivory p-5">
                <h3 class="font-semibold">{{ __('lindung.category.consider_title') }}</h3>
                <ul class="mt-3 flex flex-col gap-2 text-sm text-ink-muted">
                    @foreach (['cover', 'exclusions', 'waiting', 'contribution', 'nominee'] as $point)
                        <li class="flex items-start gap-2"><x-nav-icon name="check" class="mt-0.5 size-4 shrink-0 text-gold-600" /><span>{{ __('lindung.category.consider.'.$point) }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </x-site.feature-section>

    <x-site.feature-section id="produk" :eyebrow="__('lindung.products.eyebrow')" :title="__('lindung.products.title')">
        @if ($products->isEmpty())
            <p class="mx-auto max-w-2xl rounded-2xl border border-line bg-surface-raised p-6 text-center text-sm text-ink-muted">{{ __('lindung.products.none') }}</p>
        @else
            <div class="mx-auto grid max-w-5xl gap-6 md:grid-cols-2">
                @foreach ($products as $product)
                    <article class="flex min-w-0 flex-col gap-3 rounded-3xl border border-line bg-surface-raised p-6 break-words">
                        <div>
                            <h3 class="font-display text-xl font-semibold">{{ $product->name }}</h3>
                            <p class="text-xs text-ink-muted">{{ $product->operator_name }}</p>
                        </div>
                        @if ($product->description)
                            <p class="text-sm">{{ $product->description }}</p>
                        @endif
                        @foreach (['benefits', 'exclusions', 'eligibility'] as $list)
                            @if (filled($product->{$list}))
                                <div>
                                    <p class="text-xs font-semibold tracking-wide text-gold-600 uppercase">{{ __('lindung.products.'.$list) }}</p>
                                    <ul class="mt-1 list-disc pl-5 text-sm text-ink-muted">
                                        @foreach ($product->{$list} as $line)
                                            <li>{{ $line }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                        @if ($product->contribution_information)
                            <p class="text-sm text-ink-muted">{{ $product->contribution_information }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
            <p class="mx-auto mt-6 max-w-3xl text-center text-xs text-ink-muted">{{ __('lindung.products.disclaimer') }}</p>
        @endif
    </x-site.feature-section>

    <x-lindung.faq :faqs="$faqs" />

    <x-site.feature-cta :title="__('lindung.category.closing_title', ['category' => $category->name])" :body="__('lindung.closing.body')">
        <x-site.button href="#konsultasi">{{ __('lindung.hero.cta') }}</x-site.button>
    </x-site.feature-cta>

    @if ($others->isNotEmpty())
        <x-site.feature-section tone="deep" :eyebrow="__('lindung.categories.eyebrow')" :title="__('lindung.category.others_title')">
            <x-lindung.category-grid :categories="$others" />
        </x-site.feature-section>
    @endif
</x-lindung.page>
