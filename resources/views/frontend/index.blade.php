<div x-data="{ 
        activeSlide: 1, 
        slides: [
            { id: 1, title: 'ትልቁ የግብይት ቅናሽ!', desc: 'በሁሉም ኤሌክትሮኒክስ ላይ እስከ 20% ቅናሽ ያግኙ', bg: 'bg-indigo-600', img: '/images/banners/banner1.png' },
            { id: 2, title: 'አዳዲስ ምርቶች ገብተዋል', desc: 'ጥራት ያላቸውን አልባሳት በቅናሽ ዋጋ ይሸምቱ', bg: 'bg-emerald-600', img: '/images/banners/banner2.png' }
        ],
        timer: null
    }" 
    x-init="timer = setInterval(() => { activeSlide = activeSlide === slides.length ? 1 : activeSlide + 1 }, 5000)"
    class="relative overflow-hidden rounded-2xl shadow-xl my-6">

    <!-- Slides Container -->
    <div class="relative h-64 sm:h-80 md:h-96 w-full">
        <template x-for="slide in slides" :key="slide.id">
            <div x-show="activeSlide === slide.id" 
                 x-transition:enter="transition ease-out duration-500"
                 x-transition:enter-start="opacity-0 transform translate-x-full"
                 x-transition:enter-end="opacity-100 transform translate-x-0"
                 x-transition:leave="transition ease-in duration-500"
                 x-transition:leave-start="opacity-100 transform translate-x-0"
                 x-transition:leave-end="opacity-0 transform -translate-x-full"
                 :class="slide.bg"
                 class="absolute inset-0 flex items-center justify-between px-8 md:px-16 text-white">
                
                <div class="max-w-lg">
                    <h2 class="text-3xl md:text-5xl font-extrabold mb-4" x-text="slide.title"></h2>
                    <p class="text-lg md:text-xl mb-6 opacity-90" x-text="slide.desc"></p>
                    <a href="/shop" class="bg-white text-gray-900 font-bold px-6 py-3 rounded-lg shadow hover:bg-gray-100 transition">
                        አሁኑኑ ይሸምቱ
                    </a>
                </div>

                <div class="hidden md:block w-1/3">
                    <img :src="slide.img" alt="Banner Image" class="object-cover rounded-lg shadow-lg">
                </div>
            </div>
        </template>
    </div>

    <!-- Navigation Buttons -->
    <button @click="activeSlide = activeSlide === 1 ? slides.length : activeSlide - 1" 
            class="absolute left-4 top-1/2 -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white p-3 rounded-full backdrop-blur-sm transition">
        ❮
    </button>
    <button @click="activeSlide = activeSlide === slides.length ? 1 : activeSlide + 1" 
            class="absolute right-4 top-1/2 -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white p-3 rounded-full backdrop-blur-sm transition">
        ❯
    </button>

    <!-- Indicators (Dots) -->
    <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex space-x-2">
        <template x-for="slide in slides" :key="slide.id">
            <button @click="activeSlide = slide.id" 
                    :class="activeSlide === slide.id ? 'bg-white w-8' : 'bg-white/50 w-3'" 
                    class="h-3 rounded-full transition-all duration-300"></button>
        </template>
    </div>
</div>