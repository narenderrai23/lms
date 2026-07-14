/**
 * Drag-reorder composable over the vendored SortableJS (window.Sortable, loaded
 * by the host page). Vue owns the list rendering, so after a drop we read the new
 * id order straight from the DOM (which Sortable has already reordered) and hand
 * it back via onOrder — the caller reorders its reactive model to match, keeping
 * Vue's keyed vdom and the DOM in agreement (no double-move, no orphaned nodes).
 */
import { onMounted, onBeforeUnmount } from 'vue';

/**
 * @param {import('vue').Ref<HTMLElement|null>} elRef  container element ref
 * @param {{ handle: string, draggable: string, idAttr: string,
 *           onOrder: (ids: number[]) => void }} opts
 */
export function useSortable(elRef, { handle, draggable, idAttr, onOrder }) {
    let instance = null;

    onMounted(() => {
        const Sortable = window.Sortable;
        if (!Sortable || !elRef.value) {
            return;
        }

        instance = Sortable.create(elRef.value, {
            handle,
            draggable,
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd() {
                const order = Array.prototype.map.call(
                    elRef.value.querySelectorAll(draggable),
                    (el) => parseInt(el.getAttribute(idAttr), 10),
                ).filter((n) => !Number.isNaN(n));
                onOrder(order);
            },
        });
    });

    onBeforeUnmount(() => {
        if (instance) {
            instance.destroy();
            instance = null;
        }
    });
}
