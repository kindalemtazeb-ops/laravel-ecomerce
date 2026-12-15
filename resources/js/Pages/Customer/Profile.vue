<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    profileUrl: {
        type: String,
        required: true,
    },
    passwordUrl: {
        type: String,
        required: true,
    },
    deleteUrl: {
        type: String,
        required: true,
    },
    verificationUrl: {
        type: String,
        required: true,
    },
    backUrl: {
        type: String,
        default: '/dashboard',
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const profileForm = useForm({
    name: props.user.name ?? '',
    email: props.user.email ?? '',
});
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});
const deletionForm = useForm({ password: '' });
const verificationForm = useForm({});

function resendVerification() {
    verificationForm.post(props.verificationUrl, { preserveScroll: true });
}

function updateProfile() {
    profileForm.patch(props.profileUrl, { preserveScroll: true });
}

function updatePassword() {
    passwordForm.put(props.passwordUrl, {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
}

function deleteAccount() {
    if (!window.confirm(props.labels.deletePrompt)) {
        return;
    }

    deletionForm.delete(props.deleteUrl, { errorBag: 'userDeletion' });
}
function goBack() {
    if (window.history.length > 1 && document.referrer && new URL(document.referrer).host === window.location.host && document.referrer !== window.location.href) {
        window.history.back();

        return;
    }

    window.location.href = props.backUrl;
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-3xl gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <a
                :href="backUrl"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 hover:text-slate-950 focus:outline-none focus:ring-2 focus:ring-amber-400"
                @click.prevent="goBack"
            >
                <span aria-hidden="true">&larr;</span>
                <span>{{ labels.back }}</span>
            </a>
        </div>

        <form class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" @submit.prevent="updateProfile">
            <div>
                <h2 class="text-lg font-extrabold">{{ labels.profileInformation }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ labels.profileDescription }}</p>
            </div>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.name }}
                <input v-model="profileForm.name" type="text" required autocomplete="name" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="profileForm.errors.name" class="text-xs text-rose-700">{{ profileForm.errors.name }}</span>
            </label>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.email }}
                <input v-model="profileForm.email" type="email" required autocomplete="username" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="profileForm.errors.email" class="text-xs text-rose-700">{{ profileForm.errors.email }}</span>
            </label>
            <p v-if="page.props.flash?.status === 'profile-updated'" class="text-sm font-semibold text-emerald-700" role="status">
                {{ labels.profileUpdated }}
            </p>
            <div v-if="!props.user.email_verified_at" class="grid gap-2 text-sm text-amber-800">
                <p>{{ labels.emailUnverified }}</p>
                <button type="button" class="w-fit font-semibold underline" :disabled="verificationForm.processing" @click="resendVerification">
                    {{ labels.resendVerification }}
                </button>
                <p v-if="page.props.flash?.status === 'verification-code-sent'" class="font-semibold text-emerald-700" role="status">
                    {{ labels.verificationSent }}
                </p>
            </div>
            <button type="submit" :disabled="profileForm.processing" class="w-fit rounded-full bg-teal-800 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-60">
                {{ labels.save }}
            </button>
        </form>

        <form class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" @submit.prevent="updatePassword">
            <div>
                <h2 class="text-lg font-extrabold">{{ labels.passwordTitle }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ labels.passwordDescription }}</p>
            </div>
            <label v-for="field in [
                { key: 'current_password', label: labels.currentPassword, autocomplete: 'current-password' },
                { key: 'password', label: labels.newPassword, autocomplete: 'new-password' },
                { key: 'password_confirmation', label: labels.confirmPassword, autocomplete: 'new-password' },
            ]" :key="field.key" class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ field.label }}
                <input v-model="passwordForm[field.key]" type="password" required :autocomplete="field.autocomplete" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="passwordForm.errors[field.key]" class="text-xs text-rose-700">{{ passwordForm.errors[field.key] }}</span>
            </label>
            <button type="submit" :disabled="passwordForm.processing" class="w-fit rounded-full bg-teal-800 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-60">
                {{ labels.save }}
            </button>
        </form>

        <form class="grid gap-4 rounded-2xl border border-rose-200 bg-white p-5 shadow-sm" @submit.prevent="deleteAccount">
            <div>
                <h2 class="text-lg font-extrabold text-rose-800">{{ labels.deleteTitle }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ labels.deleteDescription }}</p>
            </div>
            <p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ labels.deleteWarning }}</p>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.password }}
                <input v-model="deletionForm.password" type="password" required autocomplete="current-password" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="deletionForm.errors.password" class="text-xs text-rose-700">{{ deletionForm.errors.password }}</span>
            </label>
            <button type="submit" :disabled="deletionForm.processing" class="w-fit rounded-full bg-rose-700 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-60">
                {{ labels.deleteConfirm }}
            </button>
        </form>
    </section>
</template>
