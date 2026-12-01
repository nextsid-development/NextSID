import './bootstrap';
import markerIconUrl from 'leaflet/dist/images/marker-icon.png';
import markerIconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadowUrl from 'leaflet/dist/images/marker-shadow.png';

const articleEditor = document.querySelector('[data-article-editor]');

if (articleEditor) {
    const status = document.querySelector('[data-article-editor-status]');
    const editorBaseUrl = import.meta.env.DEV
        ? `${window.location.origin}/editor42`
        : articleEditor.dataset.editorBaseUrl;

    import('editor42')
        .then(({ default: editor42 }) => editor42.init({
            selector: '[data-article-editor]',
            base_url: editorBaseUrl,
            height: 520,
            menubar: 'edit view insert format tools table help',
            plugins: 'advlist autolink lists link charmap searchreplace visualblocks code fullscreen table wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | bullist numlist | blockquote | link | table | removeformat | code fullscreen',
            block_formats: 'Paragraf=p; Judul 2=h2; Judul 3=h3; Judul 4=h4; Kutipan=blockquote; Kode=pre',
            content_style: 'body { font-family: system-ui, sans-serif; font-size: 16px; line-height: 1.7; padding: 8px 14px; }',
            promotion: false,
            branding: false,
        }))
        .then(() => {
            if (status) {
                status.textContent = 'Editor artikel siap digunakan.';
            }
        })
        .catch((error) => {
            if (status) {
                status.textContent = 'Editor visual tidak dapat dimuat. Anda masih dapat menulis artikel pada kolom teks.';
            }

            console.error('NextSID could not load Editor42.', error);
        });
}

if (document.querySelector('[data-qr-generator]')) {
    import('./qr-code.js').catch((error) => {
        const status = document.querySelector('[data-qr-status]');

        if (status) {
            status.textContent = 'Modul QR Code gagal dimuat. Muat ulang halaman atau hubungi administrator.';
        }

        console.error('NextSID could not load the QR code generator.', error);
    });
}

const navigationToggle = document.querySelector('#mobile-nav-toggle');
const navigation = document.querySelector('#main-navigation');
const adminNavigationToggle = document.querySelector('#admin-nav-toggle');
const adminNavigation = document.querySelector('#admin-navigation');
const adminSidebarToggle = document.querySelector('[data-admin-sidebar-toggle]');
const adminPage = document.querySelector('.admin-page');
if (adminSidebarToggle && adminPage) {
    const setSidebarCollapsed = (collapsed) => {
        adminPage.classList.toggle('admin-sidebar-collapsed', collapsed);
        adminSidebarToggle.setAttribute('aria-pressed', String(collapsed));
        adminSidebarToggle.setAttribute('aria-label', collapsed ? 'Perluas menu samping' : 'Ciutkan menu samping');
        adminSidebarToggle.setAttribute('title', collapsed ? 'Perluas menu samping' : 'Ciutkan menu samping');
    };
    const saveSidebarPreference = (collapsed) => {
        try {
            localStorage.setItem('nextsid-admin-sidebar', collapsed ? 'collapsed' : 'expanded');
        } catch (error) {
            console.error('NextSID could not save the sidebar preference.', error);
        }
    };

    try {
        setSidebarCollapsed(localStorage.getItem('nextsid-admin-sidebar') === 'collapsed');
    } catch (error) {
        console.error('NextSID could not read the sidebar preference.', error);
    }

    adminSidebarToggle.addEventListener('click', () => {
        const collapsed = !adminPage.classList.contains('admin-sidebar-collapsed');

        setSidebarCollapsed(collapsed);
        saveSidebarPreference(collapsed);
    });

    adminNavigation?.querySelectorAll('.admin-nav-group > details > summary').forEach((summary) => {
        summary.addEventListener('click', () => {
            if (adminPage.classList.contains('admin-sidebar-collapsed') && window.matchMedia('(min-width: 992px)').matches) {
                setSidebarCollapsed(false);
                saveSidebarPreference(false);
            }
        });
    });
}

for (const [toggle, menu] of [
    [navigationToggle, navigation],
    [adminNavigationToggle, adminNavigation],
]) {
    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            const isExpanded = toggle.getAttribute('aria-expanded') === 'true';

            toggle.setAttribute('aria-expanded', String(!isExpanded));
            menu.classList.toggle('show', !isExpanded);
            if (toggle === navigationToggle) {
                document.querySelector('#mobile-nav-toggle-bottom')?.setAttribute('aria-expanded', String(!isExpanded));
            }
        });
    }
}

const themeMenuToggles = [...document.querySelectorAll('[data-theme-menu-toggle]')];
const themeMenu = document.querySelector('[data-theme-menu]');
const themeModeToggles = [...document.querySelectorAll('[data-theme-toggle], [data-theme-mode-toggle]')];

if (themeMenu) {
    themeMenu.dataset.themeControl = '';
    document.body.append(themeMenu);
}

const updateThemeMode = () => {
    const isDark = document.documentElement.dataset.bsTheme === 'dark';

    for (const toggle of themeModeToggles) {
        const label = toggle.querySelector('[data-theme-mode-label]');
        toggle.setAttribute('aria-pressed', String(isDark));

        if (label) {
            label.textContent = isDark ? 'Mode terang' : 'Mode gelap';
        } else {
            toggle.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            toggle.setAttribute('title', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        }
    }
};

const setThemeMode = (mode) => {
    document.documentElement.dataset.bsTheme = mode;
    updateThemeMode();

    try {
        localStorage.setItem('nextsid-theme', mode);
    } catch (error) {
        console.error('NextSID could not save the theme preference.', error);
    }
};

updateThemeMode();
for (const toggle of themeModeToggles) {
    toggle.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        setThemeMode(nextTheme);
    });
}

const textSizeLevels = ['small', 'normal', 'large'];
const textSizeToggles = [...document.querySelectorAll('[data-admin-font-size]')];
const monochromeToggles = [...document.querySelectorAll('button[data-admin-monochrome]')];

for (const toggle of textSizeToggles) {
    toggle.addEventListener('click', () => {
        const currentIndex = textSizeLevels.indexOf(document.documentElement.dataset.adminTextSize || 'normal');
        const direction = toggle.dataset.adminFontSize === 'increase' ? 1 : -1;
        const nextSize = textSizeLevels[Math.min(textSizeLevels.length - 1, Math.max(0, currentIndex + direction))];
        document.documentElement.dataset.adminTextSize = nextSize;

        try {
            localStorage.setItem('nextsid-admin-text-size', nextSize);
        } catch (error) {
            console.error('NextSID could not save the text size preference.', error);
        }
    });
}

const updateMonochrome = (enabled) => {
    document.documentElement.dataset.adminMonochrome = String(enabled);
    for (const toggle of monochromeToggles) {
        toggle.setAttribute('aria-pressed', String(enabled));
        toggle.setAttribute('aria-label', enabled ? 'Nonaktifkan tampilan monokrom' : 'Aktifkan tampilan monokrom');
        toggle.setAttribute('title', enabled ? 'Nonaktifkan tampilan monokrom' : 'Aktifkan tampilan monokrom');
    }
};

const setMonochrome = (enabled) => {
    updateMonochrome(enabled);

    try {
        localStorage.setItem('nextsid-admin-monochrome-v2', String(enabled));
    } catch (error) {
        console.error('NextSID could not save the monochrome preference.', error);
    }
};

