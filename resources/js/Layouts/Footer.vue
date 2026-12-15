<script setup>
import { Link } from '@inertiajs/vue3';

const year = new Date().getFullYear();

defineProps({
    storefront: {
        type: Object,
        required: true,
    },
    user: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <footer class="mt-10 bg-slate-950 text-slate-300">
        <div class="border-b border-slate-800 bg-slate-900 px-4 py-3 text-center text-xs font-semibold text-slate-200">
            {{ storefront.labels.footerTagline }}
        </div>

        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div class="min-w-0">
                <Link
                    :href="storefront.links.home"
                    :aria-label="storefront.labels.home"
                    class="inline-flex rounded-sm text-lg font-black tracking-tight text-white transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                >
                    HABESHA<span class="text-amber-400">CART</span>
                </Link>
                <p class="mt-3 max-w-xs text-sm leading-6 text-slate-400">
                    {{ storefront.labels.footerDescription }}
                </p>
            </div>

            <nav aria-labelledby="footer-shop-heading">
                <h2 id="footer-shop-heading" class="text-sm font-extrabold text-white">
                    {{ storefront.labels.shop }}
                </h2>
                <ul class="mt-3 flex flex-col gap-2 text-sm">
                    <li>
                        <Link
                            :href="storefront.links.shop"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.allProducts }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.cart"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.shoppingCart }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.trackOrder"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.trackOrder }}
                        </Link>
                    </li>
                    <li v-if="user">
                        <Link
                            :href="storefront.links.orders"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.myOrders }}
                        </Link>
                    </li>
                    <li v-else>
                        <Link
                            :href="storefront.links.login"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.signIn }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <nav aria-labelledby="footer-sell-heading">
                <h2 id="footer-sell-heading" class="text-sm font-extrabold text-white">
                    {{ storefront.labels.sellWithUs }}
                </h2>
                <ul class="mt-3 flex flex-col gap-2 text-sm">
                    <li>
                        <Link
                            :href="storefront.links.vendorRegister"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.becomeSeller }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.about"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.aboutHabeshaCart }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.contact"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.contactSupport }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.help"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.helpSupport }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <nav aria-labelledby="footer-information-heading">
                <h2 id="footer-information-heading" class="text-sm font-extrabold text-white">
                    {{ storefront.labels.information }}
                </h2>
                <ul class="mt-3 flex flex-col gap-2 text-sm">
                    <li>
                        <Link
                            :href="storefront.links.privacy"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.privacyPolicy }}
                        </Link>
                    </li>
                    <li>
                        <Link
                            :href="storefront.links.terms"
                            class="inline-flex rounded-sm transition-colors hover:text-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-950"
                        >
                            {{ storefront.labels.termsAndConditions }}
                        </Link>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="border-t border-slate-800 px-4 py-4 text-center text-xs text-slate-500">
            &copy; {{ year }} HabeshaCart. {{ storefront.labels.allRightsReserved }}
        </div>
    </footer>
</template>
