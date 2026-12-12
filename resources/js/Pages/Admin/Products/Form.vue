<script setup>
import DashboardLayout from '../../../Layouts/DashboardLayout.vue';
import ProductForm from '../../Vendor/Products/Form.vue';

defineOptions({ layout: DashboardLayout });

defineProps({
    categories: { type: Array, required: true },
    submitUrl: { type: String, required: true },
    returnUrl: { type: String, required: true },
    method: { type: String, required: true },
    product: { type: Object, default: null },
    canFeature: { type: Boolean, default: true },
    labels: { type: Object, required: true },
});
</script>

<template>
    <ProductForm
        :categories="categories"
        :submit-url="submitUrl"
        :return-url="returnUrl"
        :method="method"
        :product="product"
        :can-feature="canFeature"
        :labels="labels"
    />
</template>
