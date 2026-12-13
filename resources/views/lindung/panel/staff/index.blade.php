<x-layouts.lindung :title="__('lindung.panel.nav.staff')" :heading="__('lindung.panel.staff.heading')" :subheading="__('lindung.panel.staff.subheading')">
    <div class="flex min-w-0 flex-col gap-6">
        {{-- resources/js/components/admin/AdminSettingsPage.vue --}}
        <div class="min-w-0" data-vue="admin-settings-page" data-props="@vueProps($form)"></div>

        {{-- resources/js/components/ui/DataTable.vue --}}
        <div
            data-vue="data-table"
            data-props="@vueProps([
                'rows' => $rows,
                'columns' => $columns,
                'emptyTitle' => __('lindung.panel.staff.empty_title'),
                'emptyMessage' => __('lindung.panel.staff.empty_message'),
                'csrf' => csrf_token(),
                'rowAction' => [
                    'urlKey' => 'remove_url',
                    'labelKey' => 'name',
                    'label' => __('lindung.panel.staff.remove'),
                    'method' => 'DELETE',
                    'tone' => 'danger',
                    'title' => __('lindung.panel.staff.remove_title'),
                    'message' => __('lindung.panel.staff.remove_message'),
                    'confirmLabel' => __('lindung.panel.staff.remove'),
                ],
            ])"
        ></div>
    </div>
</x-layouts.lindung>