updateMonochrome(document.documentElement.dataset.adminMonochrome === 'true');
for (const toggle of monochromeToggles) {
    toggle.addEventListener('click', () => {
        setMonochrome(document.documentElement.dataset.adminMonochrome !== 'true');
    });
}

if (window.matchMedia('(min-width: 768px)').matches) {
    let scrollbarHideTimer;
    window.addEventListener('scroll', () => {
        document.documentElement.classList.add('nextsid-scrollbar-visible');
        window.clearTimeout(scrollbarHideTimer);
        scrollbarHideTimer = window.setTimeout(() => {
            document.documentElement.classList.remove('nextsid-scrollbar-visible');
        }, 900);
    }, { passive: true });
}

const applyThemeColor = (requestedColor, resetMonochrome = false) => {
    const color = /^#[\da-f]{6}$/i.test(requestedColor) ? requestedColor : '#206bc4';
    const rgb = [1, 3, 5].map((index) => Number.parseInt(color.slice(index, index + 2), 16)).join(', ');
    document.documentElement.style.setProperty('--nextsid-accent', color);
    document.documentElement.style.setProperty('--tblr-primary', color);
    document.documentElement.style.setProperty('--tblr-primary-rgb', rgb);

    if (resetMonochrome) {
        setMonochrome(false);
    }

    for (const option of document.querySelectorAll('[data-theme-color]')) {
        option.setAttribute('aria-pressed', String(option.dataset.themeColor.toLowerCase() === color.toLowerCase()));
    }

    try {
        localStorage.setItem('nextsid-accent', color);
    } catch (error) {
        console.error('NextSID could not save the theme color.', error);
    }
};

try {
    const savedColor = localStorage.getItem('nextsid-accent');
    applyThemeColor(savedColor || '#206bc4');
} catch (error) {
    console.error('NextSID could not read the theme color.', error);
}

if (themeMenuToggles.length > 0 && themeMenu) {
    const setThemeMenuOpen = (open) => {
        themeMenu.hidden = !open;
        for (const toggle of themeMenuToggles) {
            toggle.setAttribute('aria-expanded', String(open));
        }
    };

    for (const toggle of themeMenuToggles) {
        toggle.addEventListener('click', () => {
            setThemeMenuOpen(themeMenu.hidden);
        });
    }

    for (const option of themeMenu.querySelectorAll('[data-theme-color]')) {
        option.addEventListener('click', () => {
            applyThemeColor(option.dataset.themeColor, true);
        });
    }

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target?.closest('[data-theme-control]')) {
            setThemeMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !themeMenu.hidden) {
            setThemeMenuOpen(false);
            themeMenuToggles[0].focus();
        }
    });
}

const bottomNavigationToggle = document.querySelector('#mobile-nav-toggle-bottom');

if (bottomNavigationToggle) {
    bottomNavigationToggle.addEventListener('click', () => {
        const topToggle = document.querySelector('#mobile-nav-toggle');
        topToggle?.click();
    });
}

const mobileSearch = document.querySelector('[data-mobile-search]');
const mobileSearchToggle = document.querySelector('[data-mobile-search-toggle]');
const mobileSearchInput = document.querySelector('#mobile-search-query');

if (mobileSearch && mobileSearchToggle && mobileSearchInput) {
    const closeMobileSearch = () => {
        mobileSearch.hidden = true;
        mobileSearchToggle.focus();
    };

    mobileSearchToggle.addEventListener('click', () => {
        mobileSearch.hidden = false;
        mobileSearchInput.focus();
    });

    mobileSearch.querySelectorAll('[data-mobile-search-close]').forEach((button) => {
        button.addEventListener('click', closeMobileSearch);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !mobileSearch.hidden) {
            closeMobileSearch();
        }
    });
}

document.querySelector('[data-scroll-to-top]')?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});

for (const widget of document.querySelectorAll('.nextsid-transparency-widget')) {
    const buttons = [...widget.querySelectorAll('[data-finance-year-button]')];
    const panels = [...widget.querySelectorAll('[data-finance-year-panel]')];
    if (buttons.length === 0 || panels.length === 0) continue;

    const showYear = (year) => {
        for (const panel of panels) {
            panel.hidden = panel.dataset.financeYearPanel !== year;
        }
        for (const button of buttons) {
            button.setAttribute('aria-pressed', String(button.dataset.financeYearButton === year));
        }
    };

    for (const button of buttons) {
        button.addEventListener('click', () => showYear(button.dataset.financeYearButton));
    }
    showYear(buttons[0].dataset.financeYearButton);
}

for (const carousel of document.querySelectorAll('[data-official-carousel]')) {
    const track = carousel.querySelector('[data-official-track]');
    const slides = [...carousel.querySelectorAll('[data-official-slide]')];
    const previous = carousel.querySelector('[data-official-previous]');
    const next = carousel.querySelector('[data-official-next]');
    const play = carousel.querySelector('[data-official-play]');
    const pause = carousel.querySelector('[data-official-pause]');
    if (!track || slides.length === 0) continue;

    const interval = Math.max(3, Number(carousel.dataset.interval) || 5);
    const duration = interval * slides.length * 1000;
    track.style.setProperty('--official-marquee-duration', `${duration}ms`);

    if (slides.length > 1) {
        const duplicateSlides = slides.map((slide) => {
            const duplicate = slide.cloneNode(true);
            duplicate.setAttribute('aria-hidden', 'true');
            return duplicate;
        });
        track.append(...duplicateSlides);
    }

    const setPlaying = (isPlaying) => {
        carousel.classList.toggle('is-playing', isPlaying);
        carousel.classList.toggle('is-paused', !isPlaying);
        play?.setAttribute('aria-pressed', String(isPlaying));
        pause?.setAttribute('aria-pressed', String(!isPlaying));
    };

    const move = (direction) => {
        const animation = track.getAnimations()[0];
        if (!animation || slides.length < 2) return;

        const animationDuration = Number(animation.effect?.getTiming().duration) || duration;
        const currentTime = Number(animation.currentTime) || 0;
        const stepDuration = animationDuration / slides.length;
        animation.currentTime = (currentTime + direction * stepDuration + animationDuration) % animationDuration;
    };

    previous?.addEventListener('click', () => move(-1));
    next?.addEventListener('click', () => move(1));
    play?.addEventListener('click', () => setPlaying(slides.length > 1));
    pause?.addEventListener('click', () => setPlaying(false));

    setPlaying(
        slides.length > 1
            && carousel.dataset.autoplay === 'true'
            && !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    );
}

const translateToggle = document.querySelector('[data-translate-toggle]');
const translateMenu = document.querySelector('[data-translate-menu]');

