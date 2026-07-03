---
name: Veriply
description: Compliance record-keeping for plywood quality control
colors:
  pure-white: "#ffffff"
  pure-black: "#171717"
  near-black: "#0a0a0a"
  near-white: "#fafafa"
  muted-bg: "#f5f5f5"
  muted-text: "#737373"
  border-gray: "#ededed"
  input-gray: "#e5e5e5"
  destructive: "#e74c3c"
  chart-coral: "#eb6f4c"
  chart-teal: "#2a9d8f"
  chart-navy: "#264653"
  chart-gold: "#f4a261"
  chart-terracotta: "#e76f51"
typography:
  body:
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "14px"
    fontWeight: 500
    lineHeight: 1.4
  heading:
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "18px"
    fontWeight: 600
    lineHeight: 1.3
rounded:
  sm: "4px"
  md: "6px"
  lg: "8px"
  xl: "12px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.pure-black}"
    textColor: "{colors.near-white}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "36px"
  button-primary-hover:
    backgroundColor: "rgba(23, 23, 23, 0.9)"
  button-outline:
    backgroundColor: "{colors.pure-white}"
    textColor: "{colors.pure-black}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
  card:
    backgroundColor: "{colors.pure-white}"
    textColor: "{colors.pure-black}"
    rounded: "{rounded.xl}"
    padding: "24px"
  input:
    backgroundColor: "transparent"
    textColor: "{colors.pure-black}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
    height: "36px"
---

# Design System: Veriply

## 1. Overview

**Creative North Star: "Veriply"**

Veriply's design system is built on **professional restraint** and **friendly precision**. The interface uses a pure achromatic palette—true grays with zero tint—to emphasize data objectivity and regulatory accuracy. Color appears only where it serves a functional purpose: red for destructive actions, a warm data-viz palette for charts. This is not minimalism for aesthetics; it's clarity in service of compliance work that demands trustworthiness.

The system explicitly rejects generic SaaS templates (gradient-heavy startup aesthetics, cookie-cutter dashboards), corporate stodginess (dated gray enterprise software), overly playful interfaces (gamification, unprofessional cuteness), and dense clutter (competing widgets, information overload). Instead, it takes inspiration from Notion's friendly-yet-organized approach: clear information hierarchy, approachable while professional.

Generous rounded corners (8px base, 12px for cards) soften the clinical precision without undermining seriousness. Every interactive element has comprehensive focus states—3px rings, aria-invalid styling, keyboard navigation—because accessibility is non-negotiable for WCAG 2.1 AA compliance and quality controllers working through large datasets.

**Key Characteristics:**
- Pure achromatic neutrals (no tinted grays) for objective data presentation
- Restrained color strategy: monochrome + red errors + chart palette
- Generous corner radii (8–12px) balance approachability with professionalism
- Comprehensive focus management and accessibility states
- Dark mode as a first-class citizen, not an afterthought

## 2. Colors: The Achromatic Authority Palette

The palette strategy is **professional restraint**: a pure grayscale foundation with color reserved for functional signaling (errors, data visualization). No tinted neutrals—these are mathematically achromatic grays that emphasize precision and objectivity in compliance documentation.

### Primary

