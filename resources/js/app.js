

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

    const scroller = state.container === 'admin' ? getAdminScroller() : null;
    const root = document.documentElement;

    const restore = () => {
        if (scroller) {
            scroller.style.scrollBehavior = 'auto';
            scroller.scrollTo({
                left: state.x || 0,
                top: state.y || 0,
                behavior: 'auto',
            });
        } else {
            root.style.scrollBehavior = 'auto';
            window.scrollTo({
                left: state.x || 0,
                top: state.y || 0,
                behavior: 'auto',
            });
        }
    };

    restore();
    requestAnimationFrame(restore);
    window.setTimeout(() => {
        restore();

        // نعيد التمرير الناعم بعد انتهاء الاستعادة.
        if (scroller) {
            scroller.style.scrollBehavior = '';
        } else {
            root.style.scrollBehavior = '';
        }
    }, 120);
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

    if (destination.hash && destination.pathname === location.pathname && destination.search === location.search) {
        return;
    }

    const state = getCurrentScroll();
    saveScroll(location.href);

    if (destination.pathname === location.pathname) {
        // نفس الصفحة (فلاتر/ترقيم): نحافظ على الموضع ونعتمد على #products-grid.
        writeJson(SCROLL_PREFIX + destination.href, state);
        writeJson(PENDING_SCROLL_KEY, state);
    } else {
        // الانتقال إلى صفحة جديدة يبدأ من الأعلى مثل المتاجر الاحترافية.
        try {
            sessionStorage.removeItem(SCROLL_PREFIX + destination.href);
        } catch {
            // تجاهل تعذّر الوصول إلى sessionStorage.
        }
        writeJson(PENDING_SCROLL_KEY, { x: 0, y: 0, container: 'window' });
    }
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
const storeSidebarOpeners = Array.from(document.querySelectorAll('[data-store-sidebar-open]'));

function setStoreSidebar(open) {
    if (!storeSidebar || !storeSidebarBackdrop) {
        return;
    }

    storeSidebar.hidden = false;
    storeSidebarBackdrop.hidden = !open;
    storeSidebar.classList.toggle('-translate-x-full', !open);
    storeSidebarOpeners.forEach((button) => button.setAttribute('aria-expanded', String(open)));
    document.body.classList.toggle('overflow-hidden', open);

    if (!open) {
        window.setTimeout(() => {
            if (storeSidebarBackdrop.hidden) {
                storeSidebar.hidden = true;
            }
        }, 300);
    }
}

storeSidebarOpeners.forEach((button) => {
    button.addEventListener('click', () => setStoreSidebar(true));
});
document.querySelectorAll('[data-store-sidebar-close], [data-store-sidebar-backdrop]').forEach((button) => {
    button.addEventListener('click', () => setStoreSidebar(false));
});

// قائمة الأقسام المنسدلة (Mega Menu) في الهيدر
document.querySelectorAll('[data-store-mega]').forEach((mega) => {
    const toggle = mega.querySelector('[data-store-mega-toggle]');
    const panel = mega.querySelector('[data-store-mega-panel]');
    const chevron = mega.querySelector('[data-store-mega-chevron]');

    if (!toggle || !panel) {
        return;
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        chevron?.classList.toggle('rotate-180', open);
    };

    toggle.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(panel.hidden);
    });

    document.addEventListener('click', (event) => {
        if (!mega.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
});

// درج الفلاتر على الجوال والأجهزة اللوحية
const filtersPanel = document.querySelector('[data-filters-panel]');
const filtersBackdrop = document.querySelector('[data-filters-backdrop]');

function setFiltersOpen(open) {
    if (!filtersPanel || !filtersBackdrop) {
        return;
    }

    filtersPanel.classList.toggle('is-open', open);
    filtersBackdrop.hidden = !open;
    document.body.classList.toggle('overflow-hidden', open);

    if (open) {
        filtersPanel.querySelector('select, input, button')?.focus({ preventScroll: true });
    }
}

document.querySelectorAll('[data-filters-toggle]').forEach((button) => {
    button.addEventListener('click', () => setFiltersOpen(true));
});

document.querySelectorAll('[data-filters-close], [data-filters-backdrop]').forEach((button) => {
    button.addEventListener('click', () => setFiltersOpen(false));
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setFiltersOpen(false);
    }
});

// ظل الهيدر عند التمرير + زر العودة للأعلى
const storeNav = document.querySelector('.modern-store-nav');
const backToTop = document.querySelector('[data-back-to-top]');

const syncStoreScroll = () => {
    storeNav?.classList.toggle('is-scrolled', window.scrollY > 8);

    if (backToTop) {
        backToTop.hidden = window.scrollY < 480;
    }
};

