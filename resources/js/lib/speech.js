import { ref, watch } from 'vue';

export const soundOn = ref(localStorage.getItem('tf-sound') !== 'off');
watch(soundOn, (on) => localStorage.setItem('tf-sound', on ? 'on' : 'off'));

// A voice she picked herself (by name). Empty = choose a female voice automatically.
export const voiceName = ref(localStorage.getItem('tf-voice') ?? '');
watch(voiceName, (name) => localStorage.setItem('tf-voice', name));

// English voices on this device, female ones first.
export const voices = ref([]);

const supported = typeof window !== 'undefined' && 'speechSynthesis' in window;

// Female voices on Mac/iPad (Apple), Chrome (Google) and Edge/Windows (Microsoft), best first.
const FEMALE_NAMES = [
    'Google UK English Female',
    'Serena', 'Kate', 'Martha', 'Stephanie', 'Flo', 'Shelley', 'Sandy',
    'Sonia', 'Libby', 'Maisie', 'Hazel', 'Susan',
    'Moira', 'Fiona', 'Karen', 'Tessa', 'Samantha', 'Kathy', 'Allison', 'Ava', 'Victoria',
    'Zira', 'Aria', 'Jenny', 'Grandma',
];

const femaleRank = (voice) => {
    const i = FEMALE_NAMES.findIndex((name) => voice.name.includes(name));
    if (i !== -1) return i;
    return /female/i.test(voice.name) ? FEMALE_NAMES.length : -1;
};

export const isFemale = (voice) => femaleRank(voice) !== -1;

function loadVoices() {
    if (!supported) return;
    const english = window.speechSynthesis.getVoices().filter((v) => v.lang?.toLowerCase().replace('_', '-').startsWith('en'));
    voices.value = english.sort((a, b) => {
        const ra = femaleRank(a), rb = femaleRank(b);
        if (ra === -1 && rb === -1) return a.name.localeCompare(b.name);
        if (ra === -1) return 1;
        if (rb === -1) return -1;
        return ra - rb;
    });
}

if (supported) {
    loadVoices();
    window.speechSynthesis.addEventListener?.('voiceschanged', loadVoices);
}

function currentVoice() {
    return (
        voices.value.find((v) => v.name === voiceName.value) ??
        voices.value.find(isFemale) ??
        voices.value[0] ??
        null
    );
}

function speak(text) {
    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    const voice = currentVoice();
    if (voice) {
        utterance.voice = voice;
        utterance.lang = voice.lang;
    }
    utterance.rate = 0.95;
    utterance.pitch = 1.1;
    window.speechSynthesis.speak(utterance);
}

// Read something out loud in a friendly female voice.
export function say(text, { force = false } = {}) {
    if ((!soundOn.value && !force) || !supported) return;

    if (!voices.value.length) loadVoices();

    if (voices.value.length) {
        speak(text);
        return;
    }

    // Voices haven't loaded yet (Chrome loads them in the background): wait briefly
    // rather than falling back to the device's default voice.
    const done = () => {
        window.speechSynthesis.removeEventListener?.('voiceschanged', done);
        clearTimeout(timer);
        loadVoices();
        speak(text);
    };
    const timer = setTimeout(done, 800);
    window.speechSynthesis.addEventListener?.('voiceschanged', done);
}
