<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
    shopUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const busyProductId = ref(null);
const currencyFormatter = computed(() => new Intl.NumberFormat(page.props.locale ?? 'en-ET', {
    style: 'currency',
    currency: 'ETB',
    currencyDisplay: 'code',
}));

function addToCart(item) {
    if (busyProductId.value !== null) {
        return;
    }

    busyProductId.value = item.id;
    router.post(item.addToCartUrl, { quantity: 1 }, {
        preserveScroll: true,
        onFinish: () => {
            busyProductId.value = null;
        },
    });
}

function removeFromWishlist(item) {
    router.post(item.removeUrl, {}, { preserveScroll: true });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-5">
        <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>

        <div v-if="items.length" class="grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
            <article v-for="item in items" :key="item.id" class="grid content-start gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <Link :href="item.productUrl" class="flex aspect-square items-center justify-center rounded-xl bg-slate-50 p-3">
                    <img :src="item.image" :alt="item.name" loading="lazy" class="h-full w-full object-contain">
                </Link>
                <Link :href="item.productUrl" class="line-clamp-2 text-sm font-bold text-slate-900 hover:text-teal-800">
                    {{ item.name }}
                </Link>
                <p class="text-base font-black text-slate-950">{{ currencyFormatter.format(Number(item.price)) }}</p>
                <div class="mt-auto flex flex-wrap gap-2">
                    <button type="button" :disabled="busyProductId !== null" class="flex-1 rounded-full bg-amber-300 px-3 py-2 text-xs font-bold text-slate-950 hover:bg-amber-400 disabled:opacity-60" @click="addToCart(item)">
                        {{ labels.addToCart }}
                    </button>
                    <button type="button" :aria-label="labels.remove" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100" @click="removeFromWishlist(item)">
                        {{ labels.remove }}
                    </button>
                </div>
            </article>
        </div>
        <div v-else class="grid justify-items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-sm text-slate-600">{{ labels.empty }}</p>
            <Link :href="shopUrl" class="rounded-full bg-teal-800 px-5 py-3 text-sm font-bold text-white hover:bg-teal-900">
                {{ labels.browseProducts }}
            </Link>
        </div>
    </section>
</template>
