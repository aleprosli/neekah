@props(['title', 'heading' => null, 'subheading' => null])

@php
    $user = auth()->user();
    $repliedEnquiries = $user->enquiries()->where('status', \App\Enums\EnquiryStatus::Replied)->count();
    $wedding = $user->weddings()->latest('event_date')->first();
    $outstandingTasks = $wedding?->tasks()->outstanding()->whereNotNull('due_date')->whereDate('due_date', '<=', today())->count();
    $item = fn (string $label, string $icon, string $route, string|array $pattern, ?int $badge = null): array => [
        'label' => $label, 'icon' => $icon, 'href' => route($route), 'active' => App\Support\Locales::routeIs($pattern), 'badge' => $badge ?: null,
    ];
    // A couple without a wedding sees no sidebar at all, only the page that
    // asks for one: every planning tool needs the date, and an empty menu of
    // them was where new couples got lost (owner, 2 Oct 2026).
    $nav = ! $wedding ? [] : [
        ['label' => null, 'items' => [
            $item(__('pages.sidebar_couple.majlis_saya'), 'rings', 'dashboard', ['dashboard', 'weddings.*']),
        ]],
        ['label' => __('pages.sidebar_couple.perancangan'), 'items' => [
            $item(__('pages.sidebar_couple.checklist'), 'check', 'checklist.index', 'checklist.*', $outstandingTasks),
            $item(__('pages.sidebar_couple.timeline'), 'calendar', 'timeline.index', 'timeline.*'),
            $item(__('pages.sidebar_couple.bajet'), 'wallet', 'budget.index', 'budget.*'),
            $item(__('pages.sidebar_couple.playlist'), 'music', 'playlist.index', 'playlist.*'),
        ]],
        ['label' => __('pages.sidebar_couple.tetamu'), 'items' => [
            $item(__('pages.sidebar_couple.senarai_tetamu'), 'users', 'guests.index', 'guests.*'),
            // The two Neekah products a couple shows off: marked so they are found.
            [...$item(__('pages.sidebar_couple.kad_jemputan'), 'mail', 'site.edit', 'site.*'), 'tag' => __('pages.sidebar_couple.premium')],
            [...$item(__('pages.sidebar_couple.kamera'), 'camera', 'camera.index', 'camera.*'), 'tag' => __('pages.sidebar_couple.premium')],
        ]],
        ['label' => __('pages.sidebar_couple.vendor'), 'items' => [
            ['label' => __('pages.sidebar_couple.cari_vendor'), 'icon' => 'search', 'href' => route('vendors.index'), 'active' => false, 'badge' => null],
            $item(__('pages.sidebar_couple.tempahan'), 'receipt', 'bookings.index', 'bookings.*'),
            $item(__('pages.sidebar_couple.enquiry'), 'chat', 'enquiries.index', 'enquiries.*', $repliedEnquiries),
        ]],
    ];

    // Neekah Lindung customers reach their own requests, and staff their
    // panel, from whichever side of Neekah their account belongs to.
    if ($nav !== [] && ($lindungItems = array_values(array_filter([
        auth()->user()->lindungCustomers()->exists() ? ['label' => __('lindung.account.nav'), 'icon' => 'shield', 'href' => route('lindung.account.index'), 'active' => App\Support\Locales::routeIs('lindung.account.*'), 'badge' => null] : null,
        auth()->user()->lindungStaff ? ['label' => __('lindung.panel.nav.open_panel'), 'icon' => 'shield', 'href' => route('lindung.panel.dashboard'), 'active' => false, 'badge' => null] : null,
    ])))) {
        $nav[] = ['label' => __('lindung.name'), 'items' => $lindungItems];
    }

    // The one number every couple wants to see on every page.
    $daysLeft = $wedding ? (int) today()->diffInDays($wedding->event_date, false) : null;
    $context = $wedding
        ? [
            'title' => $wedding->title,
            'detail' => $wedding->event_date->translatedFormat('j F Y').' · '.match (true) {
                $daysLeft > 0 => __('pages.sidebar_couple.hari_lagi', ['count' => $daysLeft]),
                $daysLeft === 0 => __('pages.sidebar_couple.hari_ini'),
                default => __('pages.sidebar_couple.selamat_pengantin_baru'),
            },
            'wedding' => true,
            // Shown in every state: counting down, the day, days married after it.
            'countdown' => ['target' => $wedding->startsAt()->toIso8601String(), 'progress' => $wedding->planningProgress()],
        ]
        : [
            'title' => __('pages.sidebar_couple.perancang_majlis'),
            'detail' => __('pages.sidebar_couple.cipta_majlis_anda_untuk'),
            'wedding' => true,
            // No wedding yet: the same spot asks for the date.
            'countdown' => ['target' => null, 'createUrl' => route('weddings.create')],
        ];
@endphp

<x-layouts.dashboard :title="$title" :nav="$nav" :context="$context" :heading="$heading" :subheading="$subheading">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset

    {{ $slot }}
</x-layouts.dashboard>
