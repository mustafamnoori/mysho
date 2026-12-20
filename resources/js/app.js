

const SCROLL_PREFIX = 'myshop-scroll:';
const PENDING_SCROLL_KEY = 'myshop-scroll-pending';

function readJson(key, fallback = null) {
    try {
        const value = sessionStorage.getItem(key);
        return value ? JSON.parse(value) : fallback;
    } catch {
        return fallback;
    }
}

function writeJson(key, value) {
    try {
        sessionStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Session storage can be unavailable in private or restricted browser contexts.
    }
}

function getAdminScroller() {
    return document.querySelector('main.overflow-y-auto') || null;
}

function getCurrentScroll() {
    const scroller = getAdminScroller();

    if (scroller) {
        return {
            x: scroller.scrollLeft,
            y: scroller.scrollTop,
            container: 'admin',
        };
    }

    return {
        x: window.scrollX,
        y: window.scrollY,
        container: 'window',
    };
}

function saveScroll(key = location.href) {
    writeJson(SCROLL_PREFIX + key, getCurrentScroll());
}

function restoreScroll(state) {
    if (! state) {
        return;
    }

    const restore = () => {
        const scroller = state.container === 'admin' ? getAdminScroller() : null;

        if (scroller) {
            scroller.style.scrollBehavior = 'auto';
            scroller.scrollTo({
                left: state.x || 0,
                top: state.y || 0,
                behavior: 'auto',
            });
        } else {
            document.documentElement.style.scrollBehavior = 'auto';
            window.scrollTo({
                left: state.x || 0,
                top: state.y || 0,
                behavior: 'auto',
            });
        }
    };

    requestAnimationFrame(() => {
        restore();
        requestAnimationFrame(restore);
        window.setTimeout(restore, 100);
    });
}

function restoreCurrentPage() {
    if (location.hash === '#products-grid') {
        requestAnimationFrame(() => {
            document.getElementById('products-grid')?.scrollIntoView({
                block: 'start',
                behavior: 'smooth',
            });
        });
        sessionStorage.removeItem(PENDING_SCROLL_KEY);
        return;
    }

    const exactState = readJson(SCROLL_PREFIX + location.href);
    const pendingState = readJson(PENDING_SCROLL_KEY);

    if (exactState) {
        restoreScroll(exactState);
        return;
    }

    if (pendingState) {
        restoreScroll(pendingState);
    }
}

if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

window.addEventListener('load', () => {
    restoreCurrentPage();
    sessionStorage.removeItem(PENDING_SCROLL_KEY);
});

window.addEventListener('pagehide', () => saveScroll());
window.addEventListener('beforeunload', () => saveScroll());

window.addEventListener('popstate', () => {
    restoreCurrentPage();
});

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');

    if (! link || event.defaultPrevented || event.button !== 0) {
        return;
    }

    if (link.target && link.target !== '_self') {
        return;
    }

    const href = link.href;

    if (! href || href.startsWith('javascript:')) {
        return;
    }

    const destination = new URL(href, location.href);

    if (destination.origin !== location.origin) {
        return;
    }

    if (destination.hash && destination.pathname === location.pathname) {
        return;
    }

    const state = getCurrentScroll();
    saveScroll(location.href);
    writeJson(SCROLL_PREFIX + destination.href, state);
    writeJson(PENDING_SCROLL_KEY, state);
});

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }

    const state = getCurrentScroll();
    saveScroll(location.href);
    writeJson(PENDING_SCROLL_KEY, state);

    if (event.target?.matches('form[action*="/products"]')) {
        event.target.action = event.target.action.split('#')[0] + '#products-grid';
    }
});

function setTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
    localStorage.theme = isDark ? 'dark' : 'light';
}

const savedTheme = localStorage.theme;
const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
setTheme(savedTheme || (systemDark ? 'dark' : 'light'));

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        setTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    });
});

const storeSidebar = document.querySelector('[data-store-sidebar-panel]');
const storeSidebarBackdrop = document.querySelector('[data-store-sidebar-backdrop]');
const storeSidebarOpen = document.querySelector('[data-store-sidebar-open]');