window.addEventListener('scroll', syncStoreScroll, { passive: true });
syncStoreScroll();

backToTop?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});

const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminSidebarBackdrop = document.querySelector('[data-admin-sidebar-backdrop]');
const adminSidebarNav = adminSidebar?.querySelector('[data-admin-sidebar-nav]');

// تمرير قائمة لوحة التحكم بعجلة الماوس أياً كان مكان المؤشر فوق الشريط الجانبي
if (adminSidebar && adminSidebarNav) {
    adminSidebar.addEventListener('wheel', (event) => {
        if (event.defaultPrevented || event.ctrlKey || Math.abs(event.deltaY) <= Math.abs(event.deltaX)) {
            return;
        }

        const maxScroll = adminSidebarNav.scrollHeight - adminSidebarNav.clientHeight;

        if (maxScroll <= 0) {
            return;
        }

        const unit = event.deltaMode === 1
            ? 16
            : event.deltaMode === 2
                ? adminSidebarNav.clientHeight
                : 1;
        const next = Math.min(maxScroll, Math.max(0, adminSidebarNav.scrollTop + event.deltaY * unit));

        adminSidebarNav.scrollTop = next;
        // نمنع تمرير محتوى الصفحة خلف القائمة عند الوصول إلى أول أو آخر رابط
        event.preventDefault();
    }, { passive: false });
}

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
    setAuthTab(authModal.dataset.authInitialTab || 'login');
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

document.querySelectorAll('[data-modal-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = document.getElementById(button.dataset.modalOpen);

        if (! modal) {
            return;
        }

        modal.hidden = false;
        modal.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    });
});

document.querySelectorAll('[data-modal-close]').forEach((element) => {
    element.addEventListener('click', () => {
        const modal = element.closest('[data-native-modal]');

        if (modal) {
            modal.hidden = true;
        }
    });
});

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (! window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((field) => {
    field.addEventListener('change', () => field.form?.requestSubmit());
});

const checkoutForm = document.querySelector('form[action*="/checkout"]');
const checkoutSubmit = checkoutForm?.querySelector('[data-checkout-submit]');

checkoutForm?.addEventListener('submit', (event) => {
    const submitter = event.submitter;

    if (! submitter || submitter !== checkoutSubmit) {
        return;
    }

    if (checkoutSubmit.disabled) {
        event.preventDefault();
        return;
    }

    checkoutSubmit.disabled = true;
    checkoutSubmit.classList.add('opacity-70', 'cursor-not-allowed');
    checkoutSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري تأكيد الطلب...';
});

// ننظّف رابط الفلاتر من الحقول الفارغة (category=&size=... تصبح category فقط).
document.querySelectorAll('form[data-filter-form]').forEach((form) => {
    form.addEventListener('formdata', (event) => {
        for (const [name, value] of Array.from(event.formData.entries())) {
            if (value === '') {
                event.formData.delete(name);
            }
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

    gallery.querySelector('[data-gallery-next]')?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        show(current + 1);
    });
    gallery.querySelector('[data-gallery-prev]')?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        show(current - 1);
    });
    thumbnails.forEach((thumbnail, index) => thumbnail.addEventListener('click', (event) => {
        event.preventDefault();
        show(index);
    }));
    show(0);
});

document.querySelectorAll('[data-hero-slider]').forEach((slider) => {
    const slides = Array.from(slider.querySelectorAll('[data-hero-slide]'));
    const container = slider.parentElement;
    const dots = Array.from(container.querySelectorAll('[data-hero-dot]'));

    if (slides.length < 2) {
        return;
    }

    let active = 0;

    const setActive = (index) => {
        active = Math.min(Math.max(index, 0), slides.length - 1);

        dots.forEach((dot, dotIndex) => {
            const isActive = dotIndex === active;
            dot.classList.toggle('bg-white', isActive);
            dot.classList.toggle('bg-white/50', !isActive);
            dot.setAttribute('aria-current', String(isActive));
        });
    };

    const goTo = (index) => {
        const target = slides[((index % slides.length) + slides.length) % slides.length];

        target.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    setActive(slides.indexOf(entry.target));
                }
            });
        }, { root: slider, threshold: 0.6 });

        slides.forEach((slide) => observer.observe(slide));
    }

    Array.from(container.querySelectorAll('[data-hero-prev]')).forEach((button) => {
        button.addEventListener('click', () => goTo(active - 1));
    });

    Array.from(container.querySelectorAll('[data-hero-next]')).forEach((button) => {
        button.addEventListener('click', () => goTo(active + 1));
    });

    dots.forEach((dot, index) => dot.addEventListener('click', () => goTo(index)));

    setActive(0);
});

document.querySelector('[data-print-invoice]')?.addEventListener('click', () => window.print());

