# San Isidro ES Library Design System

> Global visual source of truth for the public library portal and authenticated library app. Dashboard-specific operational rules are in [pages/dashboard.md](./pages/dashboard.md).

## Product and audience

- **Product:** San Isidro Elementary School Library catalog, information portal, and circulation workspace.
- **Audience:** Elementary readers and families on public pages; librarians, staff, and borrowers in signed-in areas.
- **Design goals:** Friendly and reassuring for children, legible at a glance, and efficient for busy library staff.
- **Content:** Use simple English. Never invent school history, contact information, events, or testimonials.

## Implementation constraints

- Laravel Blade, semantic HTML, plain CSS in `public/css/`, and plain JavaScript in `public/js/`.
- No Tailwind, frontend frameworks, build pipeline, or CDN assets. Use system font stacks; do not fetch web fonts.
- Keep existing route names, controllers, authorization, queries, form methods, names, CSRF fields, validation errors, and data attributes intact.
- Public content must not expose borrower records. Never represent computed copy totals or overdue state as stored data.

## Design principles

1. Make the next action obvious with concise headings and clear primary actions.
2. Use calm, bookish school colors and generous whitespace without decorative clutter.
3. Keep information grouped into cards and sections; make data tables readable and contained.
4. Pair every status color with a visible text label.
5. Prefer inline SVG icons with consistent 20–24px sizing and stroke weight. Decorative icons use `aria-hidden="true"`; icon-only controls need accessible names.

## Color tokens

| Purpose | Token | Value |
|---|---|---|
| Primary navigation and actions | `--navy` | `#1B3A5C` |
| Deep navigation / headings | `--navy-dark` | `#122941` |
| School/library accent | `--green` | `#1F6B45` |
| Page background | `--bg` | `#FAF7F2` |
| Card and form surface | `--surface` | `#FFFFFF` |
| Borders and separators | `--border` | `#DDD6CA` |
| Main text | `--text` | `#1F2933` |
| Supporting text | `--muted` | `#52606D` |
| Available / success background | `--ok-bg` | `#DCF5E3` |
| Available / success text | `--ok-text` | `#14532D` |
| Attention / borrowed background | `--warn-bg` | `#FDEBC8` |
| Attention / borrowed text | `--warn-text` | `#7A4100` |
| Overdue / destructive background | `--bad-bg` | `#FCE1E1` |
| Overdue / destructive text | `--bad-text` | `#8B1A1A` |

Use the semantic status colors consistently; do not communicate state by color alone. Keep body text at WCAG AA contrast.

## Typography and spacing

- Font stack: `"Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif`.
- Public body text: 17px. Signed-in dashboard and borrower portal: 15px.
- Use a clear weight and size hierarchy; body copy should remain comfortable and headings compact.
- Base spacing on 4px increments: 4, 8, 12, 16, 24, 32, 48, 64px.
- Use 8px radii for controls, 12px for book/report cards, and 14px for larger panels. Use restrained borders and soft shadows only where they clarify grouping.

## Shared components

### Navigation

- Public header has a visible school/library identity, simple top-level links, and a keyboard-operable menu at narrow widths.
- Signed-in navigation uses a dark navy sidebar on desktop and a dismissible/operable navigation panel on mobile.
- Include a skip link and visible keyboard focus. Mark the current page where practical.

### Cards and book covers

- Use white surfaces, thin warm borders, consistent padding, and subtle hover/focus feedback.
- Book cards show a cover, linked title, author, and a textual availability badge.
- Missing covers use the local SVG placeholder, including the escaped title as its accessible label.
- Keep card actions and long titles from overflowing at narrow widths.

### Buttons and forms

- Primary buttons use navy with white text; secondary buttons use a white surface and visible border; destructive actions use the overdue red.
- All interactive targets are at least 44px high. Include visible hover, focus-visible, and disabled states.
- Preserve native form submission and Laravel validation behavior. Labels, inline errors, and retained input remain visible.

### Tables and status badges

- Tables use semantic headers, row separators, readable spacing, and a horizontally scrollable wrapper when needed.
- Status badges are compact, rounded, and always include a clear word such as Available, Borrowed, Overdue, Returned, Lost, Active, or Archived.
- Keep actions usable without causing page-level horizontal overflow.

### Empty states and feedback

- Explain what is absent and, when appropriate, provide a relevant next action.
- Success and error alerts remain distinct and readable; never rely only on color.

## Responsive and accessibility requirements

- Support 360px, 768px, and 1280px widths with no page-level horizontal scrolling.
- Collapse navigation and multi-column layouts for mobile; keep wide tables scrolling inside their own region.
- Use the viewport meta tag, semantic landmarks, useful alt text, keyboard access, and visible focus.
- Respect `prefers-reduced-motion`; transitions are brief and must not shift layout.
- Avoid sticky or fixed UI that obscures content or keyboard focus.

## Avoid

- Tailwind or other frontend packages/build tooling; external fonts, icon CDNs, and remote assets.
- Emojis as interface icons, unlabeled color states, low-contrast helper text, gradients, heavy animation, and decorative noise.
- Fake testimonials, invented school details, and visual changes that alter form or route behavior.
