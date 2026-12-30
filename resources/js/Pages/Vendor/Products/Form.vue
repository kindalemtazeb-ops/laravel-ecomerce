<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '../../../Layouts/DashboardLayout.vue';

defineOptions({ layout: DashboardLayout });

const props = defineProps({
    categories: {
        type: Array,
        required: true,
    },
    submitUrl: {
        type: String,
        required: true,
    },
    returnUrl: {
        type: String,
        required: true,
    },
    method: {
        type: String,
        required: true,
    },
    product: {
        type: Object,
        default: null,
    },
    canFeature: {
        type: Boolean,
        default: false,
    },
    labels: {
        type: Object,
        required: true,
    },
});

const quickSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'];
const customSizesInput = ref('');

const form = useForm({
    name: props.product?.name ?? '',
    category_id: props.product?.categoryId ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    sizes: Array.isArray(props.product?.sizes) ? [...props.product.sizes] : [],
    is_ad: props.product?.isAd ?? false,
    image: null,
    images: [],
    removed_gallery_images: [],
});

function toggleSize(size) {
    if (form.sizes.includes(size)) {
        form.sizes = form.sizes.filter((item) => item !== size);
    } else {
        form.sizes = [...form.sizes, size];
    }
}

function addCustomSizes() {
    const parts = customSizesInput.value
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item.length > 0 && item.length <= 40);

    if (!parts.length) {
        return;
    }

    const next = [...form.sizes];
    for (const part of parts) {
        if (!next.includes(part)) {
            next.push(part);
        }
    }
    form.sizes = next;
    customSizesInput.value = '';
}

function toggleRemoveGalleryImage(path) {
    if (form.removed_gallery_images.includes(path)) {
        form.removed_gallery_images = form.removed_gallery_images.filter((item) => item !== path);
    } else {
        form.removed_gallery_images = [...form.removed_gallery_images, path];
    }
}

function setImages(event) {
    form.images = Array.from(event.target.files ?? []);
}

function submit() {
    if (props.method === 'put') {
        form.transform((data) => ({ ...data, _method: 'put' })).post(props.submitUrl, {
            forceFormData: true,
        });

        return;
    }

    form.post(props.submitUrl, { forceFormData: true });
}
</script>