if (translateToggle && translateMenu) {
    const translateStatus = translateMenu.querySelector('[data-translate-status]');
    const supportedLanguages = new Set(
        [...translateMenu.querySelectorAll('[data-google-translate]')].map((option) => option.dataset.googleTranslate),
    );
    const googleLanguages = [...supportedLanguages].filter((language) => language !== 'id').join(',');
    const showTranslateError = () => {
        if (translateStatus) {
            translateStatus.textContent = 'Terjemahan tidak dapat dimuat. Periksa koneksi lalu coba lagi.';
            translateStatus.hidden = false;
        }
    };
    const loadGoogleTranslateScript = () => {
        if (document.querySelector('#google-translate-script')) return;

        window.googleTranslateElementInit = () => {
            if (!window.google?.translate?.TranslateElement) {
                document.querySelector('#google-translate-script')?.remove();
                showTranslateError();
                console.error('NextSID could not initialize Google Translate because its library is unavailable.');
                return;
            }
            const host = document.createElement('div');
            host.id = 'google_translate_element';
            host.hidden = true;
            document.body.append(host);
            try {
                new window.google.translate.TranslateElement(
                    { pageLanguage: 'id', includedLanguages: googleLanguages, autoDisplay: false },
                    'google_translate_element',
                );
            } catch (error) {
                document.querySelector('#google-translate-script')?.remove();
                showTranslateError();
                console.error('NextSID could not initialize Google Translate.', error);
            }
        };
        const script = document.createElement('script');
        script.id = 'google-translate-script';
        script.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
        script.onerror = () => {
            script.remove();
            showTranslateError();
            console.error('NextSID could not load Google Translate.');
        };
        document.head.append(script);
    };

    translateToggle.addEventListener('click', () => {
        const expanded = translateToggle.getAttribute('aria-expanded') === 'true';
        translateToggle.setAttribute('aria-expanded', String(!expanded));
        translateMenu.hidden = expanded;
        if (!expanded) {
            if (translateStatus) translateStatus.hidden = true;
            loadGoogleTranslateScript();
        }
    });

    for (const option of translateMenu.querySelectorAll('[data-google-translate]')) {
        option.addEventListener('click', () => {
            const lang = option.dataset.googleTranslate;
            if (!supportedLanguages.has(lang)) {
                console.error(`NextSID does not support the requested translation language: ${lang}`);
                return;
            }
            const expires = 'expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
            document.cookie = `googtrans=; ${expires}`;
            document.cookie = `googtrans=; ${expires}; domain=${window.location.hostname}`;
            document.cookie = `googtrans=; ${expires}; domain=.${window.location.hostname}`;
            if (lang !== 'id') {
                document.cookie = `googtrans=/id/${lang}; path=/; max-age=31536000; SameSite=Lax`;
            }
            translateToggle.setAttribute('aria-expanded', 'false');
            translateMenu.hidden = true;
            window.location.reload();
        });
    }

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-translate-control]')) {
            translateToggle.setAttribute('aria-expanded', 'false');
            translateMenu.hidden = true;
        }
    });

    const selectedLanguage = document.cookie.match(/(?:^|;\s*)googtrans=\/id\/([^;]+)/)?.[1];
    if (selectedLanguage && supportedLanguages.has(selectedLanguage) && selectedLanguage !== 'id') {
        loadGoogleTranslateScript();
    }
}

const runWhenNearViewport = (element, callback) => {
    if (!('IntersectionObserver' in window)) {
        callback();
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect();
            callback();
        }
    }, { rootMargin: '320px 0px' });
    observer.observe(element);
};

for (const widget of document.querySelectorAll('[data-prayer-widget]')) {
    const latitude = widget.dataset.latitude;
    const longitude = widget.dataset.longitude;
    if (!latitude || !longitude) continue;

    const loadPrayerTimes = async () => {
        try {
            const date = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                month: '2-digit',
                day: '2-digit',
                year: 'numeric',
            }).format(new Date()).replace(/\//g, '-');
            const url = `https://api.aladhan.com/v1/timings/${date}?latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}&method=20&school=1&timezonestring=Asia/Jakarta`;
            const response = await fetch(url);
            if (!response.ok) throw new Error(`Prayer API returned HTTP ${response.status}`);
            const payload = await response.json();
            const timings = payload?.data?.timings;
            if (!timings) throw new Error('Prayer API returned no timings');

            for (const [name, key] of [
                ['subuh', 'Fajr'],
                ['dzuhur', 'Dhuhr'],
                ['ashar', 'Asr'],
                ['maghrib', 'Maghrib'],
                ['isya', 'Isha'],
            ]) {
                const target = widget.querySelector(`[data-prayer-time="${name}"]`);
                if (target) target.textContent = String(timings[key]).replace(/\s*\(.*/, '');
            }
        } catch (error) {
            console.warn('NextSID could not load prayer times.', error);
            const errorMessage = widget.querySelector('[data-prayer-error]');
            if (errorMessage) {
                errorMessage.textContent = 'Jadwal sholat tidak dapat dimuat.';
                errorMessage.hidden = false;
            }
        }
    };

    runWhenNearViewport(widget, loadPrayerTimes);
}

const weatherLabels = {
    0: 'Cerah',
    1: 'Cerah berawan',
    2: 'Berawan',
    3: 'Mendung',
    45: 'Berkabut',
    48: 'Kabut beku',
    51: 'Gerimis ringan',
    61: 'Hujan ringan',
    63: 'Hujan',
    65: 'Hujan lebat',
    80: 'Hujan lokal',
    95: 'Badai',
};

for (const widget of document.querySelectorAll('[data-weather-widget]')) {
    const latitude = widget.dataset.latitude;
    const longitude = widget.dataset.longitude;
    if (!latitude || !longitude) continue;

    const loadWeather = async () => {
        try {
            const url = `https://api.open-meteo.com/v1/forecast?latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}&current=temperature_2m,weather_code&timezone=Asia%2FJakarta`;
            const response = await fetch(url);
            if (!response.ok) throw new Error(`Weather API returned HTTP ${response.status}`);
            const payload = await response.json();
            const temperature = payload?.current?.temperature_2m;
            const code = Number(payload?.current?.weather_code);
            if (!Number.isFinite(temperature)) throw new Error('Weather API returned no temperature');

            const temp = widget.querySelector('[data-weather-temp]');
            const label = widget.querySelector('[data-weather-label]');
            const detail = widget.querySelector('[data-weather-detail]');
            if (temp) temp.textContent = `${Math.round(temperature)}°`;
            if (label) label.textContent = weatherLabels[code] || 'Cuaca lokal';
            if (detail) detail.textContent = widget.dataset.locationLabel || 'Suhu saat ini · Asia/Jakarta';
        } catch (error) {
            console.warn('NextSID could not load weather.', error);
            const detail = widget.querySelector('[data-weather-detail]');
            if (detail) detail.textContent = 'Cuaca tidak dapat dimuat';
        }
    };

    runWhenNearViewport(widget, loadWeather);
}

for (const widget of document.querySelectorAll('[data-air-quality-widget]')) {
    const latitude = widget.dataset.latitude;
    const longitude = widget.dataset.longitude;
    if (!latitude || !longitude) continue;

    const loadAirQuality = async () => {
        try {
            const url = `https://air-quality-api.open-meteo.com/v1/air-quality?latitude=${encodeURIComponent(latitude)}&longitude=${encodeURIComponent(longitude)}&current=us_aqi,pm2_5&timezone=Asia%2FJakarta`;
            const response = await fetch(url);
            if (!response.ok) throw new Error(`Air quality API returned HTTP ${response.status}`);
            const payload = await response.json();
            const aqi = Number(payload?.current?.us_aqi);
            const pm25 = Number(payload?.current?.pm2_5);
            if (!Number.isFinite(aqi) || !Number.isFinite(pm25)) {
                throw new Error('Air quality API returned incomplete data');
            }

            const category = aqi <= 50
                ? 'Baik'
                : aqi <= 100
                    ? 'Sedang'
                    : aqi <= 150
                        ? 'Tidak sehat untuk kelompok sensitif'
                        : aqi <= 200
                            ? 'Tidak sehat'
                            : aqi <= 300
                                ? 'Sangat tidak sehat'
                                : 'Berbahaya';

            const label = widget.querySelector('[data-air-quality-label]');
            const aqiValue = widget.querySelector('[data-air-quality-aqi]');
            const pmValue = widget.querySelector('[data-air-quality-pm]');
            if (label) label.textContent = category;
            if (aqiValue) aqiValue.textContent = String(Math.round(aqi));
            if (pmValue) pmValue.textContent = pm25.toFixed(1);
        } catch (error) {
            console.warn('NextSID could not load local air quality.', error);
            const label = widget.querySelector('[data-air-quality-label]');
            if (label) label.textContent = 'Data udara tidak tersedia';
        }
    };

    runWhenNearViewport(widget, loadAirQuality);
}

