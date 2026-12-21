/**
 * "Load more" of the Collection block. Without JavaScript the button is a link to the next page (?page=N shows the
 * first N pages). With it, the next page is fetched, the block's items are swapped in place, the address is updated
 * (so a reload or a shared link keeps what was loaded) and focus moves to the first new item.
 */
export function initCollections() {
    document.addEventListener('click', async (event) => {
        const link = event.target.closest('[data-collection-more-link]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
            return;
        }

        const section = link.closest('[data-collection]');
        if (!section) {
            return;
        }

        event.preventDefault();
        link.setAttribute('aria-busy', 'true');
        link.classList.add('pointer-events-none', 'opacity-50');

        const url = new URL(link.href);
        url.hash = '';

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' } });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const next = new DOMParser()
                .parseFromString(await response.text(), 'text/html')
                .getElementById(section.id);
            if (!next) {
                throw new Error('Collection not found in the response');
            }

            const before = section.querySelectorAll('[data-collection-item]').length;
            section.querySelector('[data-collection-items]').replaceWith(next.querySelector('[data-collection-items]'));
            section.querySelector('[data-collection-more]')?.remove();
            const more = next.querySelector('[data-collection-more]');
            if (more) {
                section.append(more);
            }

            history.replaceState(history.state, '', url);

            const firstNew = section.querySelectorAll('[data-collection-item]')[before];
            if (firstNew) {
                firstNew.setAttribute('tabindex', '-1');
                firstNew.focus({ preventScroll: true });
            }
        } catch {
            // Fall back to a normal page load.
            window.location.href = link.href;
        }
    });
}
