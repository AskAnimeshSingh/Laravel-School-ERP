const toggle = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-menu]');

if (toggle && menu) {
    const setOpen = (open) => {
        menu.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
}

// On small screens a parent menu item opens its sub-items instead of navigating.
const mobile = window.matchMedia('(max-width: 63.99rem)');

document.querySelectorAll('[data-submenu-toggle]').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (!mobile.matches) {
            return;
        }

        event.preventDefault();
        const open = link.parentElement.toggleAttribute('data-open');
        link.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});

// Hero slider. Timing comes from the progress bar animation, so pausing it (keyboard focus) pauses the slideshow.
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const slides = [...slider.querySelectorAll('[data-slide]')];
    const tabs = [...slider.querySelectorAll('[data-slide-to]')];
    let current = 0;
    let touchStart = null;

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
        tabs.forEach((tab, i) => {
            tab.classList.toggle('is-active', i === current);
            tab.toggleAttribute('aria-current', i === current);
        });
    };

    const setPaused = (paused) => slider.classList.toggle('is-paused', paused);

    tabs.forEach((tab, i) => tab.addEventListener('click', () => show(i)));
    slider.addEventListener('animationend', (event) => {
        if (event.animationName === 'hero-progress') {
            show(current + 1);
        }
    });

    slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => show(current - 1));
    slider.querySelector('[data-slider-next]')?.addEventListener('click', () => show(current + 1));

    // Keyboard users get a still slide while they are reading or using it.
    slider.addEventListener('focusin', (event) => setPaused(event.target.matches(':focus-visible')));
    slider.addEventListener('focusout', () => setPaused(false));

    slider.addEventListener('touchstart', (event) => (touchStart = event.touches[0].clientX), { passive: true });
    slider.addEventListener('touchend', (event) => {
        const distance = touchStart === null ? 0 : event.changedTouches[0].clientX - touchStart;

        if (Math.abs(distance) > 50) {
            show(current + (distance < 0 ? 1 : -1));
        }

        touchStart = null;
    });
});
