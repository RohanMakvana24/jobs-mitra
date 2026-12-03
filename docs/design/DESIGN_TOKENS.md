# Design tokens

`frontend/src/app/globals.css` owns the approved brand colors and the semantic aliases for surfaces, foregrounds, controls, focus, overlays, and disabled states. Success, warning, error, information, neutral, and upcoming each have a foreground and surface pair.

Use the named CSS variables in Tailwind utilities. Use the spacing scale for small gaps and the layout variables for page widths and gutters. Controls use the control radius and cards use the panel radius. Reserve the overlay shadow for dialogs and drawers.