const shippingSelect = document.getElementById('shipping_zone_select');
const shippingDisplay = document.getElementById('shipping_cost_display');
const grandTotalDisplay = document.getElementById('grand_total_display');
const checkoutBaseTotal = Number(document.body.dataset.checkoutBaseTotal || 0);
const giftCardBalance = Number(document.body.dataset.giftCardBalance || 0);
const freeShippingCoupon = document.body.dataset.couponFreeShipping === '1';
const giftCardDiscountRow = document.querySelector('[data-gift-card-discount-row]');
const giftCardDiscountDisplay = document.querySelector('[data-gift-card-discount-display]');
const pointsWidget = document.querySelector('[data-points-widget]');
let checkoutPointsDiscount = 0;

function formatIQD(amount) {
    return `${Math.round(amount).toLocaleString('en-US')} د.ع`;
}

function currentShippingCost() {
    if (!shippingSelect) {
        return 0;
    }

    const option = shippingSelect.options[shippingSelect.selectedIndex];

    if (!option || !option.value) {
        return null;
    }

    return Number.parseFloat(option.dataset.cost || 0);
}

function renderCheckoutTotals() {
    if (!shippingSelect || !shippingDisplay || !grandTotalDisplay) {
        return;
    }

    const rawCost = currentShippingCost();
    const cost = freeShippingCoupon ? 0 : rawCost;
    const afterPoints = Math.max(0, checkoutBaseTotal - checkoutPointsDiscount);
    const beforeGiftCard = cost === null ? afterPoints : afterPoints + cost;
    const giftCardDiscount = Math.min(giftCardBalance, beforeGiftCard);

    if (giftCardDiscountRow) {
        giftCardDiscountRow.hidden = giftCardDiscount <= 0;
    }

    if (giftCardDiscountDisplay) {
        giftCardDiscountDisplay.textContent = `- ${formatIQD(giftCardDiscount)}`;
    }

    if (freeShippingCoupon) {
        shippingDisplay.textContent = 'مجاني (كوبون)';
    } else {
        shippingDisplay.textContent = cost === null
            ? 'اختر المحافظة'
            : (cost === 0 ? 'مجاني' : formatIQD(cost));
    }

    grandTotalDisplay.textContent = formatIQD(Math.max(0, beforeGiftCard - giftCardDiscount));
}

function updateCheckoutShipping() {
    renderCheckoutTotals();
}

shippingSelect?.addEventListener('change', updateCheckoutShipping);
updateCheckoutShipping();

/* --------------------------------------------------------------------------
   نقاط الولاء: حساب خصم النقاط والنقاط المكتسبة وتحديث الإجمالي في صفحة الدفع
   -------------------------------------------------------------------------- */

if (pointsWidget) {
    const pointsInput = pointsWidget.querySelector('[data-points-input]');
    const maxButton = pointsWidget.querySelector('[data-points-max]');
    const valuePreview = pointsWidget.querySelector('[data-points-value-preview]');
    const earnPreview = pointsWidget.querySelector('[data-points-earn-preview]');
    const discountRow = document.querySelector('[data-points-discount-row]');
    const discountDisplay = document.querySelector('[data-points-discount-display]');
    const usedLabel = document.querySelector('[data-points-used-label]');
    const pointValue = Number(pointsWidget.dataset.pointValue || 0);
    const earnRate = Number(pointsWidget.dataset.earnRate || 0);
    const baseTotal = Number(pointsWidget.dataset.baseTotal || checkoutBaseTotal || 0);
    const maxPoints = Math.max(0, Number.parseInt(pointsWidget.dataset.maxPoints || '0', 10) || 0);

    const syncPoints = (clampValue = false) => {
        if (!pointsInput) {
            return;
        }

        let points = Number.parseInt(pointsInput.value || '0', 10);

        if (! Number.isFinite(points) || points < 0) {
            points = 0;
        }

        if (points > maxPoints) {
            points = maxPoints;

            if (clampValue) {
                pointsInput.value = String(points);
            }
        }

        const discount = Math.min(baseTotal, Math.round(points * pointValue * 100) / 100);
        const afterPoints = Math.max(0, baseTotal - discount);
        const estimatedEarn = Math.floor((afterPoints / 1000) * earnRate);

        checkoutPointsDiscount = discount;

        if (valuePreview) {
            valuePreview.textContent = Math.round(discount).toLocaleString('en-US');
        }

        if (earnPreview) {
            earnPreview.textContent = estimatedEarn.toLocaleString('en-US');
        }

        if (discountRow) {
            discountRow.hidden = discount <= 0;
        }

        if (discountDisplay) {
            discountDisplay.textContent = `- ${formatIQD(discount)}`;
        }

        if (usedLabel) {
            usedLabel.textContent = points.toLocaleString('en-US');
        }

        renderCheckoutTotals();
    };

    pointsInput?.addEventListener('input', () => syncPoints(false));
    pointsInput?.addEventListener('change', () => syncPoints(true));
    maxButton?.addEventListener('click', () => {
        if (pointsInput) {
            pointsInput.value = String(maxPoints);
        }

        syncPoints(true);
    });

    syncPoints(false);
}