function setStoreSidebar(open) {
    if (!storeSidebar || !storeSidebarBackdrop) {
        return;
    }

    storeSidebar.hidden = false;
    storeSidebarBackdrop.hidden = !open;
    storeSidebar.classList.toggle('-translate-x-full', !open);
    storeSidebarOpen?.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('overflow-hidden', open);

    if (!open) {
        window.setTimeout(() => {
            if (storeSidebarBackdrop.hidden) {
                storeSidebar.hidden = true;
            }
        }, 300);
    }
}

storeSidebarOpen?.addEventListener('click', () => setStoreSidebar(true));
document.querySelectorAll('[data-store-sidebar-close], [data-store-sidebar-backdrop]').forEach((button) => {
    button.addEventListener('click', () => setStoreSidebar(false));
});

const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminSidebarBackdrop = document.querySelector('[data-admin-sidebar-backdrop]');

function setAdminSidebar(open) {
    if (!adminSidebar || !adminSidebarBackdrop) {
        return;
    }

    adminSidebar.classList.toggle('translate-x-full', !open);
    adminSidebar.classList.toggle('translate-x-0', open);
    adminSidebarBackdrop.hidden = !open;
}

document.querySelector('[data-admin-sidebar-open]')?.addEventListener('click', () => setAdminSidebar(true));
document.querySelector('[data-admin-sidebar-close]')?.addEventListener('click', () => setAdminSidebar(false));
adminSidebarBackdrop?.addEventListener('click', () => setAdminSidebar(false));

document.querySelectorAll('[data-user-menu-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        const menu = toggle.closest('[data-user-menu]');
        const panel = menu?.querySelector('[data-user-menu-panel]');

        if (!panel) {
            return;
        }

        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-user-menu]').forEach((menu) => {
        if (!menu.contains(event.target)) {
            const panel = menu.querySelector('[data-user-menu-panel]');
            const toggle = menu.querySelector('[data-user-menu-toggle]');

            if (panel) {
                panel.hidden = true;
            }
            toggle?.setAttribute('aria-expanded', 'false');
        }
    });
});

const authModal = document.querySelector('[data-auth-modal]');
const authBackdrop = document.querySelector('[data-auth-backdrop]');

function setAuthModal(open) {
    if (authModal) {
        authModal.hidden = !open;
    }
    if (authBackdrop) {
        authBackdrop.hidden = !open;
    }
}

if (authModal && !authModal.hasAttribute('hidden')) {
    setAuthModal(true);
} else {
    setAuthModal(false);
}

document.querySelectorAll('[data-auth-open]').forEach((button) => {
    button.addEventListener('click', () => {
        setAuthModal(true);
        setAuthTab(button.dataset.authOpen || 'login');
    });
});

document.querySelectorAll('[data-auth-close], [data-auth-backdrop]').forEach((button) => {
    button.addEventListener('click', () => setAuthModal(false));
});

function setAuthTab(tab) {
    document.querySelectorAll('[data-auth-tab]').forEach((button) => {
        const active = button.dataset.authTab === tab;
        button.classList.toggle('border-sheinPink', active);
        button.classList.toggle('text-sheinPink', active);
        button.classList.toggle('border-transparent', !active);
        button.classList.toggle('text-gray-500', !active);
    });

    document.querySelectorAll('[data-auth-panel]').forEach((panel) => {
        panel.hidden = panel.dataset.authPanel !== tab;
    });
}

document.querySelectorAll('[data-auth-tab]').forEach((button) => {
    button.addEventListener('click', () => setAuthTab(button.dataset.authTab));
});

document.querySelectorAll('[data-category-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
        const item = toggle.closest('[data-category-menu]');
        const panel = item?.querySelector('[data-category-panel]');

        if (!panel) {
            return;
        }

        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
});

document.querySelectorAll('[data-delete-account-open]').forEach((button) => {
    button.addEventListener('click', () => {
        if (window.confirm('هل أنت متأكد من حذف الحساب نهائياً؟')) {
            document.querySelector('form[action*="/profile"]')?.requestSubmit();
        }
    });
});