const superappMoreButton = document.querySelector('[data-superapp-more]');
const superappModal = document.querySelector('[data-superapp-modal]');

if (superappMoreButton && superappModal) {
    const closeModal = () => {
        superappModal.hidden = true;
        superappMoreButton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('nextsid-modal-open');
        superappMoreButton.focus();
    };

    superappMoreButton.addEventListener('click', () => {
        superappModal.hidden = false;
        superappMoreButton.setAttribute('aria-expanded', 'true');
        document.body.classList.add('nextsid-modal-open');
        superappModal.querySelector('button[data-superapp-close]')?.focus();
    });

    superappModal.querySelectorAll('[data-superapp-close]').forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !superappModal.hidden) {
            closeModal();
        }
    });
}

const articleShare = document.querySelector('[data-article-share]');

if (articleShare) {
    const openButton = articleShare.querySelector('[data-article-share-open]');
    const shareModal = articleShare.querySelector('[data-article-share-modal]');
    const shareStatus = [...articleShare.querySelectorAll('[data-article-share-status]')];

    if (openButton && shareModal) {
        const closeShareModal = () => {
            shareModal.hidden = true;
            openButton.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('nextsid-modal-open');
            openButton.focus();
        };

        openButton.addEventListener('click', () => {
            shareModal.hidden = false;
            openButton.setAttribute('aria-expanded', 'true');
            document.body.classList.add('nextsid-modal-open');
            shareModal.querySelector('button[data-article-share-close]')?.focus();
        });

        shareModal.querySelectorAll('[data-article-share-close]').forEach((button) => {
            button.addEventListener('click', closeShareModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !shareModal.hidden) {
                closeShareModal();
            }
        });
    }

    const copyArticleLink = async (url) => {
        if (navigator.clipboard?.writeText && window.isSecureContext) {
            await navigator.clipboard.writeText(url);
            return;
        }

        const field = document.createElement('textarea');
        field.value = url;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.append(field);

        let copied = false;
        try {
            field.select();
            copied = document.execCommand('copy');
        } finally {
            field.remove();
        }

        if (!copied) {
            throw new Error('Browser did not copy the article link.');
        }
    };

    articleShare.querySelectorAll('[data-copy-article-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            shareStatus.forEach((status) => {
                status.textContent = '';
            });

            try {
                await copyArticleLink(button.dataset.copyArticleLink);
                shareStatus.forEach((status) => {
                    status.textContent = 'Tautan artikel berhasil disalin.';
                });
            } catch (error) {
                console.error('NextSID could not copy the article link.', error);
                shareStatus.forEach((status) => {
                    status.textContent = 'Tautan gagal disalin. Silakan salin dari bilah alamat.';
                });
            }
        });
    });
}

const villageOfficialForm = document.querySelector('[data-village-official-form]');

if (villageOfficialForm) {
    const sourceOptions = [...villageOfficialForm.querySelectorAll('input[name="person_source"]')];
    const residentFields = villageOfficialForm.querySelector('[data-resident-fields]');
    const externalFields = villageOfficialForm.querySelector('[data-external-fields]');
    const residentSelector = villageOfficialForm.querySelector('[data-resident-selector]');
    const residentSearch = residentSelector.querySelector('#resident-search');
    const residentId = residentSelector.querySelector('[data-resident-id]');
    const residentResults = residentSelector.querySelector('[data-resident-results]');
    const selectedResident = residentSelector.querySelector('[data-selected-resident]');
    const selectedResidentLabel = residentSelector.querySelector('[data-selected-resident-label]');
    const clearResidentButton = residentSelector.querySelector('[data-clear-resident]');
    const externalName = externalFields.querySelector('#name');
    let searchTimeout;
    let searchRequest;

    const showResidentResults = (message) => {
        residentResults.replaceChildren();
        const result = document.createElement('div');
        result.className = 'list-group-item text-secondary';
        result.textContent = message;
        residentResults.append(result);
        residentResults.hidden = false;
        residentSearch.setAttribute('aria-expanded', 'true');
    };

    const closeResidentResults = () => {
        residentResults.replaceChildren();
        residentResults.hidden = true;
        residentSearch.setAttribute('aria-expanded', 'false');
    };

    const updatePersonSource = () => {
        const isResident = sourceOptions.find((option) => option.checked)?.value === 'resident';

        residentFields.hidden = !isResident;
        externalFields.hidden = isResident;
        externalName.required = !isResident;

        if (!isResident) {
            window.clearTimeout(searchTimeout);
            searchRequest?.abort();
            closeResidentResults();
        }
    };

    const renderResidentResults = (residents) => {
        residentResults.replaceChildren();

        if (residents.length === 0) {
            showResidentResults('Penduduk tidak ditemukan atau sudah dipilih sebagai perangkat.');
            return;
        }

        for (const resident of residents) {
            const option = document.createElement('button');
            option.className = 'list-group-item list-group-item-action';
            option.type = 'button';
            option.setAttribute('role', 'option');
            option.textContent = `${resident.nik} - ${resident.name}`;
            option.addEventListener('click', () => {
                residentId.value = String(resident.id);
                selectedResidentLabel.textContent = `${resident.nik} - ${resident.name}`;
                selectedResident.hidden = false;
                residentSearch.value = '';
                residentSearch.setCustomValidity('');
                closeResidentResults();
            });
            residentResults.append(option);
        }

        residentResults.hidden = false;
        residentSearch.setAttribute('aria-expanded', 'true');
    };

    for (const option of sourceOptions) {
        option.addEventListener('change', updatePersonSource);
    }

    residentSearch.addEventListener('input', () => {
        const term = residentSearch.value.trim();

        residentId.value = '';
        selectedResident.hidden = true;
        residentSearch.setCustomValidity('');
        window.clearTimeout(searchTimeout);
        searchRequest?.abort();

        if (term.length < 2) {
            closeResidentResults();
            return;
        }

        showResidentResults('Mencari penduduk...');
        searchTimeout = window.setTimeout(async () => {
            const url = new URL(residentSelector.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', term);
            if (residentSelector.dataset.officialId) {
                url.searchParams.set('official_id', residentSelector.dataset.officialId);
            }
            searchRequest = new AbortController();

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: searchRequest.signal,
                });
                if (!response.ok) {
                    throw new Error(`Resident search failed with HTTP ${response.status}.`);
                }

                const payload = await response.json();
                if (!Array.isArray(payload.results)) {
                    throw new Error('Resident search returned an invalid response.');
                }
                if (residentSearch.value.trim() === term) {
                    renderResidentResults(payload.results);
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                console.error('NextSID could not search village residents.', error);
                if (residentSearch.value.trim() === term) {
                    showResidentResults('Pencarian gagal. Periksa koneksi lalu coba lagi.');
                }
            }
        }, 250);
    });

    clearResidentButton.addEventListener('click', () => {
        residentId.value = '';
        selectedResident.hidden = true;
        residentSearch.focus();
    });

    residentSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeResidentResults();
        }
    });

    villageOfficialForm.addEventListener('submit', (event) => {
        const isResident = sourceOptions.find((option) => option.checked)?.value === 'resident';
        if (isResident && residentId.value === '') {
            residentSearch.setCustomValidity('Pilih penduduk berdasarkan NIK atau nama terlebih dahulu.');
            residentSearch.reportValidity();
            event.preventDefault();
        }
    });

    updatePersonSource();
}