- **Pure Black** (#171717 / hsl(0 0% 9%)): Primary buttons, headings, body text in light mode. The darkest neutral, near-black rather than true #000000 for comfortable reading.
- **Pure White** (#ffffff): Backgrounds, surfaces, button text on dark backgrounds. Clinical clarity.

### Neutral

- **Near-White** (#fafafa / hsl(0 0% 98%)): Primary text color in dark mode, subtle surface variation in light mode.
- **Near-Black** (#0a0a0a / hsl(0 0% 3.9%)): Dark mode background, maximum contrast for dark surfaces.
- **Muted Background** (#f5f5f5 / hsl(0 0% 96.1%)): Secondary surfaces, disabled states, subtle containers in light mode.
- **Muted Text** (#737373 / hsl(0 0% 45.1%)): Placeholder text, secondary labels, de-emphasized content. Meets WCAG AA 4.5:1 contrast on white.
- **Border Gray** (#ededed / hsl(0 0% 92.8%)): Default borders, dividers, card outlines in light mode.
- **Input Gray** (#e5e5e5 / hsl(0 0% 89.8%)): Input field borders, form element strokes.

### Tertiary (Functional)

- **Destructive** (#e74c3c / hsl(0 84.2% 60.2%)): The only saturated accent in the core palette. Delete actions, error states, critical warnings. Its rarity is intentional.

### Data Visualization

- **Chart Coral** (#eb6f4c / hsl(12 76% 61%)): Primary chart color, warm accent for key data series.
- **Chart Teal** (#2a9d8f / hsl(173 58% 39%)): Secondary chart color, cool counterpoint to coral.
- **Chart Navy** (#264653 / hsl(197 37% 24%)): Tertiary chart color, deep anchor for complex visualizations.
- **Chart Gold** (#f4a261 / hsl(43 74% 66%)): Highlighting, annotations, supplementary data.
- **Chart Terracotta** (#e76f51 / hsl(27 87% 67%)): Fifth data series, warm earth tone.

### Named Rules

**The Achromatic Foundation Rule.** All neutrals are pure grays (0% saturation in HSL). No warm-tinted or cool-tinted grays. This mathematical purity reinforces data objectivity and regulatory trustworthiness.

**The Functional Color Rule.** Color appears only for functional purposes: red for errors/destructive actions, the chart palette for data visualization. No decorative gradients, no branded accents outside these roles.

## 3. Typography

**Primary Font:** Instrument Sans (weights: 400, 500, 600)
**Fallback:** ui-sans-serif, system-ui, sans-serif

**Character:** Instrument Sans is a contemporary geometric sans-serif with a friendly, approachable warmth that balances the clinical achromatic palette. Its clean letterforms ensure legibility in dense data tables while maintaining a modern (not dated-enterprise) feel. The limited weight range (400/500/600) enforces hierarchy through size and spacing rather than extreme weight contrast.

### Hierarchy

- **Heading** (600 weight, 18px, 1.3 line-height): Section headers, card titles, primary navigation labels. Medium weight prevents aggressive boldness.
- **Body** (400 weight, 16px, 1.5 line-height): Default text for forms, tables, descriptions. Maximum line length should stay within 65–75ch for readability.
- **Label** (500 weight, 14px, 1.4 line-height): Form labels, button text, UI chrome, metadata. Medium weight provides subtle emphasis without shouting.

### Named Rules

**The Readable Data Rule.** Body text (16px) is never smaller than 16px; label text (14px) is the floor. Compliance documents require verification by eye—squinting at 12px text undermines trust and accuracy.

**The Weight Restraint Rule.** Never use weight 700 or higher. The system's hierarchy comes from size, spacing, and color, not heavy type. Overly bold headings feel aggressive, not authoritative.

## 4. Elevation

Veriply uses **minimal elevation** with subtle shadows and tonal layering. This is not a flat-by-doctrine system, but shadows are restrained and purposeful. The goal is to lift interactive elements (cards, popovers, dropdowns) without creating a layered z-axis spectacle.

### Shadow Vocabulary

- **shadow-xs**: Subtle inset-like glow for inputs on focus, gentle depth without visual weight.
- **shadow-sm**: Card elevation (0 1px 2px rgba(0,0,0,0.05)), barely perceptible lift that separates content from background without drama.

Dark mode relies more on tonal layering (background: hsl(0 0% 3.9%), card: hsl(0 0% 3.9%), muted: hsl(0 0% 14.9%)) than shadows, as shadows against dark surfaces feel dated.

### Named Rules

**The Lift-on-Interaction Rule.** Shadows appear primarily in response to user action (focus rings, hover states, dropdown menus). Resting surfaces are nearly flat; interaction brings depth.

## 5. Components

### Buttons

- **Shape:** Rounded medium (6px), consistent across all variants.
- **Primary:** Pure black background (#171717), near-white text (#fafafa), height 36px, padding 8px 16px horizontal. On hover, background opacity drops to 90%.
- **Outline:** White background, black text, 1px border in border-gray, dark mode uses input-gray border with semi-transparent input background.
- **Secondary:** Muted background (#f5f5f5), pure-black text, hover reduces opacity to 80%.
- **Ghost:** Transparent background, hover applies muted-bg or muted-bg with 50% opacity in dark mode.
- **Destructive:** Destructive red background (#e74c3c), white text, 60% opacity in dark mode for tonal balance.
- **Link:** Primary text color, underline on hover with 4px offset.
- **Focus:** All buttons use a 3px ring (ring color with 50% opacity), aria-invalid state applies destructive ring.
- **Sizes:** sm (32px height), default (36px), lg (40px), icon variants (32/36/40px square).

### Cards

- **Corner Style:** Rounded extra-large (12px), the most generous radius in the system.
- **Background:** Pure white in light mode, near-black in dark mode.
- **Border:** 1px solid border-gray, creates subtle container definition without harshness.
- **Shadow:** shadow-sm for gentle lift.
- **Internal Padding:** 24px vertical, flex column with 24px gap between child elements.

### Inputs / Fields

- **Style:** Rounded medium (6px), 1px border in input-gray, transparent background in light mode, semi-transparent input-gray background (30% opacity) in dark mode.
- **Height:** 36px, padding 8px 12px horizontal.
- **Focus:** 3px ring in ring color (50% opacity), border shifts to ring color. The ring creates a visible focus halo for keyboard navigation.
- **Error:** aria-invalid attribute applies destructive border and destructive ring (20% opacity light, 40% dark). No ambiguity about validation state.
- **Placeholder:** Muted-text color (#737373), meets WCAG AA contrast requirement.
- **Text Selection:** Primary background, primary-foreground text for selected text.

### Navigation (Sidebar)

- **Background:** Sidebar-specific background token (hsl(0 0% 98%) light, hsl(0 0% 7%) dark), visually separated from main content.
- **Typography:** Label weight (500), 14px, clean and scannable.
- **Active State:** Sidebar-accent background, sidebar-accent-foreground text.
- **Hover:** Subtle background shift to sidebar-accent.
- **Border:** 1px sidebar-border separates the sidebar from main content.

### Charts (Data Visualization)

- **Palette:** The 5-color chart palette (coral, teal, navy, gold, terracotta) provides sufficient differentiation for multi-series charts without overwhelming the achromatic foundation.
- **Style:** Clean, minimal gridlines, data-ink ratio prioritized. No decorative shadows or 3D effects.

## 6. Do's and Don'ts

### Do:

- **Do** use pure achromatic grays (0% saturation) for all neutral colors. Tinted grays undermine the system's objective, data-focused character.
- **Do** apply 3px focus rings to all interactive elements (buttons, inputs, links). Keyboard navigation must be visually obvious for WCAG 2.1 AA compliance.
- **Do** use the chart palette exclusively for data visualization. These are the only saturated colors beyond destructive red.
- **Do** keep body text at 16px minimum, labels at 14px minimum. Smaller text fails readability in compliance workflows where users verify data by eye.
- **Do** use generous rounded corners (8–12px) to balance clinical precision with approachability. Soft corners make forms friendlier without sacrificing professionalism.
- **Do** ensure muted-text (#737373) meets 4.5:1 contrast on white. Placeholder text is not exempt from accessibility requirements.
- **Do** apply aria-invalid styling (destructive border + ring) to form errors. Validation feedback must be unambiguous.

### Don't:

- **Don't** use gradient-heavy aesthetics, glassmorphism, or decorative blurs. These are the "generic SaaS template" patterns explicitly rejected in the product strategy.
- **Don't** make the interface gray, dated, or intimidating like legacy enterprise software. The achromatic palette is for precision, not corporate stodginess.
- **Don't** add playful, gamified, or overly casual elements. This is serious quality control work; cuteness undermines trust.
- **Don't** create dense, cluttered layouts with competing widgets. Progressive disclosure and whitespace are essential for human-scale data verification.
- **Don't** use border-left or border-right greater than 1px as colored accent stripes on cards or list items. This is a saturated AI pattern.
- **Don't** apply tinted neutrals (warm grays, cool grays). The palette's purity is deliberate and functional.
- **Don't** use font weights above 600. Heavy type feels aggressive; the system's hierarchy comes from size and spacing.
- **Don't** omit focus rings or reduce them below 3px. Keyboard users must see where they are at all times.
- **Don't** use color alone to convey validation state. Pair color with icons, text, or aria attributes for accessibility.
