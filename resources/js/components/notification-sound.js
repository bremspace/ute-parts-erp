/**
 * Notification Audio Synthesizer (Web Audio API).
 * Preset suara dibuat SINTETIK — tanpa MP3, tanpa latency jaringan, aman offline/PWA.
 * Konfigurasi berasal dari preferensi user (Notification Center) via window.UTE_SOUND_CONFIG.
 */

let audioCtx = null;

function getAudioContext() {
    if (!audioCtx) {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (AudioContextClass) audioCtx = new AudioContextClass();
    }
    return audioCtx;
}

['click', 'touchstart', 'keydown'].forEach((evt) => {
    window.addEventListener(evt, () => {
        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') ctx.resume().catch(() => {});
    }, { once: true, passive: true });
});

export const UTE_SOUND_PRESETS = ['chime', 'pulse', 'bell', 'urgent', 'success', 'silent'];

const config = {
    enabled: true,
    preset: 'chime',
    events: {},
};

/** Terima konfigurasi terbaru dari server (Livewire) saat user mengubah preferensi. */
export function setUteSoundConfig(next = {}) {
    if (next && typeof next === 'object') {
        if (typeof next.enabled === 'boolean') config.enabled = next.enabled;
        if (next.preset) config.preset = next.preset;
        if (next.events && typeof next.events === 'object') config.events = next.events;
    }
    try { localStorage.setItem('ute-notification-sound-config', JSON.stringify(config)); } catch (e) {}
}

(function bootstrap() {
    try {
        const saved = localStorage.getItem('ute-notification-sound-config');
        if (saved) setUteSoundConfig(JSON.parse(saved));
    } catch (e) {}
    if (window.UTE_SOUND_CONFIG) setUteSoundConfig(window.UTE_SOUND_CONFIG);
})();

export function isUteNotificationSoundEnabled() {
    return Boolean(config.enabled);
}

export function toggleUteNotificationSound() {
    config.enabled = !config.enabled;
    setUteSoundConfig({ enabled: config.enabled });
    return config.enabled;
}

export function getUteSoundPreset() {
    return config.preset || 'chime';
}

export function getUteSoundEventMap() {
    return { ...config.events };
}

/** Peta tipe lama → preset, supaya pemanggil existing tetap berbunyi. */
const TYPE_TO_PRESET = {
    default: 'chime', info: 'chime', success: 'success',
    warning: 'urgent', error: 'urgent', approval: 'urgent',
    stok: 'pulse', transaksi: 'urgent', servis: 'chime',
    member: 'success', keuangan: 'bell', sistem: 'chime',
};

function resolvePreset(type, soundEvent) {
    if (soundEvent && config.events[soundEvent] !== undefined) {
        return config.events[soundEvent];
    }
    if (config.events[type] !== undefined) return config.events[type];
    if (UTE_SOUND_PRESETS.includes(type)) return type;
    return TYPE_TO_PRESET[type] || config.preset || 'chime';
}

function tone(ctx, freq, start, dur, wave = 'sine', peak = 0.3) {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = wave;
    osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
    gain.gain.setValueAtTime(0.001, ctx.currentTime + start);
    gain.gain.exponentialRampToValueAtTime(peak, ctx.currentTime + start + 0.015);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + dur);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(ctx.currentTime + start);
    osc.stop(ctx.currentTime + start + dur);
}

/**
 * Main sound synthesizer.
 * @param {'default'|'urgent'|'warning'|'error'|'success'|'info'|'approval'|string} type
 * @param {string|null} soundEvent kategori notifikasi (transaksi, member, approval, ...)
 */
export function playUteNotificationSound(type = 'default', soundEvent = null) {
    if (!isUteNotificationSoundEnabled()) return;

    const preset = resolvePreset(type, soundEvent);
    if (preset === 'silent') return;

    try {
        const ctx = getAudioContext();
        if (!ctx) return;
        if (ctx.state === 'suspended') {
            ctx.resume().then(() => playUteNotificationSound(type, soundEvent)).catch(() => {});
            return;
        }

        switch (preset) {
            case 'urgent':
                tone(ctx, 740, 0, 0.09, 'triangle', 0.35);
                tone(ctx, 880, 0.10, 0.09, 'triangle', 0.35);
                tone(ctx, 1046.5, 0.20, 0.16, 'triangle', 0.35);
                break;
            case 'success':
                tone(ctx, 523.25, 0, 0.09, 'sine', 0.28);
                tone(ctx, 659.25, 0.08, 0.10, 'sine', 0.28);
                tone(ctx, 1046.50, 0.18, 0.28, 'sine', 0.28);
                break;
            case 'pulse':
                tone(ctx, 880, 0, 0.10, 'sine', 0.22);
                tone(ctx, 880, 0.16, 0.10, 'sine', 0.22);
                break;
            case 'bell':
                tone(ctx, 1318.5, 0, 0.45, 'sine', 0.24);
                tone(ctx, 1975.5, 0.02, 0.30, 'triangle', 0.10);
                break;
            case 'chime':
            default:
                tone(ctx, 587.33, 0, 0.35, 'sine', 0.30);
                tone(ctx, 880.00, 0.06, 0.29, 'triangle', 0.20);
                break;
        }
    } catch (e) {
        // Audio context diblokir browser — diamkan, jangan ganggu UX.
    }
}

// Expose globally
window.UTE_SOUND_PRESETS = UTE_SOUND_PRESETS;
window.setUteSoundConfig = setUteSoundConfig;
window.playUteNotificationSound = playUteNotificationSound;
window.toggleUteNotificationSound = toggleUteNotificationSound;
window.isUteNotificationSoundEnabled = isUteNotificationSoundEnabled;
window.getUteSoundPreset = getUteSoundPreset;
window.getUteSoundEventMap = getUteSoundEventMap;