const lapakProductForm = document.querySelector('[data-lapak-product-form]');
const lapakResidentSelector = lapakProductForm?.querySelector('[data-lapak-resident-selector]');

if (lapakProductForm && lapakResidentSelector) {
    const residentSearch = lapakResidentSelector.querySelector('#lapak-resident');
    const residentId = lapakResidentSelector.querySelector('[data-lapak-resident-id]');
    const residentResults = lapakResidentSelector.querySelector('[data-lapak-resident-results]');
    const selectedResident = lapakResidentSelector.querySelector('[data-lapak-selected-resident]');
    const selectedResidentLabel = lapakResidentSelector.querySelector('[data-lapak-selected-resident-label]');
    const clearResidentButton = lapakResidentSelector.querySelector('[data-lapak-clear-resident]');
    let searchTimeout;
    let searchRequest;

    const closeResidentResults = () => {
        residentResults.replaceChildren();
        residentResults.hidden = true;
        residentSearch.setAttribute('aria-expanded', 'false');
    };

    const showResidentMessage = (message) => {
        residentResults.replaceChildren();
        const result = document.createElement('div');
        result.className = 'list-group-item text-secondary';
        result.textContent = message;
        residentResults.append(result);
        residentResults.hidden = false;
        residentSearch.setAttribute('aria-expanded', 'true');
    };

    residentSearch.addEventListener('input', () => {
        const term = residentSearch.value.trim();
        residentId.value = '';
        selectedResident.hidden = true;
        window.clearTimeout(searchTimeout);
        searchRequest?.abort();

        if (term.length < 2) {
            closeResidentResults();
            return;
        }

        showResidentMessage('Mencari penduduk...');
        searchTimeout = window.setTimeout(async () => {
            const url = new URL(lapakResidentSelector.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', term);
            searchRequest = new AbortController();

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: searchRequest.signal,
                });
                if (!response.ok) {
                    throw new Error(`Lapak resident search failed with HTTP ${response.status}.`);
                }

                const payload = await response.json();
                if (!Array.isArray(payload.results)) {
                    throw new Error('Lapak resident search returned an invalid response.');
                }

                residentResults.replaceChildren();
                if (payload.results.length === 0) {
                    showResidentMessage('Penduduk aktif tidak ditemukan.');
                    return;
                }

                for (const resident of payload.results) {
                    const option = document.createElement('button');
                    option.className = 'list-group-item list-group-item-action';
                    option.type = 'button';
                    option.setAttribute('role', 'option');
                    option.textContent = `${resident.name} · ${resident.dusun || 'Dusun tidak diisi'} · ${resident.has_service_account ? 'Layanan Mandiri' : 'tanpa Layanan Mandiri'}`;
                    option.addEventListener('click', () => {
                        residentId.value = String(resident.id);
                        selectedResidentLabel.textContent = `${resident.name} · ${resident.has_service_account ? 'Layanan Mandiri' : 'tanpa Layanan Mandiri'}`;
                        selectedResident.hidden = false;
                        residentSearch.value = '';
                        closeResidentResults();
                    });
                    residentResults.append(option);
                }

                if (residentSearch.value.trim() === term) {
                    residentResults.hidden = false;
                    residentSearch.setAttribute('aria-expanded', 'true');
                } else {
                    closeResidentResults();
                }
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                console.error('NextSID could not search lapak residents.', error);
                if (residentSearch.value.trim() === term) {
                    showResidentMessage('Pencarian gagal. Periksa koneksi lalu coba lagi.');
                }
            }
        }, 250);
    });

    clearResidentButton.addEventListener('click', () => {
        residentId.value = '';
        selectedResident.hidden = true;
        residentSearch.focus();
    });

    residentSearch.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeResidentResults();
        }
    });
}

for (const smartInsight of document.querySelectorAll('[data-smart-insight]')) {
    const tabs = [...smartInsight.querySelectorAll('[data-smart-insight-tab]')];
    const panels = [...smartInsight.querySelectorAll('[data-smart-insight-panel]')];

    if (tabs.length === 0 || panels.length === 0) {
        continue;
    }

    const activateTab = (tab, focus = false) => {
        const activePanelId = tab.getAttribute('aria-controls');

        for (const candidate of tabs) {
            const isActive = candidate === tab;

            candidate.classList.toggle('active', isActive);
            candidate.setAttribute('aria-selected', String(isActive));
            candidate.setAttribute('tabindex', isActive ? '0' : '-1');
        }

        for (const panel of panels) {
            panel.hidden = panel.id !== activePanelId;
        }

        if (focus) {
            tab.focus();
        }
    };

    smartInsight.classList.add('is-tabbed');
    activateTab(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);

    for (const [index, tab] of tabs.entries()) {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = index;

            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            activateTab(tabs[nextIndex], true);
        });
    }
}

for (const tabGroup of document.querySelectorAll('[data-article-sidebar-tabs]')) {
    const tabs = [...tabGroup.querySelectorAll('[data-article-sidebar-tab]')];
    const panels = [...tabGroup.querySelectorAll('[data-article-sidebar-panel]')];

    if (tabs.length === 0 || panels.length === 0) {
        continue;
    }

    const activateTab = (tab, focus = false) => {
        const activePanelId = tab.getAttribute('aria-controls');

        for (const candidate of tabs) {
            const isActive = candidate === tab;

            candidate.classList.toggle('active', isActive);
            candidate.setAttribute('aria-selected', String(isActive));
            candidate.setAttribute('tabindex', isActive ? '0' : '-1');
        }

        for (const panel of panels) {
            panel.hidden = panel.id !== activePanelId;
        }

        if (focus) {
            tab.focus();
        }
    };

    activateTab(tabs.find((tab) => tab.getAttribute('aria-selected') === 'true') || tabs[0]);

    for (const [index, tab] of tabs.entries()) {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = index;

            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            activateTab(tabs[nextIndex], true);
        });
    }
}

const identityTabs = [...document.querySelectorAll('[data-identity-tab]')];
const identityPanels = [...document.querySelectorAll('[data-identity-panel]')];

if (identityTabs.length > 0 && identityPanels.length > 0) {
    const activateIdentityTab = (tab) => {
        const activePanelId = tab.getAttribute('aria-controls');

        for (const identityTab of identityTabs) {
            const isActive = identityTab === tab;

            identityTab.classList.toggle('active', isActive);
            identityTab.setAttribute('aria-selected', String(isActive));
        }

        for (const panel of identityPanels) {
            panel.hidden = panel.id !== activePanelId;
        }
    };

    const invalidPanel = identityPanels.find((panel) => panel.querySelector('.is-invalid'));
    const initialTab = identityTabs.find((tab) => tab.getAttribute('aria-controls') === invalidPanel?.id)
        || identityTabs.find((tab) => tab.hash === window.location.hash)
        || identityTabs[0];

    activateIdentityTab(initialTab);

    for (const tab of identityTabs) {
        tab.addEventListener('click', (event) => {
            event.preventDefault();
            activateIdentityTab(tab);
            window.history.replaceState(null, '', tab.hash);
        });
    }
}

