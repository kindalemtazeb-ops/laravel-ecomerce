

import { createInertiaApp, router } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import Alpine from 'alpinejs';
import { useTheme } from './composables/useTheme';
import { translate } from './composables/useI18n';
import { closeAllDrawers, finishProgressBar, initPjax, registerInertiaBootHandler, startProgressBar } from './utils/pjax';

const { isDark, toggleTheme } = useTheme();

function syncThemeToggleButtons() {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', String(isDark.value));
        const label = button.querySelector('[data-theme-label]');
        const icon = button.querySelector('[data-theme-icon]');
        if (label) {
            label.textContent = translate(isDark.value ? 'Light' : 'Dark');
        }
        if (icon) {
            icon.textContent = isDark.value ? '☀️' : '🌙';
        }
    });
}

function bindThemeToggles() {
    syncThemeToggleButtons();
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        if (button.dataset.themeBound === '1') {
            return;
        }
        button.dataset.themeBound = '1';
        button.addEventListener('click', () => {
            toggleTheme();
            syncThemeToggleButtons();
        });
    });
}

function initAjaxUi() {
    bindThemeToggles();
    initCarousels();
}

document.addEventListener('DOMContentLoaded', () => {
    initAjaxUi();
    initPjax();
});

window.addEventListener('habesha:pjax-loaded', () => {
    initAjaxUi();
});

window.addEventListener('habesha:pjax-blade', () => {
    initAjaxUi();
});

let inertiaBooted = false;

function bootInertiaApp() {
    if (inertiaBooted) {
        return;
    }

    if (document.getElementById('app') && document.querySelector('script[data-page]')) {
        inertiaBooted = true;
        router.on('start', () => {
            closeAllDrawers();
            startProgressBar();
        });
        router.on('finish', () => {
            finishProgressBar();
        });

        createInertiaApp({
            progress: false,
            resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
            setup({ el, App, props, plugin }) {
                const vueApp = createApp({ render: () => h(App, props) }).use(plugin);
                vueApp.config.globalProperties.$t = (key, params = {}) => translate(key, params);
                vueApp.mount(el);
            },
        });
    }
}

registerInertiaBootHandler((doc) => {
    const nextScript = doc.querySelector('script[data-page]');
    const nextApp = doc.getElementById('app');
    if (!nextScript || !nextApp) {
        return;
    }

    const pjaxBar = document.getElementById('habesha-pjax-bar');
    document.body.innerHTML = '';
    if (pjaxBar) {
        document.body.appendChild(pjaxBar);
    }
    document.body.className = doc.body?.className || 'font-sans antialiased';
    document.body.appendChild(document.importNode(nextScript, true));
    document.body.appendChild(document.importNode(nextApp, true));
    inertiaBooted = false;
    bootInertiaApp();
});

bootInertiaApp();

window.Alpine = Alpine;

Alpine.start();