/* --------------------------------------------------------------------------
   لوحة الإدارة: حقول الكوبون الديناميكية (نوع الخصم ونطاق التطبيق)
   -------------------------------------------------------------------------- */

(() => {
    const typeSelect = document.querySelector('[data-coupon-type]');

    if (! typeSelect) {
        return;
    }

    const valueField = document.querySelector('[data-coupon-value-field]');
    const valueInput = document.querySelector('[data-coupon-value-input]');
    const valueUnit = document.querySelector('[data-coupon-value-unit]');
    const freeShippingHint = document.querySelector('[data-coupon-free-shipping-hint]');
    const scopeSelect = document.querySelector('[data-coupon-scope]');
    const scopePanels = Array.from(document.querySelectorAll('[data-coupon-scope-panel]'));

    const syncType = () => {
        const type = typeSelect.value;
        const isFree = type === 'free_shipping';

        if (valueField) {
            valueField.hidden = isFree;
        }

        if (valueInput) {
            valueInput.required = ! isFree;
        }

        if (valueUnit) {
            valueUnit.textContent = type === 'percent' ? '%' : 'د.ع';
        }

        if (freeShippingHint) {
            freeShippingHint.hidden = ! isFree;
        }
    };

    const syncScope = () => {
        if (! scopeSelect) {
            return;
        }

        scopePanels.forEach((panel) => {
            panel.hidden = panel.dataset.couponScopePanel !== scopeSelect.value;
        });
    };

    typeSelect.addEventListener('change', syncType);
    scopeSelect?.addEventListener('change', syncScope);

    syncType();
    syncScope();
})();

/* --------------------------------------------------------------------------
   لوحة الإدارة: محرر الصلاحيات المفصل (الأدوار والموظفون)
   -------------------------------------------------------------------------- */

(() => {
    const syncEditor = (editor) => {
        if (! editor) {
            return;
        }

        const checkboxes = Array.from(editor.querySelectorAll('[data-permission-checkbox]'));
        const groups = Array.from(editor.querySelectorAll('[data-permission-group]'));
        const scope = editor.closest('[data-staff-permissions]') || editor.closest('form') || document;
        const countEl = scope.querySelector('[data-permissions-count]');
        const enabled = checkboxes.filter((checkbox) => ! checkbox.disabled);
        const checkedCount = enabled.filter((checkbox) => checkbox.checked).length;

        if (countEl) {
            countEl.textContent = String(checkedCount);
        }

        groups.forEach((group) => {
            const boxes = Array.from(group.querySelectorAll('[data-permission-checkbox]'));
            const checked = boxes.filter((checkbox) => checkbox.checked).length;
            const toggle = group.querySelector('[data-group-toggle]');
            const counter = group.querySelector('[data-group-checked]');

            if (counter) {
                counter.textContent = String(checked);
            }

            if (toggle) {
                toggle.checked = boxes.length > 0 && checked === boxes.length;
                toggle.indeterminate = checked > 0 && checked < boxes.length;
                toggle.disabled = boxes.every((checkbox) => checkbox.disabled);
            }
        });
    };

    const editors = Array.from(document.querySelectorAll('[data-permissions-editor]'));

    editors.forEach((editor) => {
        const scope = editor.closest('[data-staff-permissions]') || editor.closest('form') || document;
        const setAll = (checked) => {
            editor.querySelectorAll('[data-permission-checkbox]').forEach((checkbox) => {
                if (! checkbox.disabled) {
                    checkbox.checked = checked;
                }
            });
            syncEditor(editor);
        };

        editor.addEventListener('change', (event) => {
            const target = event.target;

            if (target instanceof HTMLInputElement && target.matches('[data-group-toggle]')) {
                const group = target.closest('[data-permission-group]');

                if (group) {
                    group.querySelectorAll('[data-permission-checkbox]').forEach((checkbox) => {
                        if (! checkbox.disabled) {
                            checkbox.checked = target.checked;
                        }
                    });
                }
            }

            syncEditor(editor);
        });

        const selectAll = scope.querySelector('[data-select-all-permissions]');
        const clearAll = scope.querySelector('[data-clear-all-permissions]');

        if (selectAll) {
            selectAll.addEventListener('click', () => setAll(true));
        }

        if (clearAll) {
            clearAll.addEventListener('click', () => setAll(false));
        }

        editor._syncPermissions = () => syncEditor(editor);
        syncEditor(editor);
    });

    const form = document.querySelector('[data-staff-form]');

    if (! form) {
        return;
    }

    const roleSelect = form.querySelector('[data-staff-role]');

    if (! roleSelect) {
        return;
    }

    const permissionsBox = form.querySelector('[data-staff-permissions]');
    const adminNote = form.querySelector('[data-staff-admin-note]');
    const modeBox = form.querySelector('[data-staff-mode-box]');
    const modeRadios = Array.from(form.querySelectorAll('[data-permission-mode]'));
    const editor = form.querySelector('[data-permissions-editor]');
    const checkboxes = Array.from(form.querySelectorAll('[data-permission-checkbox]'));
    const descriptions = Array.from(form.querySelectorAll('[data-role-description]'));

    let defaults = {};

    try {
        defaults = JSON.parse(form.dataset.roleDefaults || '{}');
    } catch (error) {
        defaults = {};
    }

    const syncRole = (resetPermissions) => {
        const role = roleSelect.value;
        const isAdmin = role === 'admin';
        const selectedMode = modeRadios.find((radio) => radio.checked);
        const useCustom = ! isAdmin && selectedMode && selectedMode.value === 'custom';

        if (modeBox) {
            modeBox.hidden = isAdmin;
        }

        if (adminNote) {
            adminNote.hidden = ! isAdmin;
        }

        if (permissionsBox) {
            permissionsBox.hidden = ! useCustom;
        }

        descriptions.forEach((description) => {
            description.hidden = description.dataset.roleDescription !== role;
        });

        if (! isAdmin && resetPermissions) {
            const allowed = new Set(Array.isArray(defaults[role]) ? defaults[role] : []);

            checkboxes.forEach((checkbox) => {
                checkbox.checked = allowed.has(checkbox.value);
            });
        }

        if (editor) {
            editor.querySelectorAll('[data-permission-checkbox], [data-group-toggle]').forEach((checkbox) => {
                checkbox.disabled = ! useCustom;
            });

            if (typeof editor._syncPermissions === 'function') {
                editor._syncPermissions();
            }
        }
    };

    roleSelect.addEventListener('change', () => syncRole(true));
    modeRadios.forEach((radio) => radio.addEventListener('change', () => syncRole(false)));
    syncRole(false);
})();

