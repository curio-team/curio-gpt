// ─── Pickers ─────────────────────────────────────────────────────────────────
// Let a teacher choose from a long list that is divided into sections. What is chosen
// stays chosen while it is filtered out or its section is closed.

/**
 * Whether every word of the search is part of the text, so that "6 sol" finds "gpt-6.2-sol".
 */
export function matchesSearch(text, search) {
    const lowerCaseText = text.toLowerCase();

    return search
        .toLowerCase()
        .split(/\s+/)
        .every((word) => lowerCaseText.includes(word));
}

/**
 * State of a picker. Ids are strings, because that is what checkboxes work with.
 * Items are found by their id, unless there is a search text for them.
 */
export function picker(selected, searchTexts = {}) {
    return {
        selected,
        search: '',

        get isSearching() {
            return this.search.trim() !== '';
        },

        /** The chosen items in the order they are saved. */
        get ordered() {
            return this.selected;
        },

        matches(id) {
            return matchesSearch(searchTexts[id] ?? id, this.search.trim());
        },

        hasMatch(ids) {
            return ids.some((id) => this.matches(id));
        },

        countSelected(ids) {
            return ids.filter((id) => this.selected.includes(id)).length;
        },

        /** Whether everything the search leaves over is chosen. */
        hasAllMatches(ids) {
            return ids.every((id) => !this.matches(id) || this.selected.includes(id));
        },

        /** Choose everything the search leaves over, or nothing of it when it is all chosen already. */
        toggleMatches(ids) {
            const matching = ids.filter((id) => this.matches(id));

            this.selected = this.hasAllMatches(ids)
                ? this.selected.filter((id) => !matching.includes(id))
                : [...new Set([...this.selected, ...matching])];
        },

        remove(id) {
            this.selected = this.selected.filter((selectedId) => selectedId !== id);
        },
    };
}

/**
 * State of the picker for the models of an assistant. Their order matters: students start with the first one.
 */
export function modelPicker(selected) {
    const startingModel = {
        preferredStart: selected[0] ?? null,

        /** The model students start with. Falls back to another one when the preferred model is removed. */
        get start() {
            return this.selected.includes(this.preferredStart) ? this.preferredStart : (this.selected[0] ?? null);
        },

        get ordered() {
            return this.selected.length ? [this.start, ...this.selected.filter((model) => model !== this.start)] : [];
        },
    };

    // Unlike a spread, this keeps the getters.
    return Object.defineProperties(picker(selected), Object.getOwnPropertyDescriptors(startingModel));
}