function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        if (carousel.dataset.carouselBound === '1') {
            return;
        }
        carousel.dataset.carouselBound = '1';
        const track = carousel.querySelector('[data-carousel-track]');
        const controls = carousel.querySelector('[data-carousel-controls]');
        const previousButton = carousel.querySelector('[data-carousel-prev]');
        const nextButton = carousel.querySelector('[data-carousel-next]');

        if (!track) {
            return;
        }

        if (
            !(track instanceof HTMLElement)
            || !(controls instanceof HTMLElement)
            || !(previousButton instanceof HTMLButtonElement)
            || !(nextButton instanceof HTMLButtonElement)
        ) {
            console.error('Carousel markup is missing its track, controls, or navigation buttons.');

            return;
        }

        track.classList.add('is-carousel-track');
        const carouselItems = Array.from(track.children).filter((item) => item instanceof HTMLElement);
        const indicators = Array.from(carousel.querySelectorAll('[data-carousel-indicator]'));

        const activeSlideIndex = () => carouselItems.reduce((closestIndex, item, index) => {
            const closestItem = carouselItems[closestIndex];

            return Math.abs(item.offsetLeft - track.offsetLeft - track.scrollLeft)
                < Math.abs(closestItem.offsetLeft - track.offsetLeft - track.scrollLeft)
                ? index
                : closestIndex;
        }, 0);

        const updateControls = () => {
            const maxScroll = Math.max(track.scrollWidth - track.clientWidth, 0);
            const scrollPosition = Math.min(Math.max(track.scrollLeft, 0), maxScroll);
            const hasOverflow = maxScroll > 1;
            const shouldShowControls = hasOverflow || carousel.hasAttribute('data-carousel-always-controls');

            controls.classList.toggle('hidden', !shouldShowControls);
            controls.classList.toggle('flex', shouldShowControls);
            previousButton.disabled = scrollPosition <= 1;
            nextButton.disabled = scrollPosition >= maxScroll - 1;

            const currentSlide = activeSlideIndex();
            indicators.forEach((indicator, index) => {
                const isCurrentSlide = index === currentSlide;

                indicator.setAttribute('aria-current', String(isCurrentSlide));
                indicator.classList.toggle('is-active', isCurrentSlide);
            });
        };

        const scrollByViewport = (direction) => {
            const trackStyles = window.getComputedStyle(track);
            const scrollDistance = track.clientWidth
                - Number.parseFloat(trackStyles.paddingLeft)
                - Number.parseFloat(trackStyles.paddingRight);

        track.scrollBy({
            left: direction * scrollDistance,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    };

    previousButton.addEventListener('click', () => scrollByViewport(-1));
    nextButton.addEventListener('click', () => scrollByViewport(1));
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => {
            const item = carouselItems[index];

            if (item instanceof HTMLElement) {
                track.scrollTo({
                    left: item.offsetLeft - carouselItems[0].offsetLeft,
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                });
            }
        });
    });
    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', updateControls);

    const autoplayDelay = Number(carousel.dataset.carouselAutoplay);

    if (
        Number.isFinite(autoplayDelay)
        && autoplayDelay > 0
        && carouselItems.length > 1
        && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        let autoplayTimer;
        let autoplayPaused = false;

        const stopAutoplay = () => {
            window.clearInterval(autoplayTimer);
            autoplayTimer = undefined;
        };

        const startAutoplay = () => {
            stopAutoplay();

            if (autoplayPaused || document.hidden) {
                return;
            }

            autoplayTimer = window.setInterval(() => {
                const nextSlide = (activeSlideIndex() + 1) % carouselItems.length;
                const item = carouselItems[nextSlide];

                if (item instanceof HTMLElement) {
                    track.scrollTo({
                        left: item.offsetLeft - carouselItems[0].offsetLeft,
                        behavior: 'smooth',
                    });
                }
            }, autoplayDelay);
        };

        carousel.addEventListener('pointerenter', () => {
            autoplayPaused = true;
            stopAutoplay();
        });
        carousel.addEventListener('pointerleave', () => {
            autoplayPaused = false;
            startAutoplay();
        });
        carousel.addEventListener('focusin', () => {
            autoplayPaused = true;
            stopAutoplay();
        });
        carousel.addEventListener('focusout', (event) => {
            if (!(event.relatedTarget instanceof Node) || !carousel.contains(event.relatedTarget)) {
                autoplayPaused = false;
                startAutoplay();
            }
        });
        document.addEventListener('visibilitychange', startAutoplay);

        startAutoplay();
    }

        updateControls();
    });
}

const shopFilterToggle = document.querySelector('[data-shop-filter-toggle]');
const shopFilterPanel = document.querySelector('[data-shop-filter-panel]');
const shopCategorySelect = document.getElementById('shop-category');
const shopSubcategorySelect = document.getElementById('shop-subcategory');

if (shopFilterToggle instanceof HTMLButtonElement && shopFilterPanel instanceof HTMLElement) {
    shopFilterToggle.addEventListener('click', () => {
        const isExpanded = shopFilterToggle.getAttribute('aria-expanded') === 'true';

        shopFilterToggle.setAttribute('aria-expanded', String(!isExpanded));
        shopFilterPanel.classList.toggle('hidden', isExpanded);
    });
}

