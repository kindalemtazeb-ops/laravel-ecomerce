<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import DashboardLayout from '../../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    admins: {
        type: Array,
        required: true,
    },
    storeUrl: {
        type: String,
        required: true,
    },
    dashboardUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'email', 'password', 'password_confirmation'),
        onError: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <section class="mx-auto grid max-w-5xl gap-6">
        <Head :title="labels.pageTitle" />

        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ labels.subtitle }}</p>
            </div>

            <Link
                :href="dashboardUrl"
                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-800 shadow-sm transition hover:bg-slate-50"
            >
                ← {{ labels.backToDashboard }}
            </Link>
        </header>

        <form
            class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2"
            @submit.prevent="submit"
        >
            <h2 class="text-lg font-extrabold text-slate-950 sm:col-span-2">{{ labels.formTitle }}</h2>

            <label class="grid content-start gap-1.5 text-sm font-semibold text-slate-700">
                {{ labels.name }}
                <input
                    v-model="form.name"
                    type="text"
                    name="name"
                    required
                    maxlength="255"
                    autocomplete="name"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                >
                <span v-if="form.errors.name" class="text-xs font-medium text-rose-700" role="alert">
                    {{ form.errors.name }}
                </span>
            </label>

            <label class="grid content-start gap-1.5 text-sm font-semibold text-slate-700">
                {{ labels.email }}
                <input
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    maxlength="255"
                    autocomplete="email"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                >
                <span v-if="form.errors.email" class="text-xs font-medium text-rose-700" role="alert">
                    {{ form.errors.email }}
                </span>
            </label>

            <label class="grid content-start gap-1.5 text-sm font-semibold text-slate-700">
                {{ labels.password }}
                <input
                    v-model="form.password"
                    type="password"
                    name="password"
                    required
                    minlength="14"
                    autocomplete="new-password"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                >
                <span v-if="form.errors.password" class="text-xs font-medium text-rose-700" role="alert">
                    {{ form.errors.password }}
                </span>
            </label>

            <label class="grid content-start gap-1.5 text-sm font-semibold text-slate-700">
                {{ labels.passwordConfirmation }}
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    minlength="14"
                    autocomplete="new-password"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-700 focus:ring-teal-700"
                >
                <span v-if="form.errors.password_confirmation" class="text-xs font-medium text-rose-700" role="alert">
                    {{ form.errors.password_confirmation }}
                </span>
            </label>

            <p class="text-xs text-slate-500 sm:col-span-2">
                {{ labels.passwordHint }}
            </p>

            <div class="pt-1 sm:col-span-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    :aria-busy="form.processing"
                    class="admin-create-btn inline-flex items-center justify-center rounded-xl bg-teal-900 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-teal-800 hover:text-white active:bg-teal-950 active:text-white focus:bg-teal-800 focus:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-600 disabled:text-slate-100"
                >
                    {{ labels.submit }}
                </button>
            </div>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 bg-slate-50 px-6 py-4">
                <h2 class="text-base font-extrabold text-slate-950">{{ labels.existingAdminsTitle }}</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/70 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3">{{ labels.name }}</th>
                            <th class="px-6 py-3">{{ labels.email }}</th>
                            <th class="px-6 py-3">{{ $t('Status') }}</th>
                            <th class="px-6 py-3">{{ labels.addedOn }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="admin in admins" :key="admin.id">
                            <td class="px-6 py-3.5 font-bold text-slate-900">{{ admin.name }}</td>
                            <td class="px-6 py-3.5 text-slate-700">{{ admin.email }}</td>
                            <td class="px-6 py-3.5">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold"
                                    :class="admin.verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                >
                                    {{ admin.verified ? labels.verified : labels.unverified }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-slate-500">{{ admin.createdAt }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>

<style scoped>
.admin-create-btn {
    background-color: #134e4a;
    color: #ffffff;
}

.admin-create-btn:hover,
.admin-create-btn:focus,
.admin-create-btn:focus-visible {
    background-color: #115e59;
    color: #ffffff;
}

.admin-create-btn:active {
    background-color: #042f2e;
    color: #ffffff;
}

.admin-create-btn:disabled {
    background-color: #475569;
    color: #f1f5f9;
}
</style>