document.querySelectorAll('[data-logout-link]').forEach((link) => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        link.closest('form')?.submit();
    });
});

document.querySelectorAll('[data-native-dropdown]').forEach((dropdown) => {
    const trigger = dropdown.querySelector('[data-native-dropdown-trigger]');
    const panel = dropdown.querySelector('[data-native-dropdown-panel]');

    trigger?.addEventListener('click', (event) => {
        event.stopPropagation();
        if (panel) {
            panel.hidden = !panel.hidden;
        }
    });
});

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-native-dropdown]').forEach((dropdown) => {
        if (!dropdown.contains(event.target)) {
            dropdown.querySelector('[data-native-dropdown-panel]')?.setAttribute('hidden', '');
        }
    });
});

const shippingModal = document.querySelector('[data-shipping-add-modal]');
function setShippingModal(open) {
    if (shippingModal) {
        shippingModal.hidden = !open;
    }
}
document.querySelector('[data-shipping-add-open]')?.addEventListener('click', () => setShippingModal(true));
document.querySelectorAll('[data-shipping-add-close]').forEach((button) => {
    button.addEventListener('click', () => setShippingModal(false));
});

document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
    const images = Array.from(gallery.querySelectorAll('[data-gallery-image]'));
    const thumbnails = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
    let current = 0;

    function show(index) {
        if (images.length === 0) {
            return;
        }

        current = (index + images.length) % images.length;
        images.forEach((image, imageIndex) => {
            image.classList.toggle('opacity-100', imageIndex === current);
            image.classList.toggle('z-10', imageIndex === current);
            image.classList.toggle('opacity-0', imageIndex !== current);
            image.classList.toggle('z-0', imageIndex !== current);
        });
        thumbnails.forEach((thumbnail, thumbnailIndex) => {
            thumbnail.classList.toggle('border-sheinPink', thumbnailIndex === current);
            thumbnail.classList.toggle('shadow-md', thumbnailIndex === current);
        });
    }

    gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(current + 1));
    gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(current - 1));
    thumbnails.forEach((thumbnail, index) => thumbnail.addEventListener('click', () => show(index)));
    show(0);
});

document.querySelector('[data-print-invoice]')?.addEventListener('click', () => window.print());

const shippingSelect = document.getElementById('shipping_zone_select');
const shippingDisplay = document.getElementById('shipping_cost_display');
const grandTotalDisplay = document.getElementById('grand_total_display');
const checkoutBaseTotal = Number(document.body.dataset.checkoutBaseTotal || 0);

function formatIQD(amount) {
    return `${Math.round(amount).toLocaleString('en-US')} د.ع`;
}

function updateCheckoutShipping() {
    if (!shippingSelect || !shippingDisplay || !grandTotalDisplay) {
        return;
    }

    const option = shippingSelect.options[shippingSelect.selectedIndex];
    if (!option || !option.value) {
        shippingDisplay.textContent = 'اختر المحافظة';
        grandTotalDisplay.textContent = formatIQD(checkoutBaseTotal);
        return;
    }

    const cost = Number.parseFloat(option.dataset.cost || 0);
    shippingDisplay.textContent = cost === 0 ? 'مجاني' : formatIQD(cost);
    grandTotalDisplay.textContent = formatIQD(checkoutBaseTotal + cost);
}

shippingSelect?.addEventListener('change', updateCheckoutShipping);
updateCheckoutShipping();

function bindDisclosure(toggleSelector, targetSelector, closeSelector = null) {
    document.querySelectorAll(toggleSelector).forEach((toggle) => {
        const target = document.querySelector(targetSelector);
        if (! target) {
            return;
        }

        toggle.addEventListener('click', () => {
            const isOpen = target.hidden === false;
            target.hidden = isOpen;
            toggle.setAttribute('aria-expanded', String(!isOpen));
        });
    });

    if (closeSelector) {
        document.querySelectorAll(closeSelector).forEach((button) => {
            button.addEventListener('click', () => {
                const target = document.querySelector(targetSelector);
                if (target) {
                    target.hidden = true;
                }
            });
        });
    }
}
