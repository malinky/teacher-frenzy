import { ref, watch } from 'vue';

export const soundOn = ref(localStorage.getItem('tf-sound') !== 'off');

watch(soundOn, (on) => localStorage.setItem('tf-sound', on ? 'on' : 'off'));

// Female voices across Mac/iPad (Apple), Chrome (Google) and Edge/Windows (Microsoft), best first.
const FEMALE_VOICES = [
    'Google UK English Female',
    'Serena', 'Kate', 'Stephanie', 'Martha', 'Fiona', 'Moira', 'Tessa', 'Karen', 'Samantha',
    'Sonia', 'Libby', 'Maisie', 'Hazel', 'Susan', 'Zira', 'Aria', 'Jenny',
];
const MALE_NAMES = /daniel|arthur|oliver|george|ryan|thomas|fred|alex|aaron|rishi|gordon|lee|male\b/i;

let chosen = null;

function pickVoice() {
    if (chosen) return chosen;

    const voices = window.speechSynthesis.getVoices().filter((v) => v.lang?.toLowerCase().startsWith('en'));
    if (!voices.length) return null;

    const byName = (name) => voices.find((v) => v.name.includes(name) && !/\bmale\b/i.test(v.name.replace('Female', '')));

    chosen =
        FEMALE_VOICES.map(byName).find(Boolean) ??
        voices.find((v) => /female/i.test(v.name)) ??
        voices.find((v) => v.lang === 'en-GB' && !MALE_NAMES.test(v.name)) ??
        voices.find((v) => !MALE_NAMES.test(v.name)) ??
        null;

    return chosen;
}

// Voices load in the background in some browsers.
if ('speechSynthesis' in window) {
    window.speechSynthesis.addEventListener?.('voiceschanged', () => {
        chosen = null;
        pickVoice();
    });
}

// Read something out loud in a friendly female voice.
export function say(text) {
    if (!soundOn.value || !('speechSynthesis' in window)) return;

    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    const voice = pickVoice();
    if (voice) {
        utterance.voice = voice;
        utterance.lang = voice.lang;
    }
    utterance.rate = 0.95;
    utterance.pitch = 1.2;
    window.speechSynthesis.speak(utterance);
}