/* --------------------------------------------------------------------------
   دفتر العناوين: اختيار عنوان محفوظ أو إدخال عنوان جديد في صفحة الدفع
   -------------------------------------------------------------------------- */

(() => {
    const checkoutAddress = document.querySelector('[data-checkout-address]');

    if (! checkoutAddress) {
        return;
    }

    const manualPanel = checkoutAddress.querySelector('[data-checkout-manual]');
    const radios = Array.from(checkoutAddress.querySelectorAll('input[name="address_id"]'));
    const manualFields = manualPanel
        ? Array.from(manualPanel.querySelectorAll('input, select, textarea'))
        : [];

    const sync = () => {
        const selected = radios.find((radio) => radio.checked) || null;
        const useManual = ! selected || selected.value === '';

        if (manualPanel) {
            manualPanel.hidden = ! useManual;
        }

        manualFields.forEach((field) => {
            field.disabled = ! useManual;
        });

        if (! useManual && shippingSelect) {
            shippingSelect.value = selected.dataset.addressZone || '';
            updateCheckoutShipping();
        }
    };

    radios.forEach((radio) => radio.addEventListener('change', sync));
    sync();
})();

/* --------------------------------------------------------------------------
   دفتر العناوين: فتح وإغلاق نماذج الإضافة والتعديل داخل الصفحة
   -------------------------------------------------------------------------- */

document.querySelectorAll('[data-address-form-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.addressFormToggle);

        if (! target) {
            return;
        }

        document.querySelectorAll('[data-address-form]').forEach((form) => {
            form.hidden = true;
        });

        target.hidden = false;
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        target
            .querySelector('input:not([type="hidden"]):not([type="checkbox"]), select, textarea')
            ?.focus({ preventScroll: true });
    });
});

document.querySelectorAll('[data-address-form-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = button.closest('[data-address-form]');

        if (form) {
            form.hidden = true;
        }
    });
});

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

/* --------------------------------------------------------------------------
   Inline validation errors: highlight the field and focus the first error
   -------------------------------------------------------------------------- */

