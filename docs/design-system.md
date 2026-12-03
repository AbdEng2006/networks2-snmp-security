# NetScope interface specification

## Direction

A network operations console built around real agent visibility: dark graphite surfaces, emerald primary actions, cyan telemetry, restrained violet/amber accents, and monospace identifiers. The design extends the project's existing green identity while replacing the introductory page with a coherent two-page management workspace.

## Layout

- Persistent desktop sidebar with System and TCP navigation.
- Header containing current location, actual response status, and theme control.
- Clear heading and snapshot controls, followed by four metrics.
- System: device identity/description, inventory, editable field disclosures, request path, diagnostics.
- TCP: counters, observed connection history, cumulative segment comparison, searchable/filterable object explorer.
- At small widths the navigation becomes horizontal, cards stack, and the statistics table scrolls inside its own container.

## Interaction rules

- Emerald actions are used for refresh and verified saves.
- Editable and readonly fields have explicit text labels.
- Success, partial, and unavailable states use words as well as color.
- Values and definitions never imply that a failed read succeeded.
- Metrics and charts use actual readings; there is no invented history, decorative traffic, or random counter animation.
- Motion communicates entry, pending requests, and direct interaction. Reduced-motion preferences disable CSS animation and smooth scrolling.
- Keyboard users receive visible focus, a skip link, labeled controls, searchable tables, and native disclosure elements.

## Assets and dependencies

The icon set is Lucide 0.468.0, vendored with its license under `public/assets/vendor`. Typography uses local Segoe UI/Arial and Cascadia Code/Consolas fallbacks. No font/CDN request is required for the demonstration.

Design tokens live in `public/assets/style.css` and include both dark and light palettes. Chart colors are read from the active CSS tokens, so the canvas changes with the theme.