if (shopCategorySelect instanceof HTMLSelectElement && shopSubcategorySelect instanceof HTMLSelectElement) {
    shopCategorySelect.addEventListener('change', () => {
        shopSubcategorySelect.value = '';
    });
}

const storefrontMenuDialog = document.getElementById('storefront-menu-dialog');
const storefrontMenuOpenButton = document.querySelector('[data-storefront-menu-open]');
const storefrontMenuCloseButton = document.querySelector('[data-storefront-menu-close]');

if (
    storefrontMenuDialog instanceof HTMLDialogElement
    && storefrontMenuOpenButton instanceof HTMLButtonElement
    && storefrontMenuCloseButton instanceof HTMLButtonElement
) {
    let previousBodyOverflow = '';
    const mainMenuView = storefrontMenuDialog.querySelector('[data-storefront-menu-view="main"]');
    const menuScrollContainer = storefrontMenuDialog.querySelector('[data-storefront-menu-scroll]');
    let activeCategorySlug = null;

    const showMainMenu = () => {
        if (!(mainMenuView instanceof HTMLElement)) {
            console.error('Storefront menu is missing its main menu view.');

            return;
        }

        storefrontMenuDialog.querySelectorAll('[data-storefront-menu-view="subcategory"]').forEach((view) => {
            if (view instanceof HTMLElement) {
                view.hidden = true;
            }
        });
        mainMenuView.hidden = false;
        storefrontMenuDialog.querySelectorAll('[data-storefront-menu-category-open]').forEach((button) => {
            button.setAttribute('aria-expanded', 'false');
        });
        activeCategorySlug = null;

        if (menuScrollContainer instanceof HTMLElement) {
            menuScrollContainer.scrollTop = 0;
        }
    };

    storefrontMenuOpenButton.addEventListener('click', () => {
        if (storefrontMenuDialog.open) {
            return;
        }

        showMainMenu();
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        storefrontMenuDialog.showModal();
        storefrontMenuOpenButton.setAttribute('aria-expanded', 'true');
    });

    storefrontMenuCloseButton.addEventListener('click', () => storefrontMenuDialog.close());

    storefrontMenuDialog.addEventListener('click', (event) => {
        if (event.target instanceof Element) {
            const categoryButton = event.target.closest('[data-storefront-menu-category-open]');

            if (categoryButton instanceof HTMLButtonElement) {
                const categorySlug = categoryButton.dataset.categorySlug;
                const categoryPanel = Array.from(storefrontMenuDialog.querySelectorAll('[data-storefront-menu-view="subcategory"]'))
                    .find((view) => view instanceof HTMLElement && view.dataset.categorySlug === categorySlug);

                if (!(categoryPanel instanceof HTMLElement) || !(mainMenuView instanceof HTMLElement)) {
                    console.error('Storefront menu is missing a category subcategory panel.');

                    return;
                }

                mainMenuView.hidden = true;
                categoryPanel.hidden = false;
                categoryButton.setAttribute('aria-expanded', 'true');
                activeCategorySlug = categorySlug ?? null;

                if (menuScrollContainer instanceof HTMLElement) {
                    menuScrollContainer.scrollTop = 0;
                }

                categoryPanel.querySelector('[data-storefront-menu-back]')?.focus();

                return;
            }

            const backButton = event.target.closest('[data-storefront-menu-back]');

            if (backButton instanceof HTMLButtonElement) {
                const previousCategorySlug = activeCategorySlug;

                showMainMenu();
                Array.from(storefrontMenuDialog.querySelectorAll('[data-storefront-menu-category-open]'))
                    .find((button) => button instanceof HTMLButtonElement && button.dataset.categorySlug === previousCategorySlug)
                    ?.focus();

                return;
            }
        }

        const bounds = storefrontMenuDialog.getBoundingClientRect();
        const clickedOutsideDrawer = event.clientX < bounds.left
            || event.clientX > bounds.right
            || event.clientY < bounds.top
            || event.clientY > bounds.bottom;

        if (clickedOutsideDrawer) {
            storefrontMenuDialog.close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && storefrontMenuDialog.open) {
            event.preventDefault();
            storefrontMenuDialog.close();
        }
    });

    // The native dialog traps focus and returns it to the trigger when closed.
    storefrontMenuDialog.addEventListener('close', () => {
        showMainMenu();
        document.body.style.overflow = previousBodyOverflow;
        storefrontMenuOpenButton.setAttribute('aria-expanded', 'false');
    });
}