(() => {
    const fieldSelector = 'input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), select, textarea';
    const errors = Array.from(document.querySelectorAll('[data-field-error]'));

    if (errors.length === 0) {
        return;
    }

    errors.forEach((error) => {
        const field = error.parentElement?.querySelector(fieldSelector);

        if (! field) {
            return;
        }

        field.classList.add('field-error-input');
        field.setAttribute('aria-invalid', 'true');

        field.addEventListener('input', () => {
            field.classList.remove('field-error-input');
            field.removeAttribute('aria-invalid');
        }, { once: true });
    });

    const firstField = errors[0]?.parentElement?.querySelector(fieldSelector);

    if (! firstField) {
        return;
    }

    window.setTimeout(() => {
        firstField.focus({ preventScroll: true });

        const box = firstField.getBoundingClientRect();
        const visible = box.top >= 0 && box.bottom <= window.innerHeight;

        if (! visible) {
            firstField.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 250);
})();

/* --------------------------------------------------------------------------
   Floating toast notifications
   -------------------------------------------------------------------------- */

(() => {
    const stack = document.querySelector('[data-toast-stack]');

    if (! stack) {
        return;
    }

    const dismiss = (toast) => {
        if (toast.dataset.closing === '1') {
            return;
        }

        toast.dataset.closing = '1';
        toast.classList.add('is-hiding');
        window.setTimeout(() => toast.remove(), 220);
    };

    stack.querySelectorAll('[data-toast]').forEach((toast) => {
        const duration = Number.parseInt(toast.dataset.toastDuration || '7000', 10);
        toast.style.setProperty('--toast-duration', `${duration}ms`);

        window.setTimeout(() => dismiss(toast), duration);

        toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismiss(toast));
    });

    const observer = new MutationObserver(() => {
        if (! stack.querySelector('[data-toast]')) {
            observer.disconnect();
            stack.remove();
        }
    });

    observer.observe(stack, { childList: true });
})();

/* --------------------------------------------------------------------------
   تنقل سلس: شريط تقدم علوي + تحميل/عرض مسبق للصفحات
   -------------------------------------------------------------------------- */

(() => {
    // لا داعي للمؤثرات داخل صفحة تُعرض مسبقاً في الخلفية.
    if (document.prerendering) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const connection = navigator.connection || {};
    const saveData = Boolean(connection.saveData);

    /* ---------- 1) شريط التقدم ---------- */
    const bar = document.createElement('div');
    bar.id = 'page-progress';
    bar.setAttribute('aria-hidden', 'true');
    document.body.appendChild(bar);

    let navigating = false;
    let safetyTimer = 0;

    function finishProgress() {
        window.clearTimeout(safetyTimer);
        navigating = false;
        bar.classList.remove('is-active');
        bar.classList.add('is-done');
    }

    function startProgress() {
        if (navigating) {
            return;
        }

        navigating = true;
        bar.classList.remove('is-done');
        bar.classList.add('is-active');
        window.clearTimeout(safetyTimer);
        safetyTimer = window.setTimeout(finishProgress, 12000);
    }

    window.addEventListener('load', finishProgress);
    window.addEventListener('pageshow', finishProgress);

    function isPlainClick(event) {
        return event.button === 0
            && ! event.metaKey
            && ! event.ctrlKey
            && ! event.shiftKey
            && ! event.altKey;
    }

    function isInternalNavigation(link) {
        if (! link || link.hasAttribute('download')) {
            return false;
        }

        if (link.dataset.noTransition !== undefined) {
            return false;
        }

        if (link.target && link.target !== '_self') {
            return false;
        }

        let url;

        try {
            url = new URL(link.href, location.href);
        } catch {
            return false;
        }

        if (url.origin !== location.origin) {
            return false;
        }

        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return false;
        }

        if (url.hash && url.pathname === location.pathname && url.search === location.search) {
            return false;
        }

        return true;
    }

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || ! isPlainClick(event)) {
            return;
        }

        const link = event.target.closest?.('a[href]');

        if (isInternalNavigation(link)) {
            startProgress();
        }
    });

    document.addEventListener('submit', (event) => {
        if (! event.defaultPrevented) {
            startProgress();
        }
    });

    if (saveData || reduceMotion) {
        return;
    }

    /* ---------- 2) عرض/تحميل مسبق ---------- */
    function addSpeculationRules() {
        if (document.querySelector('script[type="speculationrules"]')) {
            return true;
        }

        if (! HTMLScriptElement.supports?.('speculationrules')) {
            return false;
        }

        const script = document.createElement('script');
        script.type = 'speculationrules';

        // نستخدم نفس nonce الخاص بـ CSP حتى يعمل السكربت المضمّن.
        const nonce = Array.from(document.scripts)
            .map((element) => element.nonce)
            .find(Boolean);

        if (nonce) {
            script.nonce = nonce;
            script.setAttribute('nonce', nonce);
        }

        script.textContent = JSON.stringify({
            prerender: [{
                where: {
                    and: [
                        { href_matches: '/*' },
                        { not: { href_matches: '/logout' } },
                        { not: { href_matches: '/login' } },
                        { not: { href_matches: '/register' } },
                        { not: { href_matches: '/password/*' } },
                        { not: { href_matches: '/checkout*' } },
                        { not: { href_matches: '/admin/*' } },
                        { not: { selector_matches: '[data-no-prerender]' } },
                        { not: { selector_matches: 'a[target="_blank"]' } },
                    ],
                },
                eagerness: 'moderate',
            }],
        });

        try {
            document.head.appendChild(script);

            return true;
        } catch {
            return false;
        }
    }

    if (addSpeculationRules()) {
        return;
    }

    // احتياطي للمتصفحات التي لا تدعم العرض المسبق: تحميل الصفحة عند مرور المؤشر.
    const prefetched = new Set();
    let hoverTimer = 0;

    function prefetch(link) {
        if (! isInternalNavigation(link) || prefetched.size >= 10) {
            return;
        }

        const url = new URL(link.href, location.href);

        if (url.pathname === location.pathname && url.search === location.search) {
            return;
        }

        if (prefetched.has(url.href)) {
            return;
        }

        const element = document.createElement('link');
        element.rel = 'prefetch';
        element.as = 'document';
        element.href = url.href;

        prefetched.add(url.href);
        document.head.appendChild(element);
    }

    document.addEventListener('mouseover', (event) => {
        const link = event.target.closest?.('a[href]');

        if (! link) {
            return;
        }

        window.clearTimeout(hoverTimer);
        hoverTimer = window.setTimeout(() => prefetch(link), 140);
    });

    document.addEventListener('mouseout', (event) => {
        if (event.target.closest?.('a[href]')) {
            window.clearTimeout(hoverTimer);
        }
    });
})();

