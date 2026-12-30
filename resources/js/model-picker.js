// ─── Model picker ────────────────────────────────────────────────────────────
// Lets a teacher choose the models of an assistant. The order of the chosen models matters:
// students start with the first one.

/**
 * Whether every word of the search is part of the model name, so that "6 sol" finds "gpt-6.2-sol".
 */
export function matchesSearch(model, search) {
    const name = model.toLowerCase();

    return search
        .toLowerCase()
        .split(/\s+/)
        .every((word) => name.includes(word));
}

/**
 * State of the model picker component. Chosen models stay chosen while they are filtered out.
 */
export function modelPicker(selected) {
    return {
        selected,
        search: '',
        preferredStart: selected[0] ?? null,

        get isSearching() {
            return this.search.trim() !== '';
        },

        /** The model students start with. Falls back to another one when the preferred model is removed. */
        get start() {
            return this.selected.includes(this.preferredStart) ? this.preferredStart : (this.selected[0] ?? null);
        },

        /** The chosen models in the order they are saved. */
        get ordered() {
            return this.selected.length ? [this.start, ...this.selected.filter((model) => model !== this.start)] : [];
        },

        matches(model) {
            return matchesSearch(model, this.search.trim());
        },

        hasMatch(models) {
            return models.some((model) => this.matches(model));
        },

        countSelected(models) {
            return models.filter((model) => this.selected.includes(model)).length;
        },

        remove(model) {
            this.selected = this.selected.filter((selectedModel) => selectedModel !== model);
        },
    };
}
