<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { describeCriteria } from '../format';

const props = defineProps({
    // The filters currently applied (from the URL), not unsubmitted form edits,
    // so what's saved is exactly the search whose results are on screen.
    filters: { type: Object, required: true },
    propertyTypes: { type: Array, required: true },
    backfillOptions: { type: Array, required: true },
});

const criteria = computed(() =>
    Object.fromEntries(
        Object.entries(props.filters).filter(([, value]) => value !== '' && value !== null),
    ),
);

const hasCriteria = computed(() => Object.keys(criteria.value).length > 0);

const form = useForm({ backfill_days: '' });

function save() {
    form
        .transform((data) => ({
            ...criteria.value,
            backfill_days: data.backfill_days || null,
        }))
        .post('/saved-searches');
}
</script>

<template>
    <section class="mb-6 rounded-xl border border-slate-200 bg-white p-4">
        <template v-if="hasCriteria">
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="save">
                <div class="mr-auto">
                    <h2 class="text-sm font-semibold">Get alerts for this search</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ describeCriteria(criteria, propertyTypes) }}
                    </p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="backfill_days" class="text-xs font-medium text-slate-600">
                        Alert me about
                    </label>
                    <select
                        id="backfill_days"
                        v-model="form.backfill_days"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                    >
                        <option value="">New listings only</option>
                        <option v-for="days in backfillOptions" :key="days" :value="days">
                            New listings, plus the last {{ days }} days
                        </option>
                    </select>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-medium text-white transition hover:bg-slate-700 disabled:opacity-50"
                >
                    Save search
                </button>
            </form>

            <ul v-if="form.hasErrors" class="mt-3 text-sm text-red-600" role="alert">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </template>

        <p v-else class="text-sm text-slate-500">
            Choose some filters and search, then save it to get an alert when a matching
            property comes on the market.
        </p>
    </section>
</template>
