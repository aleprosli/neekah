<x-layouts.lindung :title="__('lindung.panel.nav.audit')" :heading="__('lindung.panel.audit.heading')" :subheading="__('lindung.panel.audit.subheading')">
    {{-- resources/js/components/ui/DataTable.vue --}}
    <div
        data-vue="data-table"
        data-props="@vueProps([
            'dataUrl' => route('lindung.panel.audit.data'),
            'columns' => $columns,
            'searchPlaceholder' => __('lindung.panel.audit.search'),
            'emptyTitle' => __('lindung.panel.audit.empty_title'),
            'emptyMessage' => __('lindung.panel.audit.empty_message'),
            'csrf' => csrf_token(),
        ])"
    ></div>
</x-layouts.lindung>
