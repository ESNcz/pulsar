/**
 * A Banner block with several slides: moves to the next slide every few seconds (data-slideshow) and back to the first after the last.
 * It waits while the mouse is over it, while something in it has the keyboard focus and in a hidden tab, and stops with
 * the pause button. Visitors who ask for less motion get it paused. Swiping is the browser's own scrolling.
 */
export function initSlideshows() {
    document.querySelectorAll('[data-slideshow]').forEach(initSlideshow);
}

function initSlideshow(root) {
    const track = root.querySelector('[data-slideshow-track]');
    const slides = [...root.querySelectorAll('[data-slide]')];
    const dots = [...root.querySelectorAll('[data-slideshow-dot]')];
    const pause = root.querySelector('[data-slideshow-pause]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const delay = Number(root.dataset.slideshow) * 1000;

    let current = 0;
    let paused = reducedMotion.matches;
    let hovered = false;
    let timer;
    let settled;

    const show = (index) => {
        current = index;
        // Slides out of view must not be reachable with Tab.
        slides.forEach((slide, i) => (slide.inert = i !== index));
        dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
    };

    const schedule = () => {
        clearTimeout(timer);
        if (!paused) {
            timer = setTimeout(next, delay);
        }
    };

    const goTo = (index) => {
        show(index);
        track.scrollTo({
            left: slides[index].offsetLeft - track.offsetLeft,
            behavior: reducedMotion.matches ? 'instant' : 'smooth',
        });
        schedule();
    };

    const next = () => {
        const waiting = hovered || document.hidden || root.querySelector(':focus-visible') !== null;
        if (waiting) {
            schedule();
        } else {
            goTo((current + 1) % slides.length);
        }
    };

    const setPaused = (value) => {
        paused = value;
        pause.toggleAttribute('data-paused', paused);
        pause.setAttribute('aria-label', paused ? 'Play the slideshow' : 'Pause the slideshow');
        schedule();
    };

    // After a swipe: which slide is it now?
    track.addEventListener('scroll', () => {
        clearTimeout(settled);
        settled = setTimeout(() => {
            const index = Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth));
            if (index !== current) {
                show(index);
                schedule();
            }
        }, 150);
    });

    // Touch has no "leave", so only a mouse counts as hovering.
    root.addEventListener('pointerenter', (event) => (hovered = event.pointerType === 'mouse'));
    root.addEventListener('pointerleave', () => (hovered = false));
    dots.forEach((dot, index) => dot.addEventListener('click', () => goTo(index)));
    pause.addEventListener('click', () => setPaused(!paused));

    root.querySelector('[data-slideshow-controls]').hidden = false;
    show(0);
    setPaused(paused);
}
