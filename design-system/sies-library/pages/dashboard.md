# Dashboard Page Overrides

> These rules specialize the global [SIES Library design system](../MASTER.md) for the librarian/staff management interface. Use the Master for all unspecified tokens and components.

## Audience and priorities

- Primary users are librarians and assistants completing repeated inventory and circulation work.
- Favor scannability, predictable placement, concise labels, and low-friction keyboard operation over decorative elements.
- The borrower portal shares the signed-in shell but must remain understandable to elementary students.

## Layout

- Use a persistent dark-navy sidebar at desktop widths and a toggle-controlled panel on mobile.
- Keep the working area fluid with a comfortable maximum width of about 1200px.
- Page heading and primary action appear before the main card/table.
- Group related filters, forms, data, and actions into separate white panels; keep gutters consistent.
- Use compact quick-access cards on the staff landing dashboard. Do not invent counts or metrics that the controller does not provide.

## Tables and records

- Wrap wide tables in their existing `.table-scroll` region; never make the page itself wider than the viewport.
- Keep column labels visible, rows comfortably spaced, and action controls grouped.
- Use readable, text-labeled status variants: Available (green), Borrowed (amber), Overdue (red), Returned/Active (neutral or green), Lost/Inactive/Archived (neutral or red as appropriate).
- Preserve existing authorization directives and all current actions/forms.

## Forms and destructive actions

- Use consistent full-width controls, visible labels, inline validation, and 44px minimum control height.
- Keep long inventory and borrower forms within a readable maximum width.
- Destructive actions remain visually distinct and retain the existing confirmation behavior.
- Do not change request fields, HTTP methods, CSRF directives, validation display, or submit-disable attributes for presentation work.

## Mobile behavior

- Collapse sidebar navigation using the existing accessible menu control.
- Stack toolbars, forms, and action groups as needed; retain touch targets.
- Keep data-table scrolling local to its wrapper and avoid clipping dialogs or focus rings.
