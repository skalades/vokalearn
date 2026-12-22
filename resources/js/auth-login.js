const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const STUDENT_ID_PATTERN = /^[A-Za-z0-9._-]{4,30}$/;

function isValidIdentifier(value) {
    const trimmed = (value || '').trim();
    if (trimmed === '') return false;
    return trimmed.includes('@') ? EMAIL_PATTERN.test(trimmed) : STUDENT_ID_PATTERN.test(trimmed);
}

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function pulseField(el) {
    if (!el || prefersReducedMotion()) return;
    el.classList.remove('vl-field-filled');
    void el.offsetWidth;
    el.classList.add('vl-field-filled');
}

export function initLoginPage() {
    const form = document.getElementById('login-form');
    if (!form) return;

    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const emailError = document.getElementById('email-error');
    const emailHelper = document.getElementById('email-helper');
    const emailValidBadge = document.getElementById('email-valid-badge');
    const passwordError = document.getElementById('password-error');
    const errorSummary = document.getElementById('login-error-summary');
    const errorList = document.getElementById('login-error-list');
    const togglePasswordBtn = document.getElementById('toggle-password');
    const eyeOpen = document.getElementById('icon-eye-open');
    const eyeClosed = document.getElementById('icon-eye-closed');
    const capsLockWarning = document.getElementById('caps-lock-warning');
    const helpToggle = document.getElementById('login-help-toggle');
    const helpPanel = document.getElementById('login-help-panel');
    const submitBtn = document.getElementById('login-submit-btn');
    const spinner = document.getElementById('login-spinner');
    const submitText = document.getElementById('login-submit-text');
    const demoStatus = document.getElementById('demo-fill-status');
    const demoDrawerToggle = document.getElementById('demo-drawer-toggle');
    const demoDrawerPanel = document.getElementById('demo-drawer-panel');
    const demoDrawerChevron = document.getElementById('demo-drawer-chevron');
    const loginCard = document.getElementById('login-card');
    const readinessBar = document.getElementById('login-readiness-bar');
    const brandAside = document.querySelector('aside[aria-label="Identitas dan Cakupan Platform VokaLearn"]');
    const pillarTabs = Array.from(document.querySelectorAll('[data-pillar-tab]'));
    const pillarPanels = Array.from(document.querySelectorAll('[data-pillar-panel]'));

    // Progressive enhancement: use custom accessible inline + summary validation when JS is active.
    form.setAttribute('novalidate', '');

    if (errorSummary && errorSummary.getAttribute('data-focus-on-load') === 'true') {
        errorSummary.focus();
    }

    // Subtle pointer parallax on the Srimandata crest arcs in the brand panel
    if (brandAside) {
        brandAside.addEventListener('pointermove', (event) => {
            if (prefersReducedMotion()) return;
            const rect = brandAside.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const nx = ((event.clientX - rect.left) / rect.width - 0.5) * 2;
            const ny = ((event.clientY - rect.top) / rect.height - 0.5) * 2;
            brandAside.style.setProperty('--hero-px', nx.toFixed(3));
            brandAside.style.setProperty('--hero-py', ny.toFixed(3));
        });

        brandAside.addEventListener('pointerleave', () => {
            brandAside.style.setProperty('--hero-px', '0');
            brandAside.style.setProperty('--hero-py', '0');
        });
    }

    // Compact 4-Tab Pillar Spotlight (shows only 1 active description at a time)
    const selectPillar = (targetIndex) => {
        pillarTabs.forEach((tab, idx) => {
            const isActive = idx === targetIndex;
            tab.setAttribute('aria-selected', String(isActive));
            tab.setAttribute('tabindex', isActive ? '0' : '-1');
            tab.classList.toggle('bg-[#FBBF24]', isActive);
            tab.classList.toggle('text-[#0B2D5C]', isActive);
            tab.classList.toggle('bg-[#071E3D]/85', !isActive);
            tab.classList.toggle('text-[#DAE7F7]', !isActive);
            tab.classList.toggle('border', !isActive);
            tab.classList.toggle('border-[#7CA5D6]/45', !isActive);
        });

        pillarPanels.forEach((panel, idx) => {
            panel.hidden = idx !== targetIndex;
        });
    };

    pillarTabs.forEach((tab, idx) => {
        tab.addEventListener('click', () => selectPillar(idx));

        tab.addEventListener('keydown', (event) => {
            if (pillarTabs.length === 0) return;
            let nextIdx = null;
            if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                nextIdx = (idx + 1) % pillarTabs.length;
            } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                nextIdx = (idx - 1 + pillarTabs.length) % pillarTabs.length;
            } else if (event.key === 'Home') {
                nextIdx = 0;
            } else if (event.key === 'End') {
                nextIdx = pillarTabs.length - 1;
            }

            if (nextIdx !== null) {
                event.preventDefault();
                selectPillar(nextIdx);
                pillarTabs[nextIdx]?.focus();
            }
        });
    });

    // Collapsible Local Demo Drawer
    if (demoDrawerToggle && demoDrawerPanel) {
        const setDemoDrawer = (open, returnFocus = false) => {
            demoDrawerToggle.setAttribute('aria-expanded', String(open));
            demoDrawerPanel.hidden = !open;
            if (demoDrawerChevron) {
                demoDrawerChevron.classList.toggle('rotate-180', open);
                demoDrawerChevron.classList.toggle('text-[#FBBF24]', open);
            }
            if (!open && returnFocus) {
                demoDrawerToggle.focus();
            }
        };

        demoDrawerToggle.addEventListener('click', () => {
            const isOpen = demoDrawerToggle.getAttribute('aria-expanded') === 'true';
            setDemoDrawer(!isOpen);
        });

        demoDrawerPanel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setDemoDrawer(false, true);
            }
        });
    }

    const isEmailReady = () => Boolean(emailInput && isValidIdentifier(emailInput.value));
    const isPasswordReady = () => Boolean(passwordInput && passwordInput.value.length > 0);

    const syncReadinessUI = () => {
        const emailOk = isEmailReady();
        const passwordOk = isPasswordReady();
        const readySteps = (emailOk ? 1 : 0) + (passwordOk ? 1 : 0);

        if (emailValidBadge && emailInput) {
            emailValidBadge.hidden = !emailOk;
            emailInput.classList.toggle('pr-10', emailOk);
            emailInput.classList.toggle('pr-3.5', !emailOk);
        }

        if (readinessBar) {
            const scale = readySteps === 0 ? 0 : readySteps === 1 ? 0.5 : 1;
            readinessBar.style.transform = `scaleX(${scale})`;
        }
    };

    const setFieldError = (input, errorEl, helperEl, message) => {
        if (!input || !errorEl) return;
        const hasError = Boolean(message);

        input.classList.toggle('border-rose-600', hasError);
        input.classList.toggle('bg-rose-50/40', hasError);
        input.classList.toggle('border-slate-500', !hasError);
        input.classList.toggle('bg-white', !hasError);

        if (hasError) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', errorEl.id);
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
            if (helperEl) helperEl.classList.add('hidden');
        } else {
            input.removeAttribute('aria-invalid');
            if (helperEl) {
                input.setAttribute('aria-describedby', helperEl.id);
                helperEl.classList.remove('hidden');
            } else {
                input.removeAttribute('aria-describedby');
            }
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
    };

    const validateEmail = (allowEmpty = false) => {
        if (!emailInput) return '';
        const value = emailInput.value.trim();
        if (value === '') {
            return allowEmpty ? '' : 'Masukkan NIS/NISN siswa atau alamat email sekolah Anda terlebih dahulu.';
        }
        if (value.includes('@') && !EMAIL_PATTERN.test(value)) {
            return 'Format email tidak valid. Contoh: nama@sekolah.vokalearn.id.';
        }
        if (!value.includes('@') && !STUDENT_ID_PATTERN.test(value)) {
            return 'Masukkan NIS/NISN siswa (tanpa spasi) atau alamat email sekolah yang valid.';
        }
        return '';
    };

    const validatePassword = (allowEmpty = false) => {
        if (!passwordInput) return '';
        if (passwordInput.value === '') {
            return allowEmpty ? '' : 'Masukkan kata sandi akun Anda.';
        }
        return '';
    };

    const updateErrorSummary = (items, shouldFocus = false, shouldShake = true) => {
        if (!errorSummary || !errorList) return;
        errorList.replaceChildren();

        if (items.length === 0) {
            errorSummary.classList.add('hidden');
            errorSummary.classList.remove('vl-alert-shake');
            return;
        }

        items.forEach(({ target, message }) => {
            const li = document.createElement('li');
            const link = document.createElement('a');
            link.href = `#${target}`;
            link.textContent = message;
            link.className = 'block w-full py-0.5 font-medium text-rose-800 underline underline-offset-2 hover:text-rose-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-700 rounded-xs';
            link.addEventListener('click', (event) => {
                const field = document.getElementById(target);
                if (field) {
                    event.preventDefault();
                    field.focus();
                }
            });
            li.appendChild(link);
            errorList.appendChild(li);
        });

        errorSummary.classList.remove('hidden');
        if (shouldShake && !prefersReducedMotion()) {
            errorSummary.classList.remove('vl-alert-shake');
            void errorSummary.offsetWidth;
            errorSummary.classList.add('vl-alert-shake');
        }
        if (shouldFocus) {
            errorSummary.focus();
        }
    };

    const refreshActiveErrorSummary = () => {
        if (!errorSummary || errorSummary.classList.contains('hidden')) return;
        const activeItems = [];
        if (emailInput?.getAttribute('aria-invalid') === 'true' && emailError?.textContent) {
            activeItems.push({ target: 'email', message: emailError.textContent });
        }
        if (passwordInput?.getAttribute('aria-invalid') === 'true' && passwordError?.textContent) {
            activeItems.push({ target: 'password', message: passwordError.textContent });
        }
        updateErrorSummary(activeItems, false, false);
    };

    // Bind jump links inside server-rendered error summary too.
    if (errorList) {
        errorList.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener('click', (event) => {
                const targetId = (link.getAttribute('href') || '').slice(1);
                const field = document.getElementById(targetId);
                if (field) {
                    event.preventDefault();
                    field.focus();
                }
            });
        });
    }

    if (emailInput) {
        emailInput.addEventListener('blur', () => {
            const trimmed = emailInput.value.trim();
            if (trimmed !== emailInput.value) {
                emailInput.value = trimmed;
            }
            if (trimmed !== '') {
                setFieldError(emailInput, emailError, emailHelper, validateEmail(true));
                refreshActiveErrorSummary();
            }
            syncReadinessUI();
        });

        emailInput.addEventListener('input', () => {
            if (emailInput.getAttribute('aria-invalid') === 'true') {
                setFieldError(emailInput, emailError, emailHelper, validateEmail(false));
                refreshActiveErrorSummary();
            }
            syncReadinessUI();
        });
    }

    if (passwordInput) {
        passwordInput.addEventListener('input', () => {
            if (passwordInput.getAttribute('aria-invalid') === 'true') {
                setFieldError(passwordInput, passwordError, null, validatePassword(false));
                refreshActiveErrorSummary();
            }
            syncReadinessUI();
        });

        const updateCapsLock = (event) => {
            if (!capsLockWarning || typeof event.getModifierState !== 'function') return;
            const isCapsOn = event.getModifierState('CapsLock');
            capsLockWarning.hidden = !isCapsOn;
        };

        passwordInput.addEventListener('keydown', updateCapsLock);
        passwordInput.addEventListener('keyup', updateCapsLock);
        passwordInput.addEventListener('blur', () => {
            if (capsLockWarning) capsLockWarning.hidden = true;
        });
    }

    if (togglePasswordBtn && passwordInput && eyeOpen && eyeClosed) {
        togglePasswordBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePasswordBtn.setAttribute('aria-pressed', String(isHidden));
            togglePasswordBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
        });
    }

    if (helpToggle && helpPanel) {
        const closeHelpPanel = (returnFocus = false) => {
            helpToggle.setAttribute('aria-expanded', 'false');
            helpPanel.hidden = true;
            if (returnFocus) {
                helpToggle.focus();
            }
        };

        helpToggle.addEventListener('click', () => {
            const isExpanded = helpToggle.getAttribute('aria-expanded') === 'true';
            helpToggle.setAttribute('aria-expanded', String(!isExpanded));
            helpPanel.hidden = isExpanded;
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !helpPanel.hidden) {
                closeHelpPanel(true);
            }
        });
    }

    const demoButtons = Array.from(document.querySelectorAll('[data-demo-email]'));
    demoButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!emailInput || !passwordInput) return;
            const email = btn.getAttribute('data-demo-email') || '';
            const role = btn.getAttribute('data-demo-role') || '';
            const moduleIndex = Number.parseInt(btn.getAttribute('data-demo-module') || '0', 10);

            emailInput.value = email;
            passwordInput.value = 'password';

            setFieldError(emailInput, emailError, emailHelper, '');
            setFieldError(passwordInput, passwordError, null, '');
            updateErrorSummary([], false, false);

            demoButtons.forEach((other) => {
                other.setAttribute('aria-pressed', String(other === btn));
            });

            if (!Number.isNaN(moduleIndex) && pillarTabs.length > 0) {
                selectPillar(moduleIndex);
            }

            pulseField(emailInput);
            pulseField(passwordInput);
            syncReadinessUI();

            if (demoStatus) {
                demoStatus.textContent = `Terisi: ${role} (${email})`;
            }

            if (loginCard && window.innerWidth < 1024) {
                loginCard.scrollIntoView({
                    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                    block: 'center',
                });
            }

            if (submitBtn) {
                submitBtn.focus({ preventScroll: window.innerWidth < 1024 });
            }
        });
    });

    syncReadinessUI();

    if (!submitBtn || !spinner || !submitText) return;

    const resetButton = () => {
        submitBtn.disabled = false;
        submitBtn.removeAttribute('aria-busy');
        spinner.classList.add('hidden');
        submitText.textContent = 'Masuk VokaLearn';
    };

    form.addEventListener('submit', (event) => {
        if (emailInput) {
            emailInput.value = emailInput.value.trim();
        }

        const emailMsg = validateEmail(false);
        const passwordMsg = validatePassword(false);

        setFieldError(emailInput, emailError, emailHelper, emailMsg);
        setFieldError(passwordInput, passwordError, null, passwordMsg);
        syncReadinessUI();

        const summaryItems = [];
        if (emailMsg) summaryItems.push({ target: 'email', message: emailMsg });
        if (passwordMsg) summaryItems.push({ target: 'password', message: passwordMsg });

        if (summaryItems.length > 0) {
            event.preventDefault();
            updateErrorSummary(summaryItems, true, true);
            return;
        }

        updateErrorSummary([], false, false);
        submitBtn.disabled = true;
        submitBtn.setAttribute('aria-busy', 'true');
        spinner.classList.remove('hidden');
        submitText.textContent = 'Memproses...';
    });

    window.addEventListener('pageshow', resetButton);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLoginPage);
} else {
    initLoginPage();
}
