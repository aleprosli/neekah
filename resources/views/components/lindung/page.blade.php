@props(['title'])

{{-- The frame of every public Neekah Lindung page: the site header, the page,
     the disclosure that Lindung is education and consultation only, then the
     site footer. The Vue islands read the `lindung` group of lang/*/ui.php. --}}
<x-layouts.app :title="$title" :client-groups="['lindung']">
    <x-site.header />

    <main class="bg-ivory">
        {{ $slot }}

        <x-lindung.disclosure />
    </main>

    <x-site.footer />
    <x-site.mobile-nav />
</x-layouts.app>
