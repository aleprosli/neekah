<x-layouts.lindung :title="__('lindung.panel.nav.consultants')" :heading="__('lindung.panel.consultants.heading')" :subheading="__('lindung.panel.consultants.subheading')">
    <div class="flex min-w-0 flex-col gap-6">
        @if ($form)
            {{-- resources/js/components/admin/AdminSettingsPage.vue --}}
            <div class="min-w-0" data-vue="admin-settings-page" data-props="@vueProps($form)"></div>
        @endif

        {{-- resources/js/components/ui/DataTable.vue --}}
        <div
            data-vue="data-table"
            data-props="@vueProps([
                'rows' => $rows,
                'columns' => $columns,
                'emptyTitle' => __('lindung.panel.consultants.empty_title'),
                'emptyMessage' => __('lindung.panel.consultants.empty_message'),
            ])"
        ></div>
    </div>
</x-layouts.lindung>
