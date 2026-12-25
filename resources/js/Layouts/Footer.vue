<script setup>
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

function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <footer class="mt-10 bg-[#131A22] text-slate-300">
        <button
            type="button"
            class="block w-full bg-[#37475A] px-4 py-3 text-center text-xs font-semibold text-white transition hover:bg-[#485769] focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
            @click="scrollToTop"
        >
            {{ $t('Back to top') }}
        </button>

        <div class="mx-auto flex max-w-7xl flex-col items-center justify-center gap-3 px-4 py-6 text-center text-xs sm:px-6 lg:px-8">
            <nav aria-label="Footer navigation" class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
                <a
                    :href="storefront.links.vendorRegister"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.becomeSeller }}
                </a>
                <a
                    :href="storefront.links.about"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.aboutHabeshaCart }}
                </a>
                <a
                    :href="storefront.links.contact"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.contactSupport }}
                </a>
                <a
                    :href="storefront.links.help"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.helpSupport }}
                </a>
                <a
                    :href="storefront.links.privacy"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.privacyPolicy }}
                </a>
                <a
                    :href="storefront.links.terms"
                    class="transition-colors hover:text-amber-300 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                >
                    {{ storefront.labels.termsAndConditions }}
                </a>
            </nav>

            <p class="text-xs text-slate-400">
                &copy; {{ year }} HabeshaCart. {{ storefront.labels.allRightsReserved }}
            </p>
        </div>
    </footer>
</template>
