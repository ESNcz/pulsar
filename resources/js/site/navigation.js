/**
 * Site header behaviour (resources/views/components/site/header.blade.php):
 * shadow once the page is scrolled, desktop dropdowns (arrow button, Escape, click outside) and the mobile menu.
 * Dropdowns also open on hover with CSS alone.
 */
export function initNavigation() {
  const header = document.querySelector('[data-site-header]');

  if (!header) {
    return;
  }

  const onScroll = () => header.toggleAttribute('data-scrolled', window.scrollY > 4);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  const dropdowns = [...header.querySelectorAll('[data-dropdown]')];

  const setOpen = (dropdown, open) => {
    dropdown.toggleAttribute('data-open', open);
    dropdown.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', String(open));
  };

  dropdowns.forEach((dropdown) => {
    dropdown.querySelector('[data-dropdown-toggle]')?.addEventListener('click', () => {
      const open = !dropdown.hasAttribute('data-open');
      dropdowns.forEach((other) => setOpen(other, false));
      setOpen(dropdown, open);
    });

    dropdown.addEventListener('focusout', (event) => {
      if (!dropdown.contains(event.relatedTarget)) {
        setOpen(dropdown, false);
      }
    });
  });

  document.addEventListener('click', (event) => {
    dropdowns.filter((dropdown) => !dropdown.contains(event.target)).forEach((dropdown) => setOpen(dropdown, false));
  });

  const mobileToggle = header.querySelector('[data-mobile-nav-toggle]');
  const mobileNav = document.getElementById('site-mobile-nav');

  const setMobileOpen = (open) => {
    mobileNav.hidden = !open;
    mobileToggle.setAttribute('aria-expanded', String(open));
    mobileToggle.querySelector('[data-icon-open]').toggleAttribute('hidden', open);
    mobileToggle.querySelector('[data-icon-close]').toggleAttribute('hidden', !open);
  };

  mobileToggle?.addEventListener('click', () => setMobileOpen(mobileNav.hidden));

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }

    const open = dropdowns.find((dropdown) => dropdown.hasAttribute('data-open'));

    if (open) {
      setOpen(open, false);
      open.querySelector('[data-dropdown-toggle]')?.focus();
    } else if (mobileNav && !mobileNav.hidden) {
      setMobileOpen(false);
      mobileToggle.focus();
    }
  });

  window.matchMedia('(min-width: 64rem)').addEventListener('change', (query) => query.matches && mobileNav && setMobileOpen(false));
}
