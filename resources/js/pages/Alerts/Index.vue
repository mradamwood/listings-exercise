<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '../../components/AppLayout.vue';
import Pagination from '../../components/Pagination.vue';
import { describeCriteria, formatDate, formatPrice } from '../../format';

defineProps({
    alerts: { type: Object, required: true },
    propertyTypes: { type: Array, required: true },
});

const page = usePage();

// Across every page of alerts, not only this one.
const unreadAlerts = computed(() => page.props.unreadAlerts ?? 0);

function markAllRead() {
    router.post('/alerts/read', {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Alerts" />

    <AppLayout heading="Alerts" subheading="New properties that matched your saved searches.">
        <div v-if="unreadAlerts" class="mb-4 flex justify-end">
            <button
                type="button"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-900 hover:text-slate-900"
                @click="markAllRead"
            >
                Mark all as read
            </button>
        </div>

        <ul v-if="alerts.data.length" class="space-y-3">
            <li
                v-for="alert in alerts.data"
                :key="alert.id"
                class="rounded-xl border bg-white p-4"
                :class="alert.is_new ? 'border-slate-900' : 'border-slate-200'"
            >
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span
                        v-if="alert.is_new"
                        class="rounded-full bg-slate-900 px-2 py-0.5 text-xs font-semibold text-white"
                    >
                        New
                    </span>

                    <!-- Only live listings have a public page; the show route 404s the rest. -->
                    <Link
                        v-if="alert.listing.status === 'live'"
                        :href="`/listings/${alert.listing.id}`"
                        class="font-semibold underline-offset-2 hover:underline"
                    >
                        {{ alert.listing.address_line_1 }}, {{ alert.listing.city }}
                    </Link>
                    <span v-else class="font-semibold text-slate-500">
                        {{ alert.listing.address_line_1 }}, {{ alert.listing.city }}
                    </span>

                    <span class="font-bold">{{ formatPrice(alert.listing.price) }}</span>

                    <span
                        v-if="alert.listing.status !== 'live'"
                        class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600"
                    >
                        {{ alert.listing.status_label }}
                    </span>
                </div>

                <p class="mt-1 text-sm text-slate-600">
                    {{ alert.listing.bedrooms }} bed &middot; {{ alert.listing.bathrooms }} bath &middot;
                    {{ alert.listing.property_type_label }} &middot; {{ alert.listing.branch.name }}
                </p>

                <p class="mt-2 text-xs text-slate-400">
                    {{ formatDate(alert.created_at) }} &middot;
                    <template v-if="alert.saved_search">
                        matched {{ describeCriteria(alert.saved_search.filters, propertyTypes) }}
                    </template>
                    <template v-else>from a search you've since deleted</template>
                </p>
            </li>
        </ul>

        <div
            v-else
            class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-slate-500"
        >
            <p>No alerts yet.</p>
            <Link
                href="/saved-searches"
                class="mt-2 inline-block text-sm text-slate-900 underline underline-offset-2"
            >
                Check your saved searches
            </Link>
        </div>

        <Pagination :meta="alerts.meta" :links="alerts.links" />
    </AppLayout>
</template>
