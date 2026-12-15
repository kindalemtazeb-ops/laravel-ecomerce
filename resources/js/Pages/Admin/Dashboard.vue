<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    supportMessages: {
        type: Object,
        default: () => ({
            data: [],
            prev_page_url: null,
            next_page_url: null,
        }),
    },
    links: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

function markMessageAsRead(item) {
    router.patch(item.markReadUrl, {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-6">
        <header>
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ labels.intro }}</p>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <article v-for="stat in [
                { label: labels.products, value: stats.products },
                { label: labels.vendors, value: stats.vendors },
                { label: labels.pendingVendors, value: stats.pendingVendors },
                { label: labels.orders, value: stats.orders },
                { label: labels.users, value: stats.users },
                { label: labels.unreadSupportMessages, value: stats.unreadSupportMessages },
            ]" :key="stat.label" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ stat.label }}</p>
                <p class="mt-2 text-3xl font-black text-slate-950">{{ stat.value }}</p>
            </article>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Link v-for="action in [
                { label: labels.manageProducts, url: links.products },
                { label: labels.manageCategories, url: links.categories },
                { label: labels.manageOrders, url: links.orders },
                { label: labels.manageVendors, url: links.vendors },
                { label: labels.addAdmin, url: links.addAdmin },
            ]" :key="action.url" :href="action.url" class="rounded-2xl border border-slate-200 bg-white p-5 font-extrabold text-teal-900 shadow-sm transition hover:border-teal-300 hover:shadow-md">
                {{ action.label }} →
            </Link>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-950">{{ labels.supportMessagesTitle }}</h2>
                    <p class="mt-0.5 text-sm text-slate-600">{{ labels.supportMessagesSubtitle }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-extrabold text-amber-900">
                        {{ stats.unreadSupportMessages }} {{ labels.unread }}
                    </span>
                    <Link
                        v-if="links.supportMessages"
                        :href="links.supportMessages"
                        class="text-sm font-bold text-teal-800 hover:underline"
                    >
                        {{ labels.viewAllSupportMessages }} →
                    </Link>
                </div>
            </header>

            <div v-if="!supportMessages.data?.length" class="px-6 py-8 text-center text-sm text-slate-500">
                {{ labels.noSupportMessages }}
            </div>

            <div v-else class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">{{ labels.sender }}</th>
                            <th class="px-5 py-3">{{ labels.accountType }}</th>
                            <th class="px-5 py-3">{{ labels.subject }}</th>
                            <th class="px-5 py-3">{{ labels.status }}</th>
                            <th class="px-5 py-3">{{ labels.received }}</th>
                            <th class="px-5 py-3 text-right">{{ labels.action }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr v-for="item in supportMessages.data" :key="item.id" :class="item.isRead ? 'bg-white' : 'bg-amber-50/40'">
                            <td class="px-5 py-4 align-top">
                                <p class="font-bold text-slate-900">{{ item.name }}</p>
                                <a :href="`mailto:${item.email}`" class="text-xs font-semibold text-indigo-700 hover:underline">
                                    {{ item.email }}
                                </a>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                    {{ item.accountType }}
                                </span>
                            </td>
                            <td class="max-w-md px-5 py-4 align-top">
                                <p class="font-bold text-slate-900">{{ item.subject }}</p>
                                <p class="mt-1 whitespace-pre-line text-xs leading-5 text-slate-600">{{ item.message }}</p>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <span v-if="item.isRead" class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                    {{ labels.read }}
                                </span>
                                <span v-else class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">
                                    {{ labels.unread }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 align-top text-xs text-slate-500">
                                {{ item.createdAt }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 align-top text-right">
                                <button
                                    v-if="!item.isRead"
                                    type="button"
                                    class="rounded-lg border border-teal-700 bg-teal-800 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-teal-900"
                                    @click="markMessageAsRead(item)"
                                >
                                    {{ labels.markAsRead }}
                                </button>
                                <span v-else class="text-xs font-semibold text-slate-400">✓</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer v-if="supportMessages.prev_page_url || supportMessages.next_page_url" class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-sm">
                <Link
                    v-if="supportMessages.prev_page_url"
                    :href="supportMessages.prev_page_url"
                    preserve-scroll
                    class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50"
                >
                    {{ labels.previous }}
                </Link>
                <span v-else />
                <Link
                    v-if="supportMessages.next_page_url"
                    :href="supportMessages.next_page_url"
                    preserve-scroll
                    class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50"
                >
                    {{ labels.next }}
                </Link>
            </footer>
        </section>
    </section>
</template>