let nextSidInstallPrompt = null;
const pwaInstallButtons = [...document.querySelectorAll('[data-pwa-install]')];
const pwaInstallBanner = document.querySelector('[data-pwa-install-banner]');
const pwaInstallAction = document.querySelector('[data-pwa-install-action]');
const pwaInstallHelp = document.querySelector('[data-pwa-install-help]');
const pwaInstallDismiss = document.querySelector('[data-pwa-install-dismiss]');
const pwaInstallDismissedKey = 'nextsid-pwa-install-dismissed-at';
const pwaInstalledKey = 'nextsid-pwa-installed';
const pwaInstallInterval = 60 * 60 * 1000;
let pwaInstallTimer = null;

const readPwaPreference = (key) => {
    try {
        return window.localStorage.getItem(key);
    } catch (error) {
        console.warn('NextSID could not read PWA installation preferences.', error);
        return null;
    }
};

const savePwaPreference = (key, value) => {
    try {
        window.localStorage.setItem(key, value);
    } catch (error) {
        console.warn('NextSID could not save PWA installation preferences.', error);
    }
};

const isPwaInstalled = () => window.matchMedia('(display-mode: standalone)').matches
    || window.matchMedia('(display-mode: window-controls-overlay)').matches
    || window.navigator.standalone === true
    || readPwaPreference(pwaInstalledKey) === 'true';

const hidePwaInstallPrompt = () => {
    if (pwaInstallBanner) {
        pwaInstallBanner.hidden = true;
    }

    for (const button of pwaInstallButtons) {
        button.hidden = true;
    }
};

const showPwaInstallPrompt = () => {
    if (isPwaInstalled()) {
        hidePwaInstallPrompt();
        return;
    }

    if (pwaInstallBanner) {
        pwaInstallBanner.hidden = false;
    }
};

const schedulePwaInstallPrompt = (initialDelay = 2500) => {
    if (!pwaInstallBanner || isPwaInstalled()) {
        hidePwaInstallPrompt();
        return;
    }

    window.clearTimeout(pwaInstallTimer);
    const dismissedAt = Number(readPwaPreference(pwaInstallDismissedKey)) || 0;
    const remainingInterval = Math.max(0, pwaInstallInterval - (Date.now() - dismissedAt));
    const delay = dismissedAt === 0 ? initialDelay : remainingInterval;

    pwaInstallTimer = window.setTimeout(() => {
        if (document.visibilityState === 'visible') {
            showPwaInstallPrompt();
        } else {
            schedulePwaInstallPrompt(pwaInstallInterval);
        }
    }, delay);
};

const dismissPwaInstallPrompt = () => {
    savePwaPreference(pwaInstallDismissedKey, String(Date.now()));
    hidePwaInstallPrompt();
    schedulePwaInstallPrompt(pwaInstallInterval);
};

if (pwaInstallAction && pwaInstallHelp) {
    const isAppleMobile = /iPhone|iPad|iPod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    pwaInstallAction.textContent = 'Cara memasang';
    pwaInstallHelp.textContent = isAppleMobile
        ? 'Di Safari, tekan Bagikan lalu pilih Tambahkan ke Layar Utama.'
        : 'Buka menu browser lalu pilih Install app atau Tambahkan ke layar utama.';

    pwaInstallAction.addEventListener('click', async () => {
        if (!nextSidInstallPrompt) {
            pwaInstallHelp.hidden = !pwaInstallHelp.hidden;
            pwaInstallAction.textContent = pwaInstallHelp.hidden ? 'Cara memasang' : 'Tutup panduan';
            return;
        }

        try {
            await nextSidInstallPrompt.prompt();
            const choice = await nextSidInstallPrompt.userChoice;
            nextSidInstallPrompt = null;

            if (choice.outcome === 'accepted') {
                savePwaPreference(pwaInstalledKey, 'true');
                hidePwaInstallPrompt();
            } else {
                dismissPwaInstallPrompt();
            }
        } catch (error) {
            console.error('NextSID could not open the browser installation prompt.', error);
        }
    });
}

pwaInstallDismiss?.addEventListener('click', dismissPwaInstallPrompt);

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    nextSidInstallPrompt = event;

    if (!isPwaInstalled()) {
        schedulePwaInstallPrompt(0);
    }

    if (pwaInstallAction) {
        pwaInstallAction.textContent = 'Pasang aplikasi';
    }

    for (const button of pwaInstallButtons) {
        button.hidden = false;
    }
});

for (const button of pwaInstallButtons) {
    button.addEventListener('click', async () => {
        if (!nextSidInstallPrompt) {
            return;
        }

        try {
            await nextSidInstallPrompt.prompt();
            const choice = await nextSidInstallPrompt.userChoice;
            nextSidInstallPrompt = null;

            if (choice.outcome === 'accepted') {
                savePwaPreference(pwaInstalledKey, 'true');
                hidePwaInstallPrompt();
            } else {
                dismissPwaInstallPrompt();
            }
        } catch (error) {
            console.error('NextSID could not open the browser installation prompt.', error);
        }
    });
}

window.addEventListener('appinstalled', () => {
    nextSidInstallPrompt = null;
    savePwaPreference(pwaInstalledKey, 'true');
    window.clearTimeout(pwaInstallTimer);
    hidePwaInstallPrompt();

    for (const button of pwaInstallButtons) {
        button.hidden = true;
    }
});

schedulePwaInstallPrompt();

const updateConnectionStatus = () => {
    document.documentElement.classList.toggle('nextsid-offline', !navigator.onLine);
};

window.addEventListener('online', updateConnectionStatus);
window.addEventListener('offline', updateConnectionStatus);
updateConnectionStatus();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    const appPath = document.querySelector('meta[name="nextsid-app-path"]')?.content;

    if (appPath) {
        window.addEventListener('load', () => {
            const appBase = new URL(appPath, window.location.origin);
            const appScope = appBase.pathname || '/';
            const serviceWorkerUrl = new URL('/worker.js', appBase.origin);

            navigator.serviceWorker.register(serviceWorkerUrl, { scope: appScope, updateViaCache: 'none' })
                .catch((error) => console.error('NextSID service worker registration failed.', error));
        });
    }
}

