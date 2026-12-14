import { apiRequest, clearSession, getSession, saveSession } from './nivora-api';

function destinationAfterLogin(user) {
    const requestedPath = new URLSearchParams(window.location.search).get('redirect');

    if (requestedPath) {
        const destination = new URL(requestedPath, window.location.origin);
        if (destination.origin === window.location.origin) {
            return `${destination.pathname}${destination.search}${destination.hash}`;
        }
    }

    const roles = user?.roles?.map((role) => role.name) || [];

    if (roles.includes('super_admin')) {
        return '/super-admin';
    }
    if (roles.includes('owner')) {
        return '/owner';
    }
    if (roles.includes('cashier')) {
        return '/cashier/pos';
    }
    if (roles.includes('member')) {
        return '/';
    }

    return '/member';
}

function showAuthMessage(form, message) {
    const container = form.querySelector('[data-auth-message]');
    container.textContent = message;
    container.classList.remove('hidden');
}

function clearAuthMessage(form) {
    const container = form.querySelector('[data-auth-message]');
    container.textContent = '';
    container.classList.add('hidden');
}

function dashboardPathForUser(user) {
    const roles = user?.roles?.map((role) => role.name) || [];

    if (roles.includes('super_admin')) {
        return '/super-admin';
    }
    if (roles.includes('owner')) {
        return '/owner';
    }
    if (roles.includes('cashier')) {
        return '/cashier/pos';
    }

    return '/member';
}

export function moveMemberPublicBrand(destination) {
    const brand = document.querySelector('[data-public-brand]');

    if (!brand || !destination || destination.contains(brand)) {
        return Promise.resolve();
    }

    const startingRect = brand.getBoundingClientRect();
    destination.append(brand);
    const destinationRect = brand.getBoundingClientRect();
    const offsetX = startingRect.left - destinationRect.left;
    const offsetY = startingRect.top - destinationRect.top;

    if (Math.abs(offsetX) < 1 && Math.abs(offsetY) < 1) {
        return Promise.resolve();
    }

    brand.style.transition = 'none';
    brand.style.transform = `translate(${offsetX}px, ${offsetY}px)`;
    brand.style.willChange = 'transform';
    brand.getBoundingClientRect();

    return new Promise((resolve) => {
        let finished = false;
        const finish = () => {
            if (finished) {
                return;
            }

            finished = true;
            brand.removeEventListener('transitionend', onTransitionEnd);
            brand.style.removeProperty('transition');
            brand.style.removeProperty('transform');
            brand.style.removeProperty('will-change');
            resolve();
        };
        const onTransitionEnd = (event) => {
            if (event.target === brand && event.propertyName === 'transform') {
                finish();
            }
        };

        brand.addEventListener('transitionend', onTransitionEnd);
        requestAnimationFrame(() => {
            brand.style.transition = 'transform 2000ms cubic-bezier(.22, 1, .36, 1)';
            brand.style.transform = 'translate(0, 0)';
        });
        window.setTimeout(finish, 2050);
    });
}

function bootAuthenticatedNavigation() {
    let session = getSession();
    if (session?.expiresAt && session.expiresAt <= Math.floor(Date.now() / 1000)) {
        clearSession();
        session = null;
    }

    const roles = session?.user?.roles?.map((role) => role.name) || [];
    const isSuperAdmin = roles.includes('super_admin');
    const isMember = roles.includes('member');
    const isOwner = roles.includes('owner');
    const hasMemberAndOwnerAccess = isMember && roles.includes('owner');
    const isPublicStorefront = document.body.hasAttribute('data-public-layout');
    let savedPublicSidebarRole = null;
    let publicSidebarIsOpen = false;
    try {
        savedPublicSidebarRole = window.localStorage.getItem('nivora.public-sidebar-role');
        publicSidebarIsOpen = window.localStorage.getItem('nivora.public-sidebar-open') === 'true';
    } catch {
        savedPublicSidebarRole = null;
        publicSidebarIsOpen = false;
    }

    document.querySelectorAll('[data-dashboard-sidebar-role="member"]').forEach((menuItem) => {
        menuItem.classList.toggle('hidden', !isMember);
    });
    document.querySelectorAll('[data-dashboard-sidebar-role="owner"]').forEach((menuItem) => {
        menuItem.classList.toggle('hidden', !isOwner);
    });

    document.querySelectorAll('[data-auth-guest]').forEach((element) => {
        element.classList.toggle('hidden', Boolean(session));
    });
    document.querySelectorAll('[data-authenticated-nav]').forEach((element) => {
        element.classList.toggle('hidden', !session || isSuperAdmin);
    });
    document.querySelectorAll('[data-auth-super-admin-profile]').forEach((element) => {
        element.classList.toggle('hidden', !isSuperAdmin);
        element.classList.toggle('flex', isSuperAdmin && element.classList.contains('items-center'));
    });
    if (!session) {
        if (isPublicStorefront) {
            document.documentElement.classList.add('member-public-sidebar-guest');
        }

        return;
    }

    document.documentElement.classList.remove('member-public-sidebar-guest');

    document.querySelectorAll('[data-session-user]').forEach((element) => {
        element.textContent = session.user?.name || 'Akun aktif';
    });
    document.querySelectorAll('[data-session-dashboard]').forEach((link) => {
        link.href = dashboardPathForUser(session.user);
        const destinationLabel = isSuperAdmin ? 'Dashboard Super Admin' : isOwner ? 'Dashboard Owner' : roles.includes('cashier') ? 'Dashboard Kasir' : 'Dashboard Member';
        link.setAttribute('aria-label', destinationLabel);
        link.title = destinationLabel;
    });

    document.querySelector('[data-home-guest-callout]')?.classList.add('hidden');
    document.querySelector('[data-home-authenticated-callout]')?.classList.remove('hidden');

    const publicSidebars = document.querySelectorAll('[data-member-public-sidebar]');
    const selectedSidebarRole = hasMemberAndOwnerAccess && isPublicStorefront
        ? 'member'
        : isOwner ? 'owner' : 'member';
    const sidebar = publicSidebars[selectedSidebarRole === 'owner' ? 1 : 0];
    const content = document.querySelector('[data-public-content]');

    if ((isMember || isOwner) && sidebar && content && isPublicStorefront) {
        sidebar.classList.remove('hidden');
        document.documentElement.classList.add('member-public-sidebar-active');
        content.classList.add('lg:pl-72');
        const sidebarTrigger = document.querySelector('[data-member-sidebar-trigger]');
        sidebarTrigger?.classList.remove('hidden');
        sidebarTrigger?.setAttribute('aria-expanded', 'true');
        sidebarTrigger?.setAttribute('aria-label', 'Tutup sidebar');
        sidebarTrigger?.setAttribute('title', 'Tutup sidebar');

        if (isPublicStorefront) {
            sidebar.classList.add('member-public-sidebar-enabled');
            const brandSlot = sidebar.querySelector('[data-member-brand-slot]');
            const sidebarDrawer = sidebar.querySelector('[data-sidebar-drawer]');
            const sidebarIsOpenByDefault = publicSidebarIsOpen;

            document.documentElement.classList.toggle('member-public-sidebar-open', sidebarIsOpenByDefault);
            document.documentElement.classList.toggle('member-public-sidebar-closed', !sidebarIsOpenByDefault);
            sidebarDrawer?.classList.toggle('-translate-x-full', !sidebarIsOpenByDefault);
            content.classList.toggle('lg:pl-72', sidebarIsOpenByDefault);
            sidebarTrigger?.setAttribute('aria-expanded', String(sidebarIsOpenByDefault));
            sidebarTrigger?.setAttribute('aria-label', sidebarIsOpenByDefault ? 'Tutup sidebar' : 'Buka sidebar');
            sidebarTrigger?.setAttribute('title', sidebarIsOpenByDefault ? 'Tutup sidebar' : 'Buka sidebar');

            if (sidebarIsOpenByDefault) {
                moveMemberPublicBrand(brandSlot);
            }
        }
    }
}

