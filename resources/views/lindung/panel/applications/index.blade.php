<x-layouts.lindung :title="__('lindung.panel.nav.applications')" :heading="__('lindung.panel.applications.heading')" :subheading="__('lindung.panel.applications.subheading')">
    {{-- resources/js/components/ui/DataTable.vue --}}
    <div
        data-vue="data-table"
        data-props="@vueProps([
            'dataUrl' => route('lindung.panel.applications.data'),
            'columns' => $columns,
            'filters' => $filters,
            'searchPlaceholder' => __('lindung.panel.applications.search'),
            'emptyTitle' => __('lindung.panel.applications.empty_title'),
            'emptyMessage' => __('lindung.panel.applications.empty_message'),
            'csrf' => csrf_token(),
        ])"
    ></div>
</x-layouts.lindung>
