<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    messages: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    counts: {
        type: Object,
        required: true,
    },
    urls: {
        type: Object,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const searchForm = useForm({
    search: props.filters.search ?? '',
});

const replyForm = useForm({
    reply_message: '',
});

const selectedMessage = ref(null);
const editingItem = ref(null);
const editMessageForm = useForm({
    subject: '',
    reply_message: '',
    is_read: false,
});

function filterByStatus(status) {
    router.get(props.urls.index, {
        status,
        ...(searchForm.search.trim() ? { search: searchForm.search.trim() } : {}),
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function submitSearch() {
    router.get(props.urls.index, {
        status: props.filters.status,
        ...(searchForm.search.trim() ? { search: searchForm.search.trim() } : {}),
    }, {
        preserveState: true,
        preserveScroll: true,
    });
}

function openMessageModal(item) {
    selectedMessage.value = item;
    replyForm.reset();
    replyForm.clearErrors();
}

function closeMessageModal() {
    selectedMessage.value = null;
    replyForm.reset();
    replyForm.clearErrors();
}

function markMessageAsRead(item) {
    router.patch(item.markReadUrl, {}, {
        preserveScroll: true,
        onSuccess: () => {
            if (selectedMessage.value && selectedMessage.value.id === item.id) {
                selectedMessage.value = { ...selectedMessage.value, isRead: true };
            }
        },
    });
}

function submitReply() {
    if (!selectedMessage.value) {
        return;
    }

    const messageId = selectedMessage.value.id;

    replyForm.post(selectedMessage.value.replyUrl, {
        preserveScroll: true,
        onSuccess: () => {
            const updated = props.messages.data?.find((item) => item.id === messageId);
            if (updated) {
                selectedMessage.value = updated;
            }
            replyForm.reset();
        },
    });
}

function openEditModal(item) {
    editingItem.value = item;
    editMessageForm.subject = item.subject ?? '';
    editMessageForm.reply_message = item.replyMessage ?? '';
    editMessageForm.is_read = Boolean(item.isRead);
    editMessageForm.clearErrors();
}

function submitEdit() {
    if (!editingItem.value) return;

    editMessageForm.put(editingItem.value.updateUrl, {
        preserveScroll: true,
        onSuccess: () => {
            editingItem.value = null;
        },
    });
}

function deleteMessage(item) {
    if (window.confirm(props.labels.deleteConfirm || 'Are you sure you want to delete this support message?')) {
        router.delete(item.deleteUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-7xl gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ labels.subtitle }}</p>
            </div>
            <Link :href="urls.dashboard" class="text-sm font-bold text-teal-800 hover:underline">
                {{ labels.adminDashboard }}
            </Link>
        </header>

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="tab in [
                        { key: 'all', label: labels.all, count: counts.all },
                        { key: 'unread', label: labels.unread, count: counts.unread },
                        { key: 'read', label: labels.read, count: counts.read },
                    ]"
                    :key="tab.key"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-extrabold transition"
                    :class="filters.status === tab.key
                        ? 'bg-slate-950 text-white'
                        : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                    @click="filterByStatus(tab.key)"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[11px]"
                        :class="filters.status === tab.key ? 'bg-amber-400 text-slate-950' : 'bg-slate-200 text-slate-700'"
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>

            <form class="flex w-full flex-wrap gap-2 sm:w-auto" @submit.prevent="submitSearch">
                <label class="sr-only" for="support-search">{{ labels.searchAction }}</label>
                <input
                    id="support-search"
                    v-model="searchForm.search"
                    type="search"
                    :placeholder="labels.searchPlaceholder"
                    class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm sm:w-64"
                >
                <button
                    type="submit"
                    class="rounded-lg bg-teal-800 px-4 py-1.5 text-sm font-bold text-white transition hover:bg-teal-900"
                >
                    {{ labels.searchAction }}
                </button>
                <Link
                    v-if="filters.search || filters.status !== 'all'"
                    :href="urls.index"
                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-bold text-slate-700 hover:bg-slate-50"
                >
                    {{ labels.clear }}
                </Link>
            </form>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div v-if="!messages.data?.length" class="px-6 py-10 text-center text-sm text-slate-500">
                {{ labels.empty }}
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
                            <th class="sticky right-0 z-10 border-l border-slate-200 bg-slate-50 px-5 py-3 text-right">{{ labels.action }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr
                            v-for="item in messages.data"
                            :key="item.id"
                            :class="item.isRead ? 'bg-white' : 'bg-amber-50/40'"
                        >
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
                                <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-600">{{ item.message }}</p>
                                <p v-if="item.repliedAt" class="mt-1 text-[11px] font-semibold text-teal-800">
                                    {{ labels.repliedOn }} {{ item.repliedAt }}
                                </p>
                            </td>
                            <td class="px-5 py-4 align-top">
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-if="item.isRead"
                                        class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800"
                                    >
                                        {{ labels.read }}
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900"
                                    >
                                        {{ labels.unread }}
                                    </span>
                                    <span
                                        v-if="item.repliedAt"
                                        class="inline-flex rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-bold text-teal-900"
                                    >
                                        {{ labels.replied }}
                                    </span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 align-top text-xs text-slate-500">
                                {{ item.createdAt }}
                            </td>
                            <td class="sticky right-0 z-10 whitespace-nowrap border-l border-slate-200 bg-white px-5 py-4 align-top text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 transition hover:bg-slate-50"
                                        @click="openMessageModal(item)"
                                    >
                                        {{ labels.viewDetails }}
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-amber-400 bg-amber-300 px-3 py-1.5 text-xs font-extrabold text-slate-950 transition hover:bg-amber-400"
                                        @click="openMessageModal(item)"
                                    >
                                        {{ labels.reply }}
                                    </button>
                                    <button
                                        v-if="!item.isRead"
                                        type="button"
                                        class="rounded-lg border border-teal-700 bg-teal-800 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-teal-900"
                                        @click="markMessageAsRead(item)"
                                    >
                                        {{ labels.markAsRead }}
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-teal-800 transition hover:bg-slate-50"
                                        @click="openEditModal(item)"
                                    >
                                        {{ labels.edit || 'Edit' }}
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100"
                                        @click="deleteMessage(item)"
                                    >
                                        {{ labels.delete || 'Delete' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer v-if="messages.prev_page_url || messages.next_page_url" class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-sm">
                <Link
                    v-if="messages.prev_page_url"
                    :href="messages.prev_page_url"
                    preserve-scroll
                    class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50"
                >
                    {{ labels.previous }}
                </Link>
                <span v-else />
                <Link
                    v-if="messages.next_page_url"
                    :href="messages.next_page_url"
                    preserve-scroll
                    class="rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-700 hover:bg-slate-50"
                >
                    {{ labels.next }}
                </Link>
            </footer>
        </section>

        <div
            v-if="editingItem"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="editingItem = null"
        >
            <article class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                <header class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3">
                    <h2 class="text-lg font-black text-slate-950">{{ labels.edit || 'Edit' }}</h2>
                    <button type="button" class="text-xs font-bold text-slate-600 hover:text-slate-900" @click="editingItem = null">
                        {{ labels.cancel || 'Cancel' }}
                    </button>
                </header>
                <form class="grid gap-3 text-xs" @submit.prevent="submitEdit">
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.subject }}
                        <input v-model="editMessageForm.subject" type="text" maxlength="160" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <span v-if="editMessageForm.errors.subject" class="text-rose-700">{{ editMessageForm.errors.subject }}</span>
                    </label>
                    <label class="grid gap-1 font-bold text-slate-700">
                        {{ labels.reply }}
                        <textarea v-model="editMessageForm.reply_message" rows="4" maxlength="5000" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        <span v-if="editMessageForm.errors.reply_message" class="text-rose-700">{{ editMessageForm.errors.reply_message }}</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-bold text-slate-700">
                        <input v-model="editMessageForm.is_read" type="checkbox" class="rounded border-slate-300 text-teal-800">
                        {{ labels.markAsReadLabel || 'Mark as read' }}
                    </label>
                    <div class="mt-2 flex justify-end gap-2">
                        <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 font-bold text-slate-700" @click="editingItem = null">
                            {{ labels.cancel || 'Cancel' }}
                        </button>
                        <button type="submit" :disabled="editMessageForm.processing" class="rounded-full bg-teal-800 px-5 py-2 font-extrabold text-white disabled:opacity-60">
                            {{ labels.saveChanges || 'Save changes' }}
                        </button>
                    </div>
                </form>
            </article>
        </div>

        <div
            v-if="selectedMessage"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            @click.self="closeMessageModal"
        >
            <article class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 bg-slate-50 px-6 py-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                            {{ selectedMessage.accountType }} · {{ selectedMessage.createdAt }}
                        </p>
                        <h2 class="mt-1 text-lg font-extrabold text-slate-950">{{ selectedMessage.subject }}</h2>
                        <p class="mt-0.5 text-sm text-slate-600">
                            {{ selectedMessage.name }}
                            (<a :href="`mailto:${selectedMessage.email}`" class="font-semibold text-indigo-700 hover:underline">{{ selectedMessage.email }}</a>)
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100"
                        @click="closeMessageModal"
                    >
                        {{ labels.close }}
                    </button>
                </header>

                <div class="space-y-5 overflow-y-auto px-6 py-5">
                    <p class="whitespace-pre-line text-sm leading-6 text-slate-800">{{ selectedMessage.message }}</p>

                    <div v-if="selectedMessage.repliedAt" class="rounded-xl border border-teal-200 bg-teal-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full bg-teal-800 px-2.5 py-0.5 text-[11px] font-bold text-white">
                                {{ labels.replied }}
                            </span>
                            <span class="text-xs font-medium text-teal-900">
                                {{ labels.repliedOn }} {{ selectedMessage.repliedAt }}
                                <template v-if="selectedMessage.repliedBy"> · {{ selectedMessage.repliedBy }}</template>
                            </span>
                        </div>
                        <p class="mt-2.5 text-xs font-bold uppercase tracking-wider text-teal-900">{{ labels.savedReplyTitle }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-800">{{ selectedMessage.replyMessage }}</p>
                    </div>

                    <form class="space-y-3 border-t border-slate-200 pt-4" @submit.prevent="submitReply">
                        <label for="support-reply-message" class="block text-sm font-extrabold text-slate-900">
                            {{ labels.replyHeading }}
                        </label>
                        <textarea
                            id="support-reply-message"
                            v-model="replyForm.reply_message"
                            rows="4"
                            required
                            minlength="3"
                            maxlength="5000"
                            :placeholder="labels.replyPlaceholder"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-amber-400 focus:ring-amber-400"
                        />
                        <p v-if="replyForm.errors.reply_message" class="text-xs font-semibold text-rose-700" role="alert">
                            {{ replyForm.errors.reply_message }}
                        </p>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <a
                                :href="`mailto:${selectedMessage.email}?subject=${encodeURIComponent(`Re: ${selectedMessage.subject}`)}`"
                                class="text-xs font-semibold text-indigo-700 hover:underline"
                            >
                                {{ labels.replyViaEmail }}
                            </a>
                            <div class="flex items-center gap-2">
                                <button
                                    v-if="!selectedMessage.isRead"
                                    type="button"
                                    class="rounded-lg border border-teal-700 bg-white px-3.5 py-2 text-xs font-bold text-teal-800 transition hover:bg-teal-50"
                                    @click="markMessageAsRead(selectedMessage)"
                                >
                                    {{ labels.markAsRead }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="replyForm.processing"
                                    class="rounded-full border border-amber-400 bg-amber-300 px-5 py-2 text-xs font-extrabold text-slate-950 shadow-sm transition hover:bg-amber-400 disabled:opacity-60"
                                >
                                    {{ replyForm.processing ? labels.sendingReply : labels.sendReply }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </article>
        </div>
    </section>
</template>
