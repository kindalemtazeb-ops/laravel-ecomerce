

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Keep the grid fallback for no-JavaScript users and expose controls only when scrolling is needed.
document.querySelectorAll('[data-carousel]').forEach((carousel) => {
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

    const updateControls = () => {
        const maxScroll = Math.max(track.scrollWidth - track.clientWidth, 0);
        const scrollPosition = Math.min(Math.max(track.scrollLeft, 0), maxScroll);
        const hasOverflow = maxScroll > 1;
        const shouldShowControls = hasOverflow || carousel.hasAttribute('data-carousel-always-controls');

        controls.classList.toggle('hidden', !shouldShowControls);
        controls.classList.toggle('flex', shouldShowControls);
        previousButton.disabled = scrollPosition <= 1;
        nextButton.disabled = scrollPosition >= maxScroll - 1;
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
    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', updateControls);

    updateControls();
});

const storefrontMenuDialog = document.getElementById('storefront-menu-dialog');
const storefrontMenuOpenButton = document.querySelector('[data-storefront-menu-open]');
const storefrontMenuCloseButton = document.querySelector('[data-storefront-menu-close]');

if (
    storefrontMenuDialog instanceof HTMLDialogElement
    && storefrontMenuOpenButton instanceof HTMLButtonElement
    && storefrontMenuCloseButton instanceof HTMLButtonElement
) {
    let previousBodyOverflow = '';

    storefrontMenuOpenButton.addEventListener('click', () => {
        if (storefrontMenuDialog.open) {
            return;
        }

        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        storefrontMenuDialog.showModal();
        storefrontMenuOpenButton.setAttribute('aria-expanded', 'true');
    });

    storefrontMenuCloseButton.addEventListener('click', () => storefrontMenuDialog.close());

    storefrontMenuDialog.addEventListener('click', (event) => {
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
        document.body.style.overflow = previousBodyOverflow;
        storefrontMenuOpenButton.setAttribute('aria-expanded', 'false');
    });
}
