import { ref } from 'vue';

/**
 * Drag something onto a place (mouse or touch), or tap it and then tap the place.
 * Places are any elements with a `data-place="key"` attribute.
 *
 * onPlace(id, placeKey) is called when something is dropped on or tapped into a place.
 */
export function useDragToPlace({ onPlace, onStart = () => {} }) {
    const selected = ref(null);
    const drag = ref(null); // { id, startX, startY, dx, dy, moved }

    const down = (event, id) => {
        onStart();
        event.currentTarget.setPointerCapture?.(event.pointerId);
        drag.value = { id, startX: event.clientX, startY: event.clientY, dx: 0, dy: 0, moved: false };
    };

    const move = (event) => {
        if (!drag.value) return;
        drag.value.dx = event.clientX - drag.value.startX;
        drag.value.dy = event.clientY - drag.value.startY;
        if (Math.hypot(drag.value.dx, drag.value.dy) > 8) drag.value.moved = true;
    };

    const up = (event, id) => {
        const wasDrag = drag.value?.moved;
        drag.value = null;

        // A short press without moving is a tap: pick it up (or put it down again).
        if (!wasDrag) {
            selected.value = selected.value === id ? null : id;
            return;
        }

        const target = document.elementsFromPoint(event.clientX, event.clientY).find((el) => el.dataset?.place);
        if (target) {
            selected.value = null;
            onPlace(id, target.dataset.place);
        }
    };

    const tapPlace = (key) => {
        if (selected.value === null) return;
        const id = selected.value;
        selected.value = null;
        onPlace(id, key);
    };

    const isDragging = (id) => drag.value?.id === id;

    // Style for the thing being dragged, so it follows the finger.
    const dragStyle = (id) =>
        isDragging(id)
            ? { transform: `translate(${drag.value.dx}px, ${drag.value.dy}px) scale(1.25)`, zIndex: 30, transition: 'none' }
            : null;

    // v-on="listeners(id)" on the draggable element.
    const listeners = (id) => ({
        pointerdown: (event) => down(event, id),
        pointermove: move,
        pointerup: (event) => up(event, id),
        pointercancel: () => (drag.value = null),
    });

    return { selected, drag, listeners, tapPlace, isDragging, dragStyle };
}