const storeSearchContainer = document.querySelector('[data-store-search]');

if (storeSearchContainer instanceof HTMLElement) {
    const searchForm = storeSearchContainer.querySelector('form');
    const searchInput = storeSearchContainer.querySelector('#store-search');
    const suggestionsPanel = storeSearchContainer.querySelector('#store-search-suggestions');
    const categorySelect = storeSearchContainer.querySelector('#store-category');
    const categoryToggle = storeSearchContainer.querySelector('[data-category-toggle]');
    const categoryMenu = storeSearchContainer.querySelector('#store-category-options');
    const categoryCurrent = storeSearchContainer.querySelector('[data-category-current]');

    if (
        searchForm instanceof HTMLFormElement
        && searchInput instanceof HTMLInputElement
        && suggestionsPanel instanceof HTMLElement
        && categorySelect instanceof HTMLSelectElement
        && categoryToggle instanceof HTMLButtonElement
        && categoryMenu instanceof HTMLElement
        && categoryCurrent instanceof HTMLElement
    ) {
        const recentSearchesKey = 'habeshacart:recent-searches';
        const dismissedSuggestionsKey = 'habeshacart:dismissed-search-suggestions';
        const popularSearches = [
            'electronics',
            'fashion',
            'beauty',
            'kitchen appliances',
            'laptop',
            'mobile',
            'home appliances',
            'shoes',
            'clothing',
            'coffee maker',
        ];

        const readSearchList = (key) => {
            try {
                const storedValue = window.localStorage.getItem(key);

                if (!storedValue) {
                    return [];
                }

                const parsedValue = JSON.parse(storedValue);

                if (!Array.isArray(parsedValue)) {
                    console.error(`Stored search data for "${key}" is not a list.`);

                    return [];
                }

                return parsedValue.filter((term) => typeof term === 'string');
            } catch (error) {
                console.error(`Unable to read stored searches for "${key}".`, error);

                return [];
            }
        };

        const writeSearchList = (key, terms) => {
            try {
                window.localStorage.setItem(key, JSON.stringify(terms));
            } catch (error) {
                console.error(`Unable to save searches for "${key}".`, error);
            }
        };

        const closeSuggestions = () => {
            suggestionsPanel.hidden = true;
            searchInput.setAttribute('aria-expanded', 'false');
        };

        const categoryOptions = Array.from(categoryMenu.querySelectorAll('button[data-category-option]'));

        const closeCategoryMenu = (restoreFocus = false) => {
            categoryMenu.hidden = true;
            categoryToggle.setAttribute('aria-expanded', 'false');

            if (restoreFocus) {
                categoryToggle.focus();
            }
        };

        const syncCategorySelection = () => {
            const selectedOption = categoryOptions.find(
                (option) => option.dataset.categoryValue === categorySelect.value,
            );

            if (selectedOption) {
                categoryCurrent.textContent = selectedOption.dataset.categoryLabel ?? '';
            }

            categoryOptions.forEach((option) => {
                const isSelected = option === selectedOption;
                const checkmark = option.querySelector('[data-category-check]');

                option.setAttribute('aria-selected', String(isSelected));
                option.classList.toggle('bg-teal-50', isSelected);
                option.classList.toggle('font-semibold', isSelected);
                option.classList.toggle('text-teal-800', isSelected);

                if (checkmark instanceof HTMLElement) {
                    checkmark.hidden = !isSelected;
                }
            });
        };

        const renderSearchSection = (title, terms, kind) => {
            if (terms.length === 0) {
                return;
            }

            const section = document.createElement('section');
            const heading = document.createElement('h2');
            const list = document.createElement('ul');

            heading.className = 'px-4 pb-2 pt-3 text-xs font-semibold uppercase tracking-wide text-slate-500';
            heading.textContent = title;
            list.className = 'divide-y divide-slate-100 border-b border-slate-100 last:border-b-0';

            terms.forEach((term) => {
                const item = document.createElement('li');
                const row = document.createElement('div');
                const selectButton = document.createElement('button');
                const removeButton = document.createElement('button');

                item.className = 'px-2';
                row.className = 'flex items-center';
                selectButton.type = 'button';
                selectButton.dataset.searchAction = 'select';
                selectButton.dataset.searchKind = kind;
                selectButton.dataset.searchTerm = term;
                selectButton.className = 'min-w-0 flex-1 rounded-md px-2 py-2.5 text-left text-sm hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700';
                selectButton.textContent = term;
                removeButton.type = 'button';
                removeButton.dataset.searchAction = 'remove';
                removeButton.dataset.searchKind = kind;
                removeButton.dataset.searchTerm = term;
                removeButton.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700';
                removeButton.setAttribute('aria-label', `${storeSearchContainer.dataset.removeLabel}: ${term}`);
                removeButton.textContent = '×';

                row.append(selectButton, removeButton);
                item.append(row);
                list.append(item);
            });

            section.append(heading, list);
            suggestionsPanel.append(section);
        };

        // Keep recent searches and dismissed popular suggestions in separate localStorage lists.
        const renderSuggestions = () => {
            const query = searchInput.value.trim().toLocaleLowerCase();
            const recentSearches = readSearchList(recentSearchesKey);
            const dismissedSuggestions = readSearchList(dismissedSuggestionsKey);
            const matchesQuery = (term) => term.toLocaleLowerCase().includes(query);
            const visibleRecentSearches = recentSearches
                .filter(matchesQuery)
                .slice(0, 5);
            const recentTermSet = new Set(visibleRecentSearches.map((term) => term.toLocaleLowerCase()));
            const visiblePopularSearches = popularSearches
                .filter((term) => !dismissedSuggestions.includes(term))
                .filter((term) => !recentTermSet.has(term.toLocaleLowerCase()))
                .filter(matchesQuery)
                .slice(0, 8);

            suggestionsPanel.replaceChildren();
            renderSearchSection(storeSearchContainer.dataset.recentLabel, visibleRecentSearches, 'recent');
            renderSearchSection(storeSearchContainer.dataset.popularLabel, visiblePopularSearches, 'popular');

            if (suggestionsPanel.childElementCount === 0) {
                const emptyMessage = document.createElement('p');
                emptyMessage.className = 'px-4 py-4 text-sm text-slate-500';
                emptyMessage.textContent = storeSearchContainer.dataset.emptyLabel;
                suggestionsPanel.append(emptyMessage);
            }

            suggestionsPanel.hidden = false;
            searchInput.setAttribute('aria-expanded', 'true');
        };

        searchInput.addEventListener('focus', renderSuggestions);
        searchInput.addEventListener('click', () => {
            if (suggestionsPanel.hidden) {
                renderSuggestions();
            }
        });
        searchInput.addEventListener('focus', () => closeCategoryMenu());
        searchInput.addEventListener('input', () => {
            closeCategoryMenu();
            renderSuggestions();
        });

        categoryToggle.addEventListener('click', () => {
            if (!categoryMenu.hidden) {
                closeCategoryMenu();

                return;
            }

            closeSuggestions();
            categoryMenu.hidden = false;
            categoryToggle.setAttribute('aria-expanded', 'true');
            categoryOptions.find((option) => option.getAttribute('aria-selected') === 'true')?.focus();
        });

        categorySelect.addEventListener('change', () => {
            storeSearchContainer.querySelector('[data-store-search-subcategory]')?.remove();
        });

        categoryMenu.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const option = event.target.closest('button[data-category-option]');

            if (!(option instanceof HTMLButtonElement)) {
                return;
            }

            categorySelect.value = option.dataset.categoryValue ?? '';
            categorySelect.dispatchEvent(new Event('change', { bubbles: true }));
            syncCategorySelection();
            closeCategoryMenu(true);
        });

        categoryMenu.addEventListener('keydown', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const currentOption = event.target.closest('button[data-category-option]');
            const currentIndex = categoryOptions.indexOf(currentOption);
            let nextIndex = currentIndex;

            if (event.key === 'ArrowDown') {
                nextIndex = Math.min(currentIndex + 1, categoryOptions.length - 1);
            } else if (event.key === 'ArrowUp') {
                nextIndex = Math.max(currentIndex - 1, 0);
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = categoryOptions.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            categoryOptions[nextIndex]?.focus();
        });

        suggestionsPanel.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const action = event.target.closest('button[data-search-action]');

            if (!(action instanceof HTMLButtonElement)) {
                return;
            }

            const term = action.dataset.searchTerm;

            if (!term) {
                return;
            }

            if (action.dataset.searchAction === 'select') {
                searchInput.value = term;
                searchForm.requestSubmit();

                return;
            }

            if (action.dataset.searchAction === 'remove') {
                const key = action.dataset.searchKind === 'recent'
                    ? recentSearchesKey
                    : dismissedSuggestionsKey;
                const storedTerms = readSearchList(key);
                const updatedTerms = action.dataset.searchKind === 'recent'
                    ? storedTerms.filter((storedTerm) => storedTerm.toLocaleLowerCase() !== term.toLocaleLowerCase())
                    : [
                        ...storedTerms.filter((storedTerm) => storedTerm.toLocaleLowerCase() !== term.toLocaleLowerCase()),
                        term,
                    ];

                writeSearchList(key, updatedTerms);
                renderSuggestions();
            }
        });

        searchForm.addEventListener('submit', () => {
            const term = searchInput.value.trim();

            if (term) {
                const recentSearches = readSearchList(recentSearchesKey)
                    .filter((recentTerm) => recentTerm.toLocaleLowerCase() !== term.toLocaleLowerCase());

                writeSearchList(recentSearchesKey, [term, ...recentSearches].slice(0, 8));
            }

            closeSuggestions();
            closeCategoryMenu();
        });

        storeSearchContainer.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                if (!categoryMenu.hidden) {
                    event.preventDefault();
                    closeCategoryMenu(true);
                } else if (!suggestionsPanel.hidden) {
                    event.preventDefault();
                    closeSuggestions();
                }
            }
        });

        document.addEventListener('click', (event) => {
            if (event.target instanceof Node && !storeSearchContainer.contains(event.target)) {
                closeSuggestions();
                closeCategoryMenu();
            }
        });

        syncCategorySelection();
        categorySelect.hidden = true;
        categoryToggle.hidden = false;
    }
}

