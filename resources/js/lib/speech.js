import { ref, watch } from 'vue';

export const soundOn = ref(localStorage.getItem('tf-sound') !== 'off');

watch(soundOn, (on) => localStorage.setItem('tf-sound', on ? 'on' : 'off'));

// Read something out loud, in a friendly British voice if there is one.
export function say(text) {
    if (!soundOn.value || !('speechSynthesis' in window)) return;

    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(text);
    const voice = window.speechSynthesis.getVoices().find((v) => v.lang === 'en-GB');
    if (voice) utterance.voice = voice;
    utterance.rate = 0.95;
    utterance.pitch = 1.15;
    window.speechSynthesis.speak(utterance);
}