function initializeAuthForm(form) {
    let awaitingOtp = false;
    const isRegistration = form.dataset.authForm === 'register';

    form.querySelectorAll('[data-auth-toggle-password]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const password = form.querySelector(`[name="${toggle.dataset.authTogglePassword}"]`);
            if (!password) {
                return;
            }

            const isVisible = password.type === 'password';
            password.type = isVisible ? 'text' : 'password';
            toggle.setAttribute('aria-label', isVisible ? 'Sembunyikan password' : 'Tampilkan password');
            toggle.setAttribute('aria-pressed', String(isVisible));
            toggle.querySelector('[data-password-eye]')?.classList.toggle('hidden', isVisible);
            toggle.querySelector('[data-password-eye-slash]')?.classList.toggle('hidden', !isVisible);
        });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearAuthMessage(form);
        const submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Memproses…';

        try {
            const body = awaitingOtp
                ? { email: form.querySelector('[name="email"]').value, otp: form.querySelector('[data-otp-input]').value }
                : Object.fromEntries(new FormData(form).entries());
            const endpoint = isRegistration ? (awaitingOtp ? '/auth/register/verify' : '/auth/register') : '/auth/login';
            const response = await apiRequest(endpoint, {
                method: 'POST',
                body: JSON.stringify(body),
                authenticated: false,
            });
            if (isRegistration && !awaitingOtp) {
                awaitingOtp = true;
                clearAuthMessage(form);
                form.querySelector('[data-register-fields]').classList.add('hidden');
                form.querySelectorAll('[data-register-fields] input').forEach((input) => { input.disabled = true; });
                form.querySelector('[data-otp-panel]').classList.remove('hidden');
                form.querySelector('[data-otp-email]').textContent = body.email;
                submitButton.textContent = 'Verifikasi dan buat akun';
                submitButton.disabled = false;
                return;
            }
            const session = saveSession(response.data);
            const destination = isRegistration ? '/' : destinationAfterLogin(session.user);

            window.location.assign(destination);
        } catch (error) {
            showAuthMessage(form, error.message || 'Tidak dapat masuk. Periksa kembali data yang diisi.');
            submitButton.disabled = false;
            submitButton.textContent = isRegistration ? (awaitingOtp ? 'Verifikasi dan buat akun' : 'Kirim kode verifikasi') : 'Masuk';
        }
    });
    form.querySelector('[data-otp-resend]')?.addEventListener('click', async () => {
        clearAuthMessage(form);
        awaitingOtp = false;
        form.querySelector('[data-register-fields]').classList.remove('hidden');
        form.querySelectorAll('[data-register-fields] input').forEach((input) => { input.disabled = false; });
        form.querySelector('[data-otp-panel]').classList.add('hidden');
        form.querySelector('[type="submit"]').click();
    });
}

export function bootAuthForms() {
    bootAuthenticatedNavigation();

    const session = getSession();
    if (session?.user?.name) {
        document.querySelectorAll('[data-session-user]').forEach((element) => {
            element.textContent = session.user.name;
        });
    }

    document.querySelectorAll('[data-auth-form]').forEach(initializeAuthForm);

    document.querySelectorAll('[data-auth-logout]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            event.preventDefault();
            const session = getSession();

            if (session?.token) {
                try {
                    await apiRequest('/auth/logout', { method: 'POST' });
                } catch {
                    clearSession();
                }
            }

            clearSession();
            window.location.assign('/login');
        });
    });
}