// ===== إعدادات البريد في لوحة الإدارة =====
(() => {
    const provider = document.querySelector('[data-mail-provider]');

    if (provider) {
        const smtpGroup = document.querySelector('[data-mail-group="smtp"]');
        const resendGroup = document.querySelector('[data-mail-group="resend"]');
        const host = document.querySelector('[name="host"]');
        const port = document.querySelector('[name="port"]');
        const scheme = document.querySelector('[name="scheme"]');

        const syncGroups = () => {
            const value = provider.value;
            const isSmtp = value === 'gmail' || value === 'custom';

            smtpGroup?.classList.toggle('hidden', ! isSmtp);
            resendGroup?.classList.toggle('hidden', value !== 'resend');

            if (value === 'gmail') {
                if (host) {
                    host.value = 'smtp.gmail.com';
                }

                if (port) {
                    port.value = '587';
                }

                if (scheme) {
                    scheme.value = 'tls';
                }
            }
        };

        provider.addEventListener('change', syncGroups);
        syncGroups();
    }

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            const icon = button.querySelector('i');

            if (! input) {
                return;
            }

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon?.classList.toggle('fa-eye', ! show);
            icon?.classList.toggle('fa-eye-slash', show);
        });
    });

    // واتساب: إظهار حقول المزوّد المختار فقط
    const waProvider = document.querySelector('[data-wa-provider]');

    if (waProvider) {
        const groups = document.querySelectorAll('[data-wa-group]');

        const syncWaGroups = () => {
            groups.forEach((group) => {
                group.classList.toggle('hidden', group.dataset.waGroup !== waProvider.value);
            });
        };

        waProvider.addEventListener('change', syncWaGroups);
        syncWaGroups();
    }

    // نسخ نص جاهز (مثل نص قالب Meta) إلى الحافظة مع تنبيه قصير
    document.querySelectorAll('[data-copy-target]').forEach((button) => {
        button.addEventListener('click', async () => {
            const source = document.getElementById(button.dataset.copyTarget);

            if (! source) {
                return;
            }

            const text = 'value' in source ? (source.value ?? '') : (source.textContent ?? '');

            try {
                await navigator.clipboard.writeText(text);
                const original = button.innerHTML;
                button.innerHTML = '<i class="fa-solid fa-check"></i> تم النسخ';
                window.setTimeout(() => {
                    button.innerHTML = original;
                }, 1800);
            } catch (error) {
                window.prompt('انسخ النص يدوياً:', text);
            }
        });
    });

    document.querySelectorAll('[data-insert-token]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.getElementById(button.dataset.insertTarget);

            if (! target) {
                return;
            }

            const token = button.dataset.insertToken;
            const start = target.selectionStart ?? target.value.length;
            const end = target.selectionEnd ?? start;

            target.value = target.value.slice(0, start) + token + target.value.slice(end);
            target.focus();
            target.selectionStart = start + token.length;
            target.selectionEnd = start + token.length;
            target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    // العروض المحدودة: عدّاد تنازلي موحّد لكل المنتجات + إرجاع السعر العادي عند الانتهاء
    const flashCountdowns = Array.from(document.querySelectorAll('[data-flash-countdown]'));

    if (flashCountdowns.length > 0) {
        const pad = (value) => String(value).padStart(2, '0');
        const expiredProducts = new Set();
        let flashTimer = null;

        const formatRemaining = (ms) => {
            const total = Math.max(0, Math.floor(ms / 1000));
            const days = Math.floor(total / 86400);
            const hours = Math.floor((total % 86400) / 3600);
            const minutes = Math.floor((total % 3600) / 60);
            const seconds = total % 60;
            const clock = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;

            return days > 0 ? `${days} يوم ${clock}` : clock;
        };

        const revertProduct = (productId) => {
            document.querySelectorAll('[data-flash-scope]').forEach((scope) => {
                if ((scope.dataset.flashProductId || '') !== productId) {
                    return;
                }

                scope.querySelectorAll('[data-flash-current-price]').forEach((node) => {
                    if (scope.dataset.flashRegularPrice) {
                        node.textContent = scope.dataset.flashRegularPrice;
                    }
                });

                if (scope.dataset.flashRegularDiscount === '1') {
                    const percent = scope.dataset.flashRegularPercent || '0';
                    scope.querySelectorAll('[data-flash-badge]').forEach((node) => {
                        node.textContent = `-${percent}%`;
                    });
                } else {
                    scope.querySelectorAll('[data-flash-badge], [data-flash-old-price]').forEach((node) => {
                        node.classList.add('hidden');
                    });
                    scope.querySelectorAll('[data-flash-current-price]').forEach((node) => {
                        node.classList.remove('text-sheinPink');
                        node.classList.add('text-gray-900', 'dark:text-white');
                    });
                }

                scope.querySelectorAll('[data-flash-only]').forEach((node) => {
                    node.classList.add('hidden');
                });
            });
        };

        const tickFlashSales = () => {
            const now = Date.now();

            flashCountdowns.forEach((element) => {
                const productId = element.dataset.flashProductId || '';
                const endsAt = Date.parse(element.dataset.flashEndsAt || '');

                if (element.dataset.flashExpired === '1' || Number.isNaN(endsAt)) {
                    return;
                }

                if (expiredProducts.has(productId)) {
                    element.dataset.flashExpired = '1';
                    return;
                }

                const remaining = endsAt - now;

                if (remaining <= 0) {
                    expiredProducts.add(productId);
                    revertProduct(productId);
                    flashCountdowns.forEach((other) => {
                        if ((other.dataset.flashProductId || '') === productId) {
                            other.dataset.flashExpired = '1';
                        }
                    });
                    return;
                }

                const timer = element.querySelector('[data-flash-timer]');

                if (timer) {
                    timer.textContent = formatRemaining(remaining);
                }
            });

            // إخفاء قسم «عروض محدودة» كاملاً إذا لم يبقَ فيه عرض نشط
            document.querySelectorAll('[data-flash-section]').forEach((section) => {
                const stillActive = Array.from(section.querySelectorAll('[data-flash-countdown]')).some(
                    (node) => node.dataset.flashExpired !== '1'
                );

                if (! stillActive) {
                    section.classList.add('hidden');
                }
            });

            if (flashCountdowns.every((element) => element.dataset.flashExpired === '1')) {
                window.clearInterval(flashTimer);
            }
        };

        tickFlashSales();

        if (flashCountdowns.some((element) => element.dataset.flashExpired !== '1')) {
            flashTimer = window.setInterval(tickFlashSales, 1000);
        }
    }
})();

/* --------------------------------------------------------------------------
   بطاقات الهدايا: إظهار حقول المستلم فقط عند اختيار الإرسال كهدية
   -------------------------------------------------------------------------- */

(() => {
    const form = document.querySelector('[data-gift-card-form]');

    if (! form) {
        return;
    }

    const modeSelect = form.querySelector('[data-gift-card-send-to]');
    const recipientFields = Array.from(form.querySelectorAll('[data-gift-card-recipient]'));

    if (! modeSelect || recipientFields.length === 0) {
        return;
    }

    const syncGiftRecipient = () => {
        const isGift = modeSelect.value === 'gift';

        recipientFields.forEach((field) => {
            const wrapper = field.closest('[data-gift-card-recipient-field]') || field;
            wrapper.hidden = ! isGift;
            field.required = isGift;
        });
    };

    modeSelect.addEventListener('change', syncGiftRecipient);
    syncGiftRecipient();
})();

