<x-layouts.lindung :title="__('lindung.panel.nav.leads')" :heading="__('lindung.panel.leads.heading')" :subheading="__('lindung.panel.leads.subheading')">
    {{-- resources/js/components/ui/DataTable.vue --}}
    <div
        data-vue="data-table"
        data-props="@vueProps([
            'dataUrl' => route('lindung.panel.leads.data'),
            'columns' => $columns,
            'filters' => $filters,
            'searchPlaceholder' => __('lindung.panel.leads.search'),
            'emptyTitle' => __('lindung.panel.leads.empty_title'),
            'emptyMessage' => __('lindung.panel.leads.empty_message'),
            'csrf' => csrf_token(),
        ])"
    ></div>
</x-layouts.lindung>
