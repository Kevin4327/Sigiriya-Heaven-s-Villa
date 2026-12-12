import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.nexaBookingShell = (config = {}) => ({
    nav: false,
    isDesktop: window.innerWidth >= 768,
    sidebarCollapsed: localStorage.getItem('nexa_booking_sidebar_collapsed') === '1',
    darkMode: localStorage.getItem('nexa_theme') === 'dark',
    soundEnabled: localStorage.getItem('nexa_booking_sound') !== '0',
    lastSeenId: Number(config.initialLatestId || 0),
    pollUrl: config.pollUrl || null,
    deferredInstallPrompt: null,
    canInstall: false,

    init() {
        window.addEventListener('resize', () => {
            this.isDesktop = window.innerWidth >= 768;
        });
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            this.deferredInstallPrompt = e;
            this.canInstall = true;
        });
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
        if (this.pollUrl) {
            setInterval(() => this.pollNotifications(), 20000);
        }
    },

    async installApp() {
        if (!this.deferredInstallPrompt) return;
        this.deferredInstallPrompt.prompt();
        await this.deferredInstallPrompt.userChoice;
        this.deferredInstallPrompt = null;
        this.canInstall = false;
    },

    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('nexa_booking_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0');
    },

    toggleTheme() {
        this.darkMode = !this.darkMode;
        if (this.darkMode) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('nexa_theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('nexa_theme', 'light');
        }
    },

    toggleSound() {
        this.soundEnabled = !this.soundEnabled;
        localStorage.setItem('nexa_booking_sound', this.soundEnabled ? '1' : '0');
        if (this.soundEnabled) {
            this.playChime();
        }
    },

    playChime() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const now = ctx.currentTime;
            [587.33, 880].forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.12);
                gain.gain.setValueAtTime(0.001, now + idx * 0.12);
                gain.gain.exponentialRampToValueAtTime(0.08, now + idx * 0.12 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.12 + 0.28);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + idx * 0.12);
                osc.stop(now + idx * 0.12 + 0.3);
            });
        } catch (e) {}
    },

    async pollNotifications() {
        if (!this.pollUrl) return;
        try {
            const res = await fetch(this.pollUrl, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (data.latest_id && data.latest_id > this.lastSeenId) {
                this.lastSeenId = data.latest_id;
                if (this.soundEnabled) {
                    this.playChime();
                }
            }
        } catch (e) {}
    },
});

Alpine.start();
