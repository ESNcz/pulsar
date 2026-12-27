/**
 * Gallery block (resources/views/blocks/gallery.blade.php): arrows and dragging with the mouse move the row of images,
 * a click opens an image large. Touch and trackpads scroll the row by themselves.
 */
export function initGalleries() {
    document.querySelectorAll('[data-gallery]').forEach((root) => {
        initRow(root);
        initLargeView(root);
    });
}

function initRow(root) {
    const track = root.querySelector('[data-gallery-track]');
    const items = [...root.querySelectorAll('[data-gallery-item]')];
    const controls = root.querySelector('[data-gallery-controls]');
    const back = root.querySelector('[data-gallery-back]');
    const forward = root.querySelector('[data-gallery-forward]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const end = () => track.scrollWidth - track.clientWidth;
    const start = (item) => item.offsetLeft - items[0].offsetLeft;

    const update = () => {
        controls.hidden = end() <= 1;
        // Not "disabled": the button would lose the keyboard focus at the end of the row.
        back.setAttribute('aria-disabled', String(track.scrollLeft <= 1));
        forward.setAttribute('aria-disabled', String(track.scrollLeft >= end() - 1));
    };

    const scrollTo = (left) => track.scrollTo({ left, behavior: reducedMotion.matches ? 'instant' : 'smooth' });

    // On to the first image that is not fully visible, or at least one image further.
    forward.addEventListener('click', () => {
        const cut = items.find((item) => start(item) + item.offsetWidth > track.scrollLeft + track.clientWidth + 1);
        const following = items.find((item) => start(item) > track.scrollLeft + 1);
        const target = cut && start(cut) > track.scrollLeft + 1 ? cut : following;
        scrollTo(target ? start(target) : end());
    });

    back.addEventListener('click', () => {
        const target = items.find((item) => start(item) >= track.scrollLeft - track.clientWidth - 1 && start(item) < track.scrollLeft - 1);
        scrollTo(target ? start(target) : 0);
    });

    let drag = null;
    let dragged = false;

    track.addEventListener('pointerdown', (event) => {
        dragged = false;
        if (event.pointerType === 'mouse' && event.button === 0) {
            drag = { x: event.clientX, left: track.scrollLeft };
        }
    });

    window.addEventListener('pointermove', (event) => {
        if (drag && (dragged || Math.abs(event.clientX - drag.x) > 5)) {
            dragged = true;
            track.setAttribute('data-dragging', '');
            track.scrollLeft = drag.left - (event.clientX - drag.x);
        }
    });

    const stop = () => {
        drag = null;
        track.removeAttribute('data-dragging');
    };
    window.addEventListener('pointerup', stop);
    window.addEventListener('pointercancel', stop);

    // Letting go of a dragged row is not a click on the image under the mouse.
    track.addEventListener(
        'click',
        (event) => {
            if (dragged && event.detail > 0) {
                event.preventDefault();
                event.stopPropagation();
            }
            dragged = false;
        },
        true,
    );

    track.addEventListener('scroll', update, { passive: true });
    // Also when a lazy image without a known size arrives.
    const observer = new ResizeObserver(update);
    [track, ...items].forEach((element) => observer.observe(element));
    update();
}

function initLargeView(root) {
    const dialog = root.querySelector('[data-gallery-dialog]');
    const links = [...root.querySelectorAll('[data-gallery-item] a')];
    const stage = dialog.querySelector('[data-gallery-stage]');
    const image = dialog.querySelector('[data-gallery-image]');
    const text = dialog.querySelector('[data-gallery-text]');
    const count = dialog.querySelector('[data-gallery-count]');
    const previous = dialog.querySelector('[data-gallery-previous]');
    const next = dialog.querySelector('[data-gallery-next]');
    const thumbs = dialog.querySelector('[data-gallery-thumbs]');
    const thumb = dialog.querySelector('[data-gallery-thumb]');
    const at = (index) => (index + links.length) % links.length;

    let current = 0;

    const load = (target, index) => {
        target.sizes = '100vw';
        target.srcset = links[index].querySelector('img').srcset;
        target.src = links[index].href;
    };

    const show = (index) => {
        current = at(index);
        const { alt } = links[current].querySelector('img');

        // Not the previous photo above the text of this one while it loads.
        image.setAttribute('data-loading', '');
        load(image, current);
        image.alt = alt;
        text.textContent = alt;
        count.textContent = `${current + 1} of ${links.length}`;

        [...thumbs.children].forEach((button, i) => button.setAttribute('aria-current', String(i === current)));
        centreThumb();

        // The neighbours are probably next.
        [at(current + 1), at(current - 1)].forEach((neighbour) => load(new Image(), neighbour));
    };

    // Not scrollIntoView(): it may also scroll the page.
    const centreThumb = () => {
        const button = thumbs.children[current];
        if (button) {
            thumbs.scrollLeft = button.offsetLeft - thumbs.offsetLeft - (thumbs.clientWidth - button.offsetWidth) / 2;
        }
    };

    ['load', 'error'].forEach((type) => image.addEventListener(type, () => image.removeAttribute('data-loading')));

    // Made when the large view opens for the first time, so they load nothing before.
    const addThumbs = () => {
        if (links.length < 2 || thumbs.children.length > 0) {
            return;
        }
        links.forEach((link, index) => {
            const button = thumb.content.firstElementChild.cloneNode(true);
            const small = link.querySelector('img');
            const picture = button.querySelector('img');
            picture.style.objectPosition = small.style.objectPosition;
            picture.sizes = '4rem';
            picture.srcset = small.srcset;
            picture.src = small.src;
            button.setAttribute('aria-label', `Image ${index + 1}${small.alt ? `: ${small.alt}` : ''}`);
            button.addEventListener('click', () => show(index));
            thumbs.append(button);
        });
        thumbs.hidden = false;
    };

    links.forEach((link, index) =>
        link.addEventListener('click', (event) => {
            // A new tab or window was asked for.
            if (event.metaKey || event.ctrlKey || event.shiftKey) {
                return;
            }
            event.preventDefault();
            addThumbs();
            dialog.showModal();
            show(index);
        }),
    );

    [previous, next, count].forEach((element) => (element.hidden = links.length < 2));
    previous.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));
    dialog.querySelector('[data-gallery-close]').addEventListener('click', () => dialog.close());

    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') {
            show(current - 1);
        } else if (event.key === 'ArrowRight') {
            show(current + 1);
        }
    });

    // Swipe to the next image; a click beside the image closes (Escape does it by itself).
    let from = null;
    let swiped = false;
    stage.addEventListener('pointerdown', (event) => {
        from = event.isPrimary ? event.clientX : null;
        swiped = false;
    });
    stage.addEventListener('pointerup', (event) => {
        const distance = from === null ? 0 : event.clientX - from;
        from = null;
        if (Math.abs(distance) > 50) {
            swiped = true;
            show(current + (distance < 0 ? 1 : -1));
        }
    });
    stage.addEventListener('pointercancel', () => (from = null));
    stage.addEventListener('click', (event) => {
        if (event.target === stage && !swiped) {
            dialog.close();
        }
    });

    // Back in the page, the row shows the image that was open last.
    dialog.addEventListener('close', () => links[current].focus());
}
