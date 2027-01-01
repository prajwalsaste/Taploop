import './bootstrap';
import Alpine from 'alpinejs';
import { registerTapLoopMediaUploader } from './media-uploader';
import {
    createIcons,
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    ArrowUpRight,
    Award,
    BadgeCheck,
    BarChart3,
    Bell,
    Building2,
    Calendar,
    Camera,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    ChevronUp,
    Circle,
    CircleDot,
    Clock,
    Coffee,
    Compass,
    ConciergeBell,
    Copy,
    CreditCard,
    Crop,
    Download,
    Edit3,
    ExternalLink,
    Eye,
    EyeOff,
    FileSpreadsheet,
    Flame,
    Gamepad2,
    Gift,
    Globe,
    Heart,
    HelpCircle,
    History,
    Image,
    IndianRupee,
    KeyRound,
    Layers,
    LayoutDashboard,
    List,
    Lock,
    LogOut,
    Mail,
    MapPin,
    Maximize2,
    Menu,
    MessageSquare,
    Minimize2,
    MoreVertical,
    Palette,
    Pencil,
    Phone,
    Plus,
    PlusCircle,
    PlusSquare,
    Printer,
    QrCode,
    Radio,
    RefreshCw,
    RotateCw,
    ScanLine,
    Search,
    Send,
    Settings,
    Share,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Sliders,
    SlidersHorizontal,
    Smartphone,
    Snowflake,
    Sparkles,
    Stamp,
    Star,
    Store,
    Tag,
    Ticket,
    Trash2,
    TrendingUp,
    Unlock,
    Upload,
    User,
    UserPlus,
    Users,
    Utensils,
    Volume2,
    VolumeX,
    Wallet,
    Wifi,
    X,
    XCircle,
    Zap,
    ZoomIn,
    ZoomOut,
} from 'lucide';

window.Alpine = Alpine;
registerTapLoopMediaUploader();

let chartPromise = null;
window.loadChartJs = async () => {
    if (window.Chart) return window.Chart;
    if (!chartPromise) {
        chartPromise = import('chart.js').then((m) => {
            const {
                Chart,
                BarController,
                BarElement,
                DoughnutController,
                ArcElement,
                LineController,
                LineElement,
                PointElement,
                CategoryScale,
                LinearScale,
                Tooltip,
                Legend,
                Filler,
            } = m;
            Chart.register(
                BarController,
                BarElement,
                DoughnutController,
                ArcElement,
                LineController,
                LineElement,
                PointElement,
                CategoryScale,
                LinearScale,
                Tooltip,
                Legend,
                Filler
            );
            window.Chart = Chart;
            return window.Chart;
        });
    }
    return chartPromise;
};

let gamesPromise = null;
window.loadTapLoopGames = async () => {
    if (!gamesPromise) {
        gamesPromise = import('./games-lazy.js').then((m) => m.createTapLoopGamesState);
    }
    return gamesPromise;
};

let qrPromise = null;
window.loadQrScanner = async () => {
    if (window.Html5Qrcode) return window.Html5Qrcode;
    if (!qrPromise) {
        qrPromise = import('html5-qrcode').then((m) => {
            window.Html5Qrcode = m.Html5Qrcode;
            return window.Html5Qrcode;
        });
    }
    return qrPromise;
};

const iconSet = {
    Activity,
    AlertCircle,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    ArrowUpRight,
    Award,
    BadgeCheck,
    BarChart3,
    Bell,
    Building2,
    Calendar,
    Camera,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    ChevronUp,
    Circle,
    CircleDot,
    Clock,
    Coffee,
    Compass,
    ConciergeBell,
    Copy,
    CreditCard,
    Crop,
    Download,
    Edit3,
    ExternalLink,
    Eye,
    EyeOff,
    FileSpreadsheet,
    Flame,
    Gamepad2,
    Gift,
    Globe,
    Heart,
    HelpCircle,
    History,
    Image,
    IndianRupee,
    KeyRound,
    Layers,
    LayoutDashboard,
    List,
    Lock,
    LogOut,
    Mail,
    MapPin,
    Maximize2,
    Menu,
    MessageSquare,
    Minimize2,
    MoreVertical,
    Palette,
    Pencil,
    Phone,
    Plus,
    PlusCircle,
    PlusSquare,
    Printer,
    QrCode,
    Radio,
    RefreshCw,
    RotateCw,
    ScanLine,
    Search,
    Send,
    Settings,
    Share,
    Shield,
    ShieldAlert,
    ShieldCheck,
    Sliders,
    SlidersHorizontal,
    Smartphone,
    Snowflake,
    Sparkles,
    Stamp,
    Star,
    Store,
    Tag,
    Ticket,
    Trash2,
    TrendingUp,
    Unlock,
    Upload,
    User,
    UserPlus,
    Users,
    Utensils,
    Volume2,
    VolumeX,
    Wallet,
    Wifi,
    X,
    XCircle,
    Zap,
    ZoomIn,
    ZoomOut,
};

window.refreshLucideIcons = () => {
    createIcons({ icons: iconSet });
};

