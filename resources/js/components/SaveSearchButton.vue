<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    // The filters currently applied (from the URL), not unsubmitted form edits,
    // so what's saved is exactly the search whose results are on screen.
    filters: { type: Object, required: true },
    // Whether the user already has this exact search saved (from the server).
    isSaved: { type: Boolean, default: false },
});

const criteria = computed(() =>
    Object.fromEntries(
        Object.entries(props.filters).filter(([, value]) => value !== '' && value !== null),
    ),
);

const processing = ref(false);
const error = ref(null);

function save() {
    router.post('/saved-searches', criteria.value, {
        // Stay put: the reloaded page reports the search as saved.
        preserveScroll: true,
        onStart: () => {
            processing.value = true;
            error.value = null;
        },
        onError: (errors) => (error.value = Object.values(errors)[0]),
        onFinish: () => (processing.value = false),
    });
}
</script>

<template>
    <!-- Nothing to save until a search has been made: an empty search would match everything. -->
    <span v-if="Object.keys(criteria).length" class="flex items-center gap-3">
        <Link
            v-if="isSaved"
            href="/saved-searches"
            class="rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-300"
        >
            <span aria-hidden="true">&check;</span> Saved
        </Link>

        <template v-else>
            <span v-if="error" class="text-sm text-red-600" role="alert">{{ error }}</span>
            <button
                type="button"
                :disabled="processing"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-900 hover:text-slate-900 disabled:opacity-50"
                @click="save"
            >
                Save this search
            </button>
        </template>
    </span>
</template>
