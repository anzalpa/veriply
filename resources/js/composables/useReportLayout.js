import { onMounted, ref } from 'vue';

/*
 * How the reports of a book keep entry are laid out. One setting for all of
 * them: the reports are filled in one after another, so the shape chosen on
 * one is the shape wanted on the rest. Kept in local storage, since it is a
 * preference rather than part of the entry.
 */
const STORAGE_KEY = 'report-layout';

const LAYOUTS = ['stack', 'table'];

// Module scope, so every step reads and writes the one setting.
const layout = ref('stack');

export function useReportLayout() {
    onMounted(() => {
        const stored = localStorage.getItem(STORAGE_KEY);

        if (stored && LAYOUTS.includes(stored)) {
            layout.value = stored;
        }
    });

    const updateLayout = (value) => {
        if (!LAYOUTS.includes(value)) {
            return;
        }

        layout.value = value;
        localStorage.setItem(STORAGE_KEY, value);
    };

    return { layout, updateLayout };
}