const vendorSecurityPuzzle = document.querySelector('[data-vendor-security-puzzle]');

if (vendorSecurityPuzzle instanceof HTMLElement) {
    const answerInput = vendorSecurityPuzzle.querySelector('#security_answer');
    const stepButtons = vendorSecurityPuzzle.querySelectorAll('[data-security-step]');

    if (!(answerInput instanceof HTMLInputElement) || stepButtons.length === 0) {
        console.error('Vendor security puzzle markup is missing its answer input or arrow controls.');
    } else {
        stepButtons.forEach((button) => {
            if (!(button instanceof HTMLButtonElement)) {
                console.error('Vendor security puzzle controls must be buttons.');

                return;
            }

            button.addEventListener('click', () => {
                const step = Number(button.dataset.securityStep);
                const minimum = Number(answerInput.min);
                const maximum = Number(answerInput.max);
                const parsedValue = Number(answerInput.value);
                const currentValue = Number.isFinite(parsedValue)
                    ? Math.trunc(parsedValue)
                    : minimum;
                const boundedValue = Math.min(maximum, Math.max(minimum, currentValue));
                const nextValue = Math.min(maximum, Math.max(minimum, boundedValue + step));

                answerInput.value = String(nextValue);
                answerInput.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    }
}

document.querySelectorAll('[data-document-upload]').forEach((uploadCard) => {
    if (!(uploadCard instanceof HTMLElement)) {
        return;
    }

    const fileInput = uploadCard.querySelector('input[type="file"]');
    const filenameLabel = uploadCard.parentElement?.querySelector(
        `[data-document-filename="${fileInput instanceof HTMLInputElement ? fileInput.id : ''}"]`,
    );
    const previewImage = uploadCard.parentElement?.querySelector(
        `[data-document-preview="${fileInput instanceof HTMLInputElement ? fileInput.id : ''}"]`,
    );
    const changeButton = uploadCard.querySelector('[data-document-change]');

    if (
        !(fileInput instanceof HTMLInputElement)
        || !(filenameLabel instanceof HTMLElement)
        || !(previewImage instanceof HTMLImageElement)
        || !(changeButton instanceof HTMLButtonElement)
    ) {
        console.error('Business document upload markup is missing its input, filename, or button.');

        return;
    }

    let previewObjectUrl = null;
    const displaySelectedFile = () => {
        const selectedFile = fileInput.files?.[0];

        if (selectedFile) {
            filenameLabel.textContent = selectedFile.name;
            changeButton.textContent = 'Change';
            const documentLabel = fileInput.getAttribute('aria-label');

            if (documentLabel) {
                changeButton.setAttribute('aria-label', `Change ${documentLabel}`);
            }

            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }

            if (selectedFile.type.startsWith('image/')) {
                previewObjectUrl = URL.createObjectURL(selectedFile);
                previewImage.src = previewObjectUrl;
                previewImage.classList.remove('hidden');
            } else {
                previewImage.removeAttribute('src');
                previewImage.classList.add('hidden');
            }
        }
    };

    changeButton.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', displaySelectedFile);

    uploadCard.addEventListener('dragover', (event) => {
        event.preventDefault();
        uploadCard.classList.add('border-indigo-500', 'bg-indigo-50');
    });

    uploadCard.addEventListener('dragleave', (event) => {
        if (event.target === uploadCard) {
            uploadCard.classList.remove('border-indigo-500', 'bg-indigo-50');
        }
    });

    uploadCard.addEventListener('drop', (event) => {
        event.preventDefault();
        uploadCard.classList.remove('border-indigo-500', 'bg-indigo-50');

        const droppedFiles = event.dataTransfer?.files;

        if (!droppedFiles || droppedFiles.length === 0) {
            return;
        }

        const transfer = new DataTransfer();
        transfer.items.add(droppedFiles[0]);
        fileInput.files = transfer.files;
        fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
});

const addressDocumentPanel = document.querySelector('[data-address-document-panel]');

if (addressDocumentPanel instanceof HTMLElement) {
    const addressDocumentInput = addressDocumentPanel.querySelector('#address_document');
    const addressChoiceInputs = document.querySelectorAll(
        'input[name="license_shows_registered_address"]',
    );

    if (!(addressDocumentInput instanceof HTMLInputElement) || addressChoiceInputs.length === 0) {
        console.error('Business address document markup is missing its input or address choice.');
    } else {
        const updateAddressDocumentVisibility = () => {
            const separateAddressDocument = Array.from(addressChoiceInputs).some(
                (input) => input instanceof HTMLInputElement
                    && input.checked
                    && input.value === 'no',
            );

            addressDocumentPanel.classList.toggle('hidden', !separateAddressDocument);
            addressDocumentInput.required = separateAddressDocument
                && addressDocumentPanel.dataset.hasExistingDocument !== 'true';
        };

        addressChoiceInputs.forEach((input) => {
            input.addEventListener('change', updateAddressDocumentVisibility);
        });

        updateAddressDocumentVisibility();
    }
}
