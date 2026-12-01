<script>
    (() => {
        let savedTheme = null;
        let savedTextSize = null;
        let savedMonochrome = null;

        try {
            savedTheme = localStorage.getItem('nextsid-theme');
            savedTextSize = localStorage.getItem('nextsid-admin-text-size');
            savedMonochrome = localStorage.getItem('nextsid-admin-monochrome-v2');
        } catch (error) {
            console.error('NextSID could not read the saved display preferences.', error);
        }

        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset.bsTheme = ['dark', 'light'].includes(savedTheme)
            ? savedTheme
            : (systemPrefersDark ? 'dark' : 'light');
        document.documentElement.dataset.adminTextSize = ['small', 'normal', 'large'].includes(savedTextSize)
            ? savedTextSize
            : 'normal';
        document.documentElement.dataset.adminMonochrome = savedMonochrome === 'true' ? 'true' : 'false';
    })();
</script>
