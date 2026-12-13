<script setup>
/**
 * The category line icons of components/nav-icon.blade.php, for the Vue form.
 * Same 24px box and stroke, so a category looks the same on both sides.
 */
defineProps({
    name: { type: String, required: true },
});

const PATHS = {
    shield: ['M12 3 4.5 6v5.5c0 4.6 3.2 8.2 7.5 9.5 4.3-1.3 7.5-4.9 7.5-9.5V6L12 3Z', 'm9 12 2 2 4-4'],
    heart: ['M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10Z'],
    medical: ['M6.5 3.5h11a3 3 0 0 1 3 3v11a3 3 0 0 1-3 3h-11a3 3 0 0 1-3-3v-11a3 3 0 0 1 3-3Z', 'M12 8v8M8 12h8'],
    pulse: ['M2 12h4l3 7 4-14 3 7h6'],
    umbrella: ['M3 12a9 9 0 0 1 18 0H3Z', 'M12 12v6.5a2 2 0 0 1-4 0'],
    users: ['M9 4.5a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7Z', 'M2.5 20a6.5 6.5 0 0 1 13 0', 'M16 5.5a3.5 3.5 0 0 1 0 7', 'M17.5 14.5A6.5 6.5 0 0 1 21.5 20'],
};
</script>

<template>
    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path v-for="(path, index) in PATHS[name] ?? PATHS.shield" :key="index" :d="path" />
    </svg>
</template>
