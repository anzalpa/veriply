/**
 * The colors an organisation, company or license can be given, mirroring
 * App\Enums\ChipColor. Each is a hue on the oklch wheel; `chroma` scales how
 * saturated it is, so the greys stay grey.
 */
export const chipColors = [
    { value: 'purple', label: 'Purple', hue: 305 },
    { value: 'indigo', label: 'Indigo', hue: 275 },
    { value: 'blue', label: 'Blue', hue: 245 },
    { value: 'teal', label: 'Teal', hue: 195 },
    { value: 'green', label: 'Green', hue: 150 },
    { value: 'amber', label: 'Amber', hue: 95 },
    { value: 'orange', label: 'Orange', hue: 60 },
    { value: 'red', label: 'Red', hue: 27 },
    { value: 'pink', label: 'Pink', hue: 355 },
    { value: 'slate', label: 'Slate', hue: 260, chroma: 0.25 },
];

/**
 * A hue derived from the name, so an organisation, company or license that
 * has never been given a color still keeps its own — the same one in every
 * session and in both light and dark mode.
 */
const hueFromName = (name) => {
    let hue = 0;

    for (let index = 0; index < name.length; index++) {
        hue = (hue * 31 + name.charCodeAt(index)) % 360;
    }

    return hue;
};

/**
 * The hue and chroma scale to paint a chip with: the picked color when there
 * is one, otherwise the one derived from the name.
 */
const resolveTint = (name, color) => {
    const picked = chipColors.find((chipColor) => chipColor.value === color);

    return picked ?? { hue: hueFromName(name ?? ''), chroma: 1 };
};

/**
 * The light and dark tints of a hue: a pale fill, a slightly deeper border
 * and a saturated letter, which keeps the chip readable in both modes.
 */
export const chipTints = ({ hue, chroma = 1 }) => ({
    '--chip-bg': `oklch(0.96 ${0.032 * chroma} ${hue})`,
    '--chip-border': `oklch(0.89 ${0.062 * chroma} ${hue})`,
    '--chip-fg': `oklch(0.53 ${0.152 * chroma} ${hue})`,
    '--chip-bg-dark': `oklch(0.29 ${0.045 * chroma} ${hue})`,
    '--chip-border-dark': `oklch(0.39 ${0.068 * chroma} ${hue})`,
    '--chip-fg-dark': `oklch(0.83 ${0.115 * chroma} ${hue})`,
});

/**
 * The CSS custom properties a chip of the given name and color is styled
 * with. `color` may be null, in which case the name decides the tint.
 */
export const chipStyle = (name, color) => chipTints(resolveTint(name, color));