for (const list of document.querySelectorAll('[data-widget-sort-list]')) {
    const form = document.querySelector('[data-widget-order-form]');
    const saveButton = document.querySelector('[data-widget-order-save]');
    const status = document.querySelector('[data-widget-order-status]');
    if (!form || !saveButton || !status) continue;

    let draggedRow = null;
    const rows = () => [...list.querySelectorAll(':scope > [data-widget-row]')];
    const markChanged = () => {
        saveButton.disabled = false;
        status.textContent = 'Urutan berubah. Simpan untuk menerapkannya pada halaman publik.';
        rows().forEach((row, index) => {
            const orderInput = row.querySelector('input[name="sort_order"]');
            if (orderInput) orderInput.value = String((index + 1) * 10);
        });
    };

    for (const row of rows()) {
        row.addEventListener('dragstart', (event) => {
            if (!event.target.closest('[data-widget-drag-handle]')) {
                event.preventDefault();
                return;
            }
            draggedRow = row;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', row.dataset.widgetRow);
            row.classList.add('is-dragging');
        });
        row.addEventListener('dragover', (event) => {
            if (!draggedRow || draggedRow === row) return;
            event.preventDefault();
            const bounds = row.getBoundingClientRect();
            const insertAfter = event.clientY > bounds.top + bounds.height / 2;
            list.insertBefore(draggedRow, insertAfter ? row.nextSibling : row);
        });
        row.addEventListener('drop', (event) => {
            if (!draggedRow) return;
            event.preventDefault();
            markChanged();
        });
        row.addEventListener('dragend', () => {
            row.classList.remove('is-dragging');
            draggedRow = null;
        });

        row.querySelectorAll('[data-widget-move]').forEach((button) => {
            button.addEventListener('click', () => {
                const sibling = button.dataset.widgetMove === 'up' ? row.previousElementSibling : row.nextElementSibling;
                if (!sibling) return;

                if (button.dataset.widgetMove === 'up') {
                    list.insertBefore(row, sibling);
                } else {
                    list.insertBefore(sibling, row);
                }
                markChanged();
                row.querySelector(`[data-widget-move="${button.dataset.widgetMove}"]`)?.focus();
            });
        });
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        form.querySelectorAll('[data-generated-widget-order]').forEach((input) => input.remove());
        rows().forEach((row) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'widget_ids[]';
            input.value = row.dataset.widgetRow;
            input.dataset.generatedWidgetOrder = 'true';
            form.append(input);
        });
        HTMLFormElement.prototype.submit.call(form);
    });
}

const mapContainers = [...document.querySelectorAll('.nextsid-map')];

