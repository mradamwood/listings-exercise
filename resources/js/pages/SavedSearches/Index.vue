<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '../../components/AppLayout.vue';
import { describeCriteria, formatDate } from '../../format';

defineProps({
    savedSearches: { type: Array, required: true },
    propertyTypes: { type: Array, required: true },
});

function matchesUrl(search) {
    return `/?${new URLSearchParams(search.filters)}`;
}

function remove(search) {
    router.delete(`/saved-searches/${search.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Saved searches" />

    <AppLayout
        heading="Saved searches"
        subheading="We'll alert you once about each new property that matches any of these."
    >
        <ul v-if="savedSearches.length" class="space-y-3">
            <li
                v-for="search in savedSearches"
                :key="search.id"
                class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-white p-4"
            >
                <div class="mr-auto">
                    <p class="font-medium">{{ describeCriteria(search.filters, propertyTypes) }}</p>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Saved {{ formatDate(search.created_at) }}
                    </p>
                </div>

                <!-- Alerts only cover new listings; this is how you see what's already on the market. -->
                <Link
                    :href="matchesUrl(search)"
                    class="text-sm text-slate-500 underline-offset-2 hover:text-slate-900 hover:underline"
                >
                    {{ search.current_matches }}
                    {{ search.current_matches === 1 ? 'property matches' : 'properties match' }} now
                </Link>

                <button
                    type="button"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 transition hover:border-red-300 hover:bg-red-50 hover:text-red-700"
                    @click="remove(search)"
                >
                    Delete
                </button>
            </li>
        </ul>

        <div
            v-else
            class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
        >
            <p>You haven't saved any searches yet.</p>
            <Link href="/" class="mt-2 inline-block text-sm text-slate-900 underline underline-offset-2">
                Search properties, then choose "Save this search"
            </Link>
        </div>
    </AppLayout>
</template>
