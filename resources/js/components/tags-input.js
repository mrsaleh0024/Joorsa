// tags-input (S09 4.1/6) — chip-style tag entry for customers:
// Enter and the Persian/Latin comma commit, Backspace on an empty
// field removes the last chip, suggestions come from the shop's 20
// most used tags (server-rendered, filtered client-side). The
// committed tags live in hidden inputs, so the form needs no JS to
// submit correctly.

export default (Alpine) => Alpine.data('tagsInput', (initial = [], suggestions = []) => ({
    tags: [...initial],
    draft: '',
    suggestions: [...suggestions],
    focusedIndex: -1,

    get matching() {
        const draft = this.draft.trim().toLowerCase();

        if (draft === '') {
            return [];
        }

        return this.suggestions
            .filter((tag) => ! this.tags.includes(tag) && tag.toLowerCase().includes(draft))
            .slice(0, 5);
    },

    commit(raw = null) {
        const value = (raw ?? this.draft).trim().replace(/[,،]$/, '').trim();

        if (value === '') {
            return;
        }

        if (! this.tags.includes(value) && this.tags.length < 10) {
            this.tags.push(value);
        }

        this.draft = '';
        this.focusedIndex = -1;
    },

    remove(index) {
        this.tags.splice(index, 1);
    },

    onKeydown(event) {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            this.commit();
        } else if (event.key === '،') {
            event.preventDefault();
            this.commit();
        } else if (event.key === 'Backspace' && this.draft === '' && this.tags.length > 0) {
            event.preventDefault();
            this.remove(this.tags.length - 1);
        } else if (event.key === 'ArrowDown' && this.matching.length > 0) {
            event.preventDefault();
            this.focusedIndex = (this.focusedIndex + 1) % this.matching.length;
        } else if (event.key === 'ArrowUp' && this.matching.length > 0) {
            event.preventDefault();
            this.focusedIndex = this.focusedIndex <= 0 ? this.matching.length - 1 : this.focusedIndex - 1;
        } else if (event.key === 'Escape') {
            this.focusedIndex = -1;
        }
    },

    onSuggestionKeydown(event) {
        // Enter on a focused suggestion commits it.
        if (event.key === 'Enter' || event.key === 'Tab') {
            event.preventDefault();
            this.commit(this.matching[this.focusedIndex] ?? null);
        }
    },
}));
