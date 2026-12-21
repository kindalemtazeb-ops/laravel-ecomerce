<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    categories: {
        type: Array,
        required: true,
    },
    parentOptions: {
        type: Array,
        required: true,
    },
    storeUrl: {
        type: String,
        required: true,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const editingId = ref(null);
const form = useForm({
    name: '',
    slug: '',
    parent_id: '',
});
const parentOptions = computed(() => props.parentOptions.filter((category) => category.id !== editingId.value));

function editCategory(category) {
    editingId.value = category.id;
    form.name = category.name;
    form.slug = category.slug;
    form.parent_id = category.parentId ?? '';
    form.clearErrors();
}

function resetForm() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
}

function saveCategory() {
    if (editingId.value) {
        const category = props.categories.find((item) => item.id === editingId.value);
        form.put(category.updateUrl, { preserveScroll: true, onSuccess: resetForm });

        return;
    }

    form.post(props.storeUrl, { preserveScroll: true, onSuccess: resetForm });
}

function deleteCategory(category) {
    if (window.confirm(`${props.labels.delete}: ${category.name}?`)) {
        router.delete(category.deleteUrl, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-6xl gap-5">
        <header>
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
        </header>

        <form class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2" @submit.prevent="saveCategory">
            <h2 class="text-lg font-extrabold sm:col-span-2">{{ editingId ? labels.editTitle : labels.createTitle }}</h2>
            <label class="grid content-start gap-1 text-sm font-semibold text-slate-700">
                {{ labels.name }}
                <input v-model="form.name" type="text" required maxlength="255" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="form.errors.name" class="text-xs text-rose-700">{{ form.errors.name }}</span>
            </label>
            <label class="grid content-start gap-1 text-sm font-semibold text-slate-700">
                {{ labels.slug }}
                <input v-model="form.slug" type="text" maxlength="255" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="form.errors.slug" class="text-xs text-rose-700">{{ form.errors.slug }}</span>
            </label>
            <label class="grid content-start gap-1 text-sm font-semibold text-slate-700 sm:col-span-2">
                {{ labels.parent }}
                <select v-model="form.parent_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <option value="">{{ labels.noParent }}</option>
                    <option v-for="category in parentOptions" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
                <span v-if="form.errors.parent_id" class="text-xs text-rose-700">{{ form.errors.parent_id }}</span>
            </label>
            <div class="flex flex-wrap gap-3 sm:col-span-2">
                <button type="submit" :disabled="form.processing" class="rounded-full bg-teal-800 px-5 py-2.5 text-sm font-extrabold text-white disabled:opacity-60">
                    {{ editingId ? labels.update : labels.save }}
                </button>
                <button v-if="editingId" type="button" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700" @click="resetForm">
                    {{ labels.cancel }}
                </button>
            </div>
        </form>

        <p v-if="page.props.errors?.category" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800" role="alert">
            {{ page.props.errors.category }}
        </p>

        <div v-if="categories.length" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[650px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ labels.name }}</th>
                        <th class="px-4 py-3">{{ labels.slug }}</th>
                        <th class="px-4 py-3">{{ labels.parent }}</th>
                        <th class="px-4 py-3">{{ labels.products }}</th>
                        <th class="px-4 py-3">{{ labels.subcategories }}</th>
                        <th class="px-4 py-3">{{ labels.actions }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="category in categories" :key="category.id">
                        <td class="px-4 py-3 font-bold text-slate-900">{{ category.name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ category.slug }}</td>
                        <td class="px-4 py-3">{{ category.parentName ?? labels.noParent }}</td>
                        <td class="px-4 py-3">{{ category.productCount }}</td>
                        <td class="px-4 py-3">{{ category.childCount }}</td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3">
                                <button type="button" class="font-bold text-teal-800 hover:underline" @click="editCategory(category)">
                                    {{ labels.update }}
                                </button>
                                <button type="button" class="font-bold text-rose-700 hover:underline" @click="deleteCategory(category)">
                                    {{ labels.delete }}
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
            {{ labels.empty }}
        </p>
    </section>
</template>
