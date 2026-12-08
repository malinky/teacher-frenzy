// Full class names so Tailwind can find them.
export const colours = {
    pink: { solid: 'bg-pink-400', soft: 'bg-pink-100', text: 'text-pink-700', border: 'border-pink-300', ring: 'ring-pink-400', button: 'bg-pink-500 hover:bg-pink-600' },
    purple: { solid: 'bg-purple-400', soft: 'bg-purple-100', text: 'text-purple-700', border: 'border-purple-300', ring: 'ring-purple-400', button: 'bg-purple-500 hover:bg-purple-600' },
    sky: { solid: 'bg-sky-400', soft: 'bg-sky-100', text: 'text-sky-700', border: 'border-sky-300', ring: 'ring-sky-400', button: 'bg-sky-500 hover:bg-sky-600' },
    emerald: { solid: 'bg-emerald-400', soft: 'bg-emerald-100', text: 'text-emerald-700', border: 'border-emerald-300', ring: 'ring-emerald-400', button: 'bg-emerald-500 hover:bg-emerald-600' },
    amber: { solid: 'bg-amber-400', soft: 'bg-amber-100', text: 'text-amber-700', border: 'border-amber-300', ring: 'ring-amber-400', button: 'bg-amber-500 hover:bg-amber-600' },
    orange: { solid: 'bg-orange-400', soft: 'bg-orange-100', text: 'text-orange-700', border: 'border-orange-300', ring: 'ring-orange-400', button: 'bg-orange-500 hover:bg-orange-600' },
    rose: { solid: 'bg-rose-400', soft: 'bg-rose-100', text: 'text-rose-700', border: 'border-rose-300', ring: 'ring-rose-400', button: 'bg-rose-500 hover:bg-rose-600' },
    teal: { solid: 'bg-teal-400', soft: 'bg-teal-100', text: 'text-teal-700', border: 'border-teal-300', ring: 'ring-teal-400', button: 'bg-teal-500 hover:bg-teal-600' },
};

export const colourFor = (name) => colours[name] ?? colours.pink;
