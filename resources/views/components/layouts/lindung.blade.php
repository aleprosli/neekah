@props(['title', 'heading' => null, 'subheading' => null])

@php
    $user = auth()->user();
    $item = fn (string $label, string $icon, string $route, string $pattern): array => [
        'label' => $label, 'icon' => $icon, 'href' => route($route), 'active' => App\Support\Locales::routeIs($pattern), 'badge' => null,
    ];
    $isManager = $user->can('assign', App\Models\Lindung\Lead::class);
    $waiting = match (true) {
        $isManager => App\Models\Lindung\Lead::open()->whereNull('assigned_consultant_id')->count(),
        $user->activeLindungConsultant() !== null => $user->activeLindungConsultant()->leads()->open()
            ->whereHas('currentAssignment', fn ($query) => $query->where('assignment_status', App\Enums\Lindung\AssignmentStatus::Pending))->count(),
        default => 0,
    };
    $leads = $item($isManager ? __('lindung.panel.nav.leads') : __('lindung.panel.nav.my_leads'), 'chat', 'lindung.panel.leads.index', 'lindung.panel.leads.*');
    $leads['badge'] = $waiting ?: null;
    $nav = array_values(array_filter([
        ['label' => null, 'items' => [
            $item(__('lindung.panel.nav.overview'), 'chart', 'lindung.panel.dashboard', 'lindung.panel.dashboard'),
            ...($user->can('viewAny', App\Models\Lindung\Lead::class) ? [$leads] : []),
            ...($user->can('viewAny', App\Models\Lindung\Lead::class) ? [$item($isManager ? __('lindung.panel.nav.applications') : __('lindung.panel.nav.my_applications'), 'document', 'lindung.panel.applications.index', 'lindung.panel.applications.*')] : []),
            ...($user->can('viewLindungReports') ? [$item(__('lindung.panel.nav.reports'), 'chart', 'lindung.panel.reports.index', 'lindung.panel.reports.*')] : []),
            ...($user->can('viewAny', App\Models\Lindung\Consultant::class) ? [$item(__('lindung.panel.nav.consultants'), 'shield', 'lindung.panel.consultants.index', 'lindung.panel.consultants.*')] : []),
        ]],
        $user->lindungRole()?->canManageStaff() ? ['label' => __('lindung.panel.nav.manage'), 'items' => array_values(array_filter([
            $item(__('lindung.panel.nav.staff'), 'users', 'lindung.panel.staff.index', 'lindung.panel.staff.*'),
            $user->can('viewAny', App\Models\Lindung\AuditLog::class) ? $item(__('lindung.panel.nav.audit'), 'document', 'lindung.panel.audit.index', 'lindung.panel.audit.*') : null,
            $user->can('manageLindungSettings') ? $item(__('lindung.panel.nav.settings'), 'settings', 'lindung.panel.settings.edit', 'lindung.panel.settings.*') : null,
        ]))] : null,
        ['label' => __('lindung.panel.nav.elsewhere'), 'items' => [
            ['label' => __('lindung.panel.nav.public_site'), 'icon' => 'shield', 'href' => route('lindung.index'), 'active' => false, 'badge' => null],
            ['label' => __('lindung.panel.nav.back_to_neekah'), 'icon' => 'rings', 'href' => $user->homeRoute(), 'active' => false, 'badge' => null],
        ]],
    ]));
    $context = ['title' => __('lindung.panel.name'), 'detail' => $user->lindungRole()?->label()];
@endphp

{{-- The Lindung panel: the same dashboard shell as every Neekah area, with
     Lindung's own menu, so Lindung staff who are couples or vendors on the
     wedding side never see that side's menu here. --}}
<x-layouts.dashboard :title="$title" :nav="$nav" :context="$context" :heading="$heading" :subheading="$subheading">
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset

    {{ $slot }}
</x-layouts.dashboard>
