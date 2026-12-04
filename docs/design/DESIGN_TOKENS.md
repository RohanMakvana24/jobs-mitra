# Design tokens

`frontend/src/app/globals.css` owns the approved brand colors and the semantic aliases for surfaces, foregrounds, controls, focus, overlays, and disabled states. Success, warning, error, information, neutral, and upcoming each have a foreground and surface pair.

The approved colors are declared in `@theme` so both `var(--color-*)` and Tailwind utilities such as `bg-primary`, `text-muted-foreground` and `border-border` resolve to the same values. shadcn-style surface names are mapped in `@theme inline` onto those approved tokens. `components.json` and `src/lib/utils.ts` (`cn`) provide the standard shadcn path aliases.

Use the named CSS variables in Tailwind utilities. Use the spacing scale for small gaps and the layout variables for page widths and gutters. Controls use the control radius and cards use the panel radius. Reserve the overlay shadow for dialogs and drawers.
