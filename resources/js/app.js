import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { modelPicker } from './model-picker';

window.Alpine = Alpine;

/**
 * A searchable list of checkboxes. Selected items stay selected while they are filtered out.
 */
Alpine.data('checklist', (items, selected) => ({
    items,
    selected,
    search: '',

    get filtered() {
        const query = this.search.trim().toLowerCase();

        return this.items.filter(({ label, hint }) => `${label} ${hint ?? ''}`.toLowerCase().includes(query));
    },

    toggle(id) {
        this.selected = this.selected.includes(id)
            ? this.selected.filter((selectedId) => selectedId !== id)
            : [...this.selected, id];
    },

    selectAll() {
        this.selected = [...new Set([...this.selected, ...this.filtered.map(({ id }) => id)])];
    },

    selectNone() {
        const visible = this.filtered.map(({ id }) => id);

        this.selected = this.selected.filter((id) => !visible.includes(id));
    },
}));

Alpine.data('modelPicker', modelPicker);

/**
 * A list of links next to the item they open. Where both fit on screen, a link switches
 * the item in place. Otherwise (or in a new tab) it is followed like any other link.
 */
Alpine.data('readingPane', (selected) => ({
    selected,

    open(event, id) {
        const opensElsewhere = event.ctrlKey || event.metaKey || event.shiftKey;

        if (opensElsewhere || !window.matchMedia('(min-width: 64rem)').matches) {
            return;
        }

        event.preventDefault();
        this.selected = id;
        history.replaceState(null, '', event.currentTarget.href);
    },
}));

Livewire.start()