window.copyTextToClipboard = async (text, toastMessage = 'Copied to clipboard') => {
    try {
        await navigator.clipboard.writeText(text);
        window.dispatchEvent(new CustomEvent('taploop-toast', { detail: { message: toastMessage, type: 'success' } }));
    } catch {
        const input = document.createElement('textarea');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        window.dispatchEvent(new CustomEvent('taploop-toast', { detail: { message: toastMessage, type: 'success' } }));
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.refreshLucideIcons();
});

window.clearTapLoopPwaCache = async () => {
    try {
        if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
            navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_CACHES' });
        }
    } catch {}
};

(() => {
    const checkStandalone = () =>
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;

    const checkIosSafari = () => {
        const ua = navigator.userAgent || '';
        const iOS = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const safari = /Safari/i.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS|Android/i.test(ua);
        return iOS && safari;
    };

    const checkFullscreenSupported = () =>
        Boolean(document.fullscreenEnabled || document.webkitFullscreenEnabled);

    const getFullscreenElement = () =>
        document.fullscreenElement || document.webkitFullscreenElement || null;

    let deferredInstallEvent = null;

    Alpine.store('pwa', {
        isStandalone: checkStandalone(),
        fullscreenSupported: checkFullscreenSupported(),
        isFullscreen: Boolean(getFullscreenElement()),
        canInstallNative: false,
        isIosInstallable: checkIosSafari() && !checkStandalone(),
        installDismissed: (() => {
            try { return localStorage.getItem('taploop_a2hs_dismissed') === '1'; } catch { return false; }
        })(),
        iosInstallSheetOpen: false,
        keyboardOpen: false,

        shouldShowInstallPrompt() {
            if (this.isStandalone || this.installDismissed) return false;
            return this.canInstallNative || this.isIosInstallable;
        },

        dismissInstallPrompt() {
            this.installDismissed = true;
            this.iosInstallSheetOpen = false;
            try { localStorage.setItem('taploop_a2hs_dismissed', '1'); } catch {}
        },

        async promptInstall() {
            if (deferredInstallEvent) {
                try {
                    deferredInstallEvent.prompt();
                    const choice = await deferredInstallEvent.userChoice;
                    if (choice && choice.outcome === 'accepted') {
                        this.canInstallNative = false;
                    }
                } catch {}
                deferredInstallEvent = null;
                this.canInstallNative = false;
                return;
            }
            if (this.isIosInstallable) {
                this.iosInstallSheetOpen = true;
            }
        },

        async toggleFullscreen() {
            if (!this.fullscreenSupported) {
                window.dispatchEvent(new CustomEvent('taploop-toast', {
                    detail: { message: 'Fullscreen mode is not supported by this browser. Use Add to Home Screen for standalone view.', type: 'error' },
                }));
                return;
            }
            try {
                if (getFullscreenElement()) {
                    if (document.exitFullscreen) {
                        await document.exitFullscreen();
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    }
                } else {
                    const target = document.documentElement;
                    if (target.requestFullscreen) {
                        try {
                            await target.requestFullscreen({ navigationUI: 'hide' });
                        } catch {
                            await target.requestFullscreen();
                        }
                    } else if (target.webkitRequestFullscreen) {
                        target.webkitRequestFullscreen();
                    }
                }
            } catch {
                window.dispatchEvent(new CustomEvent('taploop-toast', {
                    detail: { message: 'Fullscreen unavailable in this browser context.', type: 'error' },
                }));
            }
        },
    });

    const syncDisplayAndFs = () => {
        const store = Alpine.store('pwa');
        store.isStandalone = checkStandalone();
        store.isFullscreen = Boolean(getFullscreenElement());
        store.isIosInstallable = checkIosSafari() && !store.isStandalone;
    };

    document.addEventListener('fullscreenchange', syncDisplayAndFs);
    document.addEventListener('webkitfullscreenchange', syncDisplayAndFs);

    try {
        window.matchMedia('(display-mode: standalone)').addEventListener('change', syncDisplayAndFs);
    } catch {}

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallEvent = e;
        const store = Alpine.store('pwa');
        store.canInstallNative = !checkStandalone();
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallEvent = null;
        const store = Alpine.store('pwa');
        store.canInstallNative = false;
        store.isStandalone = true;
    });

    if (window.visualViewport) {
        const baseHeight = Math.max(window.innerHeight || 0, window.visualViewport.height || 0);
        window.visualViewport.addEventListener('resize', () => {
            const vpH = window.visualViewport.height;
            Alpine.store('pwa').keyboardOpen = vpH < baseHeight * 0.78 && window.innerWidth <= 768;
        });
    }

    if ('serviceWorker' in navigator && document.querySelector('meta[name="taploop-pwa"]')) {
        const isSecureContextForSw =
            window.location.protocol === 'https:' ||
            window.location.hostname === 'localhost' ||
            window.location.hostname === '127.0.0.1';
        if (isSecureContextForSw) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
            });
        }
    }
})();

Alpine.start();