<template>
    <Head :title="labels.pageTitle" />

    <section class="mx-auto grid max-w-3xl gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-black text-slate-950">{{ labels.pageTitle }}</h1>
            <Link :href="returnUrl" class="text-sm font-bold text-teal-800 hover:underline">{{ labels.back }}</Link>
        </header>

        <form class="grid gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" enctype="multipart/form-data" @submit.prevent="submit">
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.name }}
                <input v-model="form.name" type="text" required maxlength="255" class="rounded-lg border border-slate-300 px-3 py-2">
                <span v-if="form.errors.name" class="text-xs text-rose-700">{{ form.errors.name }}</span>
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700 dark:text-slate-200">
                {{ labels.category }}
                <select v-model="form.category_id" required class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100">
                    <option value="">{{ labels.chooseCategory }}</option>
                    <template v-for="category in categories" :key="category.id">
                        <optgroup v-if="category.children?.length" :label="category.name">
                            <option :value="category.id">{{ category.name }}</option>
                            <option
                                v-for="sub in category.children"
                                :key="sub.id"
                                :value="sub.id"
                            >
                                — {{ sub.name }}
                            </option>
                        </optgroup>
                        <option v-else :value="category.id">{{ category.name }}</option>
                    </template>
                </select>
                <span v-if="form.errors.category_id" class="text-xs text-rose-700 dark:text-rose-400">{{ form.errors.category_id }}</span>
            </label>

            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.description }}
                <textarea v-model="form.description" rows="5" class="rounded-lg border border-slate-300 px-3 py-2" />
                <span v-if="form.errors.description" class="text-xs text-rose-700">{{ form.errors.description }}</span>
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    {{ labels.price }}
                    <input v-model="form.price" type="number" min="0" step="0.01" required class="rounded-lg border border-slate-300 px-3 py-2">
                    <span v-if="form.errors.price" class="text-xs text-rose-700">{{ form.errors.price }}</span>
                </label>
                <label class="grid gap-1 text-sm font-semibold text-slate-700">
                    {{ labels.stock }}
                    <input v-model="form.stock" type="number" min="0" step="1" required class="rounded-lg border border-slate-300 px-3 py-2">
                    <span v-if="form.errors.stock" class="text-xs text-rose-700">{{ form.errors.stock }}</span>
                </label>
            </div>

            <div class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                <div>
                    <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                        {{ labels.sizes || 'Sizes / Variants (optional)' }}
                    </span>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ labels.sizesHint || 'Toggle standard sizes or enter custom/footwear sizes separated by commas (e.g., 39, 40, 41). Leave empty if not applicable.' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="size in quickSizes"
                        :key="size"
                        type="button"
                        class="rounded-full border px-3 py-1 text-xs font-bold transition"
                        :class="form.sizes.includes(size)
                            ? 'border-teal-700 bg-teal-700 text-white shadow-2xs dark:border-teal-500 dark:bg-teal-600'
                            : 'border-slate-300 bg-white text-slate-700 hover:border-teal-500 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200'"
                        @click="toggleSize(size)"
                    >
                        {{ size }}
                    </button>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input
                        v-model="customSizesInput"
                        type="text"
                        :placeholder="labels.customSizesPlaceholder || 'e.g. 39, 40, 41, 42 or One Size'"
                        class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                        @keydown.enter.prevent="addCustomSizes"
                    >
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700"
                        @click="addCustomSizes"
                    >
                        {{ labels.addCustomSizes || 'Add' }}
                    </button>
                </div>
                <div v-if="form.sizes.length" class="flex flex-wrap gap-1.5 pt-1">
                    <span
                        v-for="size in form.sizes"
                        :key="`selected-${size}`"
                        class="inline-flex items-center gap-1 rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-bold text-teal-900 dark:bg-teal-900/50 dark:text-teal-200"
                    >
                        {{ size }}
                        <button
                            type="button"
                            class="ml-0.5 text-teal-700 hover:text-rose-700 dark:text-teal-300"
                            :aria-label="`Remove ${size}`"
                            @click="toggleSize(size)"
                        >
                            &times;
                        </button>
                    </span>
                </div>
                <span v-if="form.errors.sizes" class="text-xs text-rose-700 dark:text-rose-400">{{ form.errors.sizes }}</span>
            </div>

            <label v-if="canFeature" class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                <input v-model="form.is_ad" type="checkbox" class="rounded border-slate-300 text-teal-800 focus:ring-teal-700">
                {{ labels.isAd }}
            </label>

            <div v-if="product?.image" class="grid gap-2 text-sm font-semibold text-slate-700">
                {{ labels.currentImage }}
                <img :src="product.image" alt="" class="h-28 w-28 rounded-xl bg-slate-50 object-contain p-2">
            </div>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.image }}
                <input type="file" accept="image/jpeg,image/png,image/gif" class="rounded-lg border border-slate-300 p-2 text-sm" @input="form.image = $event.target.files[0] ?? null">
                <span v-if="form.errors.image" class="text-xs text-rose-700">{{ form.errors.image }}</span>
            </label>
            <div v-if="product?.galleryImages?.length" class="grid gap-2 text-sm font-semibold text-slate-700">
                <span>{{ labels.galleryImages }}</span>
                <div class="flex flex-wrap gap-3">
                    <div
                        v-for="img in product.galleryImages"
                        :key="img.path"
                        class="flex flex-col items-center gap-1 rounded-xl border p-2"
                        :class="form.removed_gallery_images.includes(img.path) ? 'border-rose-300 bg-rose-50 opacity-60' : 'border-slate-200 bg-slate-50'"
                    >
                        <img :src="img.url" alt="" class="h-16 w-16 object-contain">
                        <button
                            type="button"
                            class="text-[11px] font-bold"
                            :class="form.removed_gallery_images.includes(img.path) ? 'text-teal-800' : 'text-rose-700'"
                            @click="toggleRemoveGalleryImage(img.path)"
                        >
                            {{ form.removed_gallery_images.includes(img.path) ? 'Keep' : 'Remove' }}
                        </button>
                    </div>
                </div>
            </div>
            <label class="grid gap-1 text-sm font-semibold text-slate-700">
                {{ labels.galleryImages }}
                <input type="file" accept="image/jpeg,image/png,image/gif" multiple class="rounded-lg border border-slate-300 p-2 text-sm" @change="setImages">
                <span v-if="form.errors.images" class="text-xs text-rose-700">{{ form.errors.images }}</span>
                <span v-if="form.errors['images.0']" class="text-xs text-rose-700">{{ form.errors['images.0'] }}</span>
            </label>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                <Link :href="returnUrl" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    {{ labels.cancel }}
                </Link>
                <button type="submit" :disabled="form.processing" class="rounded-full bg-teal-800 px-5 py-2.5 text-sm font-extrabold text-white disabled:opacity-60">
                    {{ form.processing ? '...' : labels.save }}
                </button>
            </div>
        </form>
    </section>
</template>