if (mapContainers.length > 0) {
    let mapsStarted = false;
    const startMaps = () => {
        if (mapsStarted) return;
        mapsStarted = true;
        initializeMaps().catch((error) => {
            console.error('NextSID could not initialize the map.', error);
            for (const container of mapContainers) {
                const message = document.createElement('div');
                message.className = 'alert alert-danger m-3';
                message.textContent = 'Peta gagal dimuat. Periksa koneksi, API key, dan konfigurasi penyedia peta.';
                container.replaceChildren(message);
            }
        });
    };

    const initializeMaps = async () => {
        const [leafletModule] = await Promise.all([
            import('leaflet'),
            import('leaflet/dist/leaflet.css'),
        ]);
        const L = leafletModule.default;
        window.L = L;
        L.Icon.Default.mergeOptions({
            iconRetinaUrl: markerIconRetinaUrl,
            iconUrl: markerIconUrl,
            shadowUrl: markerShadowUrl,
        });

        await Promise.all([
            import('leaflet-draw'),
            import('leaflet-draw/dist/leaflet.draw.css'),
        ]);

        for (const container of mapContainers) {
            const config = JSON.parse(container.dataset.mapConfig);
            const mapMode = container.dataset.mapMode;
            const mapboxTypes = {
                3: ['Mapbox Streets', 'streets-v11'],
                4: ['Mapbox Satellite', 'satellite-v9'],
                5: ['Mapbox Satellite-Street', 'satellite-streets-v11'],
            };
            const osmLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19,
            });
            const hotLayer = L.tileLayer('https://tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors, Tiles style by Humanitarian OpenStreetMap Team',
                maxZoom: 19,
            });
            const baseLayers = {
                OpenStreetMap: osmLayer,
                'OpenStreetMap H.O.T.': hotLayer,
            };
            let mapboxFallbackApplied = false;
            let selectedLayer;
            let warning;
            const showWarning = (message) => {
                if (!warning) {
                    warning = document.createElement('div');
                    warning.className = 'alert alert-warning mx-3 mt-3';
                    container.insertAdjacentElement('beforebegin', warning);
                }
                warning.textContent = message;
            };

            const map = L.map(container, { preferCanvas: true }).setView(
                [config.latitude, config.longitude],
                config.zoom,
            );

            if (config.mapboxToken) {
                for (const [type, [label, styleId]] of Object.entries(mapboxTypes)) {
                    const layer = L.tileLayer(
                        `https://api.mapbox.com/styles/v1/mapbox/${styleId}/tiles/512/{z}/{x}/{y}?access_token=${encodeURIComponent(config.mapboxToken)}`,
                        {
                            attribution: '© <a href="https://www.mapbox.com/about/maps/">Mapbox</a> © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                            tileSize: 512,
                            zoomOffset: -1,
                            maxZoom: 20,
                        },
                    );
                    baseLayers[label] = layer;
                    layer.on('tileerror', () => {
                        if (!map.hasLayer(layer) || mapboxFallbackApplied) {
                            return;
                        }
                        mapboxFallbackApplied = true;
                        map.removeLayer(layer);
                        osmLayer.addTo(map);
                        showWarning('Tile Mapbox gagal dimuat. Peta sementara memakai OpenStreetMap; periksa token dan pembatasan domain di Pengaturan peta.');
                    });
                    if (String(type) === String(config.mapType)) {
                        selectedLayer = layer;
                    }
                }
            }

            (selectedLayer || osmLayer).addTo(map);
            L.control.layers(baseLayers).addTo(map);

            if (mapboxTypes[config.mapType] && !config.mapboxToken) {
                showWarning('Mapbox public access token belum tersedia. Peta sementara memakai OpenStreetMap; atur token di Pengaturan peta.');
            }

            if (container.dataset.mapOffice) {
                const office = JSON.parse(container.dataset.mapOffice);

                if (office) {
                    const marker = L.marker([office.latitude, office.longitude]).addTo(map);
                    const label = document.createElement('span');
                    label.textContent = `Kantor Desa ${office.name}`;
                    marker.bindPopup(label);
                }
            }

            if (container.dataset.mapFeatures) {
                const features = JSON.parse(container.dataset.mapFeatures);

                for (const feature of features) {
                    const layer = L.geoJSON({ type: 'Feature', geometry: feature.geometry }, {
                        pointToLayer: (_, latlng) => L.circleMarker(latlng, {
                            radius: 7,
                            color: '#206bc4',
                            fillColor: '#ffffff',
                            fillOpacity: 0.9,
                            weight: 3,
                        }),
                        style: { color: '#206bc4', weight: 3, fillOpacity: 0.2 },
                    });
                    const popup = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = feature.name;
                    popup.append(title);

                    if (feature.description) {
                        const description = document.createElement('p');
                        description.className = 'mb-0 mt-1';
                        description.textContent = feature.description;
                        popup.append(description);
                    }

                    layer.bindPopup(popup).addTo(map);
                }
            }

            let boundaryLayer;
            if (container.dataset.mapBoundary && mapMode !== 'boundary') {
                const boundary = JSON.parse(container.dataset.mapBoundary);

                if (boundary) {
                    const boundaryGeoJson = mapMode === 'boundary' ? boundary : boundary.geojson;
                    const boundaryStyle = mapMode === 'boundary'
                        ? {
                            color: container.dataset.borderColor,
                            fillColor: container.dataset.fillColor,
                        }
                        : {
                            color: boundary.borderColor,
                            fillColor: boundary.fillColor,
                        };

                    boundaryLayer = L.geoJSON(boundaryGeoJson, {
                        style: {
                            ...boundaryStyle,
                            fillOpacity: 0.24,
                            weight: 3,
                        },
                    }).addTo(map);
                }
            }

            if (container.dataset.mapFitBoundary === 'true' && boundaryLayer?.getBounds().isValid()) {
                map.fitBounds(boundaryLayer.getBounds(), { padding: [18, 18] });
            }

            if (mapMode === 'office') {
                const form = container.closest('form');
                const latitudeInput = form.querySelector('[name="office_latitude"]');
                const longitudeInput = form.querySelector('[name="office_longitude"]');
                const zoomInput = form.querySelector('[name="zoom"]');
                const inputLatitude = Number(latitudeInput.value);
                const inputLongitude = Number(longitudeInput.value);
                const initialLatitude = Number.isFinite(inputLatitude) && inputLatitude >= -85 && inputLatitude <= 85
                    ? inputLatitude
                    : config.latitude;
                const initialLongitude = Number.isFinite(inputLongitude) && inputLongitude >= -180 && inputLongitude <= 180
                    ? inputLongitude
                    : config.longitude;
                const inputZoom = Number(zoomInput.value);

                if (Number.isInteger(inputZoom) && inputZoom >= 3 && inputZoom <= 20) {
                    map.setView([initialLatitude, initialLongitude], inputZoom);
                }

                const marker = L.marker([initialLatitude, initialLongitude], { draggable: true }).addTo(map);
                const setCoordinates = (latitude, longitude) => {
                    latitudeInput.value = latitude.toFixed(7);
                    longitudeInput.value = longitude.toFixed(7);
                };
                const updateMarker = () => {
                    const latitude = Number(latitudeInput.value);
                    const longitude = Number(longitudeInput.value);

                    if (
                        Number.isFinite(latitude) && latitude >= -85 && latitude <= 85
                        && Number.isFinite(longitude) && longitude >= -180 && longitude <= 180
                    ) {
                        marker.setLatLng([latitude, longitude]);
                        map.panTo([latitude, longitude]);
                    }
                };

                setCoordinates(initialLatitude, initialLongitude);
                marker.on('dragend', () => {
                    const position = marker.getLatLng();
                    setCoordinates(position.lat, position.lng);
                });
                map.on('click', (event) => {
                    marker.setLatLng(event.latlng);
                    setCoordinates(event.latlng.lat, event.latlng.lng);
                });
                latitudeInput.addEventListener('change', updateMarker);
                longitudeInput.addEventListener('change', updateMarker);
                zoomInput.addEventListener('change', () => {
                    const zoom = Number(zoomInput.value);

                    if (Number.isInteger(zoom) && zoom >= 3 && zoom <= 20) {
                        map.setZoom(zoom);
                    }
                });
                map.on('zoomend', () => {
                    zoomInput.value = map.getZoom();
                });

                const locateButton = form.querySelector('[data-map-geolocate]');
                locateButton?.addEventListener('click', () => {
                    map.once('locationfound', (event) => {
                        marker.setLatLng(event.latlng);
                        setCoordinates(event.latlng.lat, event.latlng.lng);
                        map.setView(event.latlng, Math.max(map.getZoom(), 16));
                    });
                    map.once('locationerror', (event) => {
                        const message = document.createElement('div');
                        message.className = 'alert alert-warning mt-2';
                        message.textContent = event.message || 'Lokasi perangkat tidak dapat diperoleh.';
                        container.insertAdjacentElement('afterend', message);
                    });
                    map.locate({ enableHighAccuracy: true, timeout: 10000 });
                });
            }

            if (mapMode === 'boundary') {
                const form = container.closest('form');
                const geometryInput = form.querySelector('[name="boundary_geojson"]');
                const fillColorInput = form.querySelector('[name="boundary_fill_color"]');
                const borderColorInput = form.querySelector('[name="boundary_border_color"]');
                const boundaryGroup = new L.FeatureGroup().addTo(map);
                const style = () => ({
                    color: borderColorInput.value,
                    fillColor: fillColorInput.value,
                    fillOpacity: 0.24,
                    weight: 3,
                });
                const savedBoundary = JSON.parse(container.dataset.mapBoundary || 'null');
                const applyStyle = () => boundaryGroup.eachLayer((layer) => layer.setStyle(style()));
                const saveGeometry = () => {
                    geometryInput.value = boundaryGroup.getLayers().length > 0
                        ? JSON.stringify(boundaryGroup.toGeoJSON())
                        : '';
                };

                if (savedBoundary) {
                    L.geoJSON(savedBoundary, { style }).eachLayer((layer) => boundaryGroup.addLayer(layer));
                }

                new L.Control.Draw({
                    draw: {
                        marker: false,
                        polyline: false,
                        polygon: { allowIntersection: false, showArea: true },
                        rectangle: false,
                        circle: false,
                        circlemarker: false,
                    },
                    edit: { featureGroup: boundaryGroup, remove: true },
                }).addTo(map);

                map.on(L.Draw.Event.CREATED, (event) => {
                    event.layer.setStyle(style());
                    boundaryGroup.addLayer(event.layer);
                    saveGeometry();
                });
                map.on(L.Draw.Event.EDITED, saveGeometry);
                map.on(L.Draw.Event.DELETED, saveGeometry);
                fillColorInput.addEventListener('input', applyStyle);
                borderColorInput.addEventListener('input', applyStyle);
                form.querySelector('[data-clear-boundary]')?.addEventListener('click', () => {
                    boundaryGroup.clearLayers();
                    saveGeometry();
                });
            }

            if (container.classList.contains('nextsid-map-draw')) {
                const type = container.dataset.mapType;
                const featureGroup = new L.FeatureGroup().addTo(map);
                const geometryInput = container.closest('form').querySelector('[name="geometry"]');
                const allowed = {
                    titik: { marker: true, polyline: false, polygon: false },
                    garis: { marker: false, polyline: true, polygon: false },
                    jalur: { marker: false, polyline: true, polygon: false },
                    area: { marker: false, polyline: false, polygon: true },
                    poligon: { marker: false, polyline: false, polygon: true },
                    rencana: { marker: true, polyline: true, polygon: true },
                }[type];
                const existingGeometry = JSON.parse(container.dataset.mapGeometry || 'null');

                if (existingGeometry) {
                    L.geoJSON({ type: 'Feature', geometry: existingGeometry }).eachLayer((layer) => {
                        featureGroup.addLayer(layer);
                    });
                }

                new L.Control.Draw({
                    draw: {
                        marker: allowed.marker,
                        polyline: allowed.polyline,
                        polygon: allowed.polygon,
                        rectangle: false,
                        circle: false,
                        circlemarker: false,
                    },
                    edit: { featureGroup, remove: true },
                }).addTo(map);

                map.on(L.Draw.Event.CREATED, (event) => {
                    featureGroup.clearLayers();
                    featureGroup.addLayer(event.layer);
                    geometryInput.value = JSON.stringify(event.layer.toGeoJSON().geometry);
                });
                map.on(L.Draw.Event.EDITED, () => {
                    const [layer] = featureGroup.getLayers();
                    geometryInput.value = layer ? JSON.stringify(layer.toGeoJSON().geometry) : '';
                });
                map.on(L.Draw.Event.DELETED, () => {
                    geometryInput.value = '';
                });
            }

            window.setTimeout(() => map.invalidateSize(), 0);
        }
    };

    if ('IntersectionObserver' in window) {
        const mapObserver = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                mapObserver.disconnect();
                startMaps();
            }
        }, { rootMargin: '320px 0px' });
        mapContainers.forEach((container) => mapObserver.observe(container));
    } else {
        startMaps();
    }
}
