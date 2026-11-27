---
name: Redone
description: A task manager that stays as light as a sticky note yet holds whole organisations.
colors:
    canvas: 'oklch(0.985 0 0)'
    canvas-night: 'oklch(0.12 0.005 285.823)'
    surface: 'oklch(1 0 0)'
    surface-night: 'oklch(0.16 0.006 285.885)'
    ink: 'oklch(0.141 0.005 285.823)'
    ink-night: 'oklch(0.96 0.003 286.375)'
    ink-muted: 'oklch(0.552 0.016 285.938)'
    ink-muted-night: 'oklch(0.705 0.015 286.067)'
    hairline: 'oklch(0.92 0.004 286.32)'
    hairline-night: 'oklch(0.25 0.006 286.033)'
    indigo: 'oklch(0.511 0.23 277)'
    indigo-night: 'oklch(0.55 0.21 277)'
    indigo-wash: 'oklch(0.95 0.022 277)'
    emerald: 'oklch(0.596 0.145 163.225)'
    emerald-night: 'oklch(0.696 0.17 162.48)'
    priority-low: 'oklch(0.968 0.007 247.896)'
    priority-low-ink: 'oklch(0.446 0.043 257.281)'
    priority-medium: 'oklch(0.962 0.018 272.314)'
    priority-medium-ink: 'oklch(0.457 0.24 277.023)'
    priority-high: 'oklch(0.987 0.022 95.277)'
    priority-high-ink: 'oklch(0.555 0.163 48.998)'
    priority-urgent: 'oklch(0.969 0.015 12.422)'
    priority-urgent-ink: 'oklch(0.514 0.222 16.935)'
    status-todo: 'oklch(0.704 0.04 256.788)'
    status-progress: 'oklch(0.511 0.23 277)'
    status-review: 'oklch(0.769 0.188 70.08)'
    status-done: 'oklch(0.596 0.145 163.225)'
    workspace-indigo: 'oklch(0.585 0.204 277)'
    workspace-emerald: 'oklch(0.696 0.17 162.48)'
    workspace-amber: 'oklch(0.769 0.188 70.08)'
    workspace-rose: 'oklch(0.645 0.246 16.439)'
    workspace-cyan: 'oklch(0.715 0.143 215.221)'
    workspace-violet: 'oklch(0.606 0.25 292.717)'
typography:
    display:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: 'clamp(2.25rem, 4vw, 3.75rem)'
        fontWeight: 600
        lineHeight: 1.05
        letterSpacing: '-0.02em'
        fontFeature: "'cv02', 'cv03', 'cv04', 'cv11'"
    headline:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: '1.875rem'
        fontWeight: 600
        lineHeight: 1.15
        letterSpacing: '-0.015em'
    title:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: '1.5rem'
        fontWeight: 600
        lineHeight: 1.25
        letterSpacing: '-0.015em'
    wordmark:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: '0.9375rem'
        fontWeight: 600
        lineHeight: 1.2
        letterSpacing: '-0.02em'
        fontFeature: "'cv02', 'cv03', 'cv04', 'cv11'"
    body:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: '0.875rem'
        fontWeight: 400
        lineHeight: 1.55
        letterSpacing: '0em'
        fontFeature: "'cv02', 'cv03', 'cv04', 'cv11'"
    label:
        fontFamily: 'Inter, ui-sans-serif, system-ui, sans-serif'
        fontSize: '0.6875rem'
        fontWeight: 500
        lineHeight: 1.2
        letterSpacing: '0.02em'
        fontFeature: "'cv02', 'cv03', 'cv04', 'cv11', 'tnum'"
rounded:
    sm: '6px'
    md: '8px'
    lg: '10px'
    xl: '12px'
    pill: '9999px'
spacing:
    xs: '4px'
    sm: '8px'
    md: '12px'
    lg: '16px'
    xl: '24px'
    2xl: '32px'
components:
    button-primary:
        backgroundColor: '{colors.indigo}'
        textColor: '{colors.canvas}'
        rounded: '{rounded.md}'
        padding: '0 16px'
        height: '36px'
    button-primary-hover:
        backgroundColor: '{colors.indigo}'
        textColor: '{colors.canvas}'
        rounded: '{rounded.md}'
    button-outline:
        backgroundColor: '{colors.canvas}'
        textColor: '{colors.ink}'
        rounded: '{rounded.md}'
        padding: '0 16px'
        height: '36px'
    button-ghost:
        backgroundColor: '{colors.canvas}'
        textColor: '{colors.ink-muted}'
        rounded: '{rounded.md}'
        padding: '0 12px'
        height: '32px'
    quick-add-bar:
        backgroundColor: '{colors.surface}'
        textColor: '{colors.ink}'
        rounded: '{rounded.xl}'
        padding: '12px'
    task-card:
        backgroundColor: '{colors.surface}'
        textColor: '{colors.ink}'
        rounded: '{rounded.xl}'
        padding: '12px'
    priority-chip-high:
        backgroundColor: '{colors.priority-high}'
        textColor: '{colors.priority-high-ink}'
        rounded: '{rounded.md}'
        padding: '2px 8px'
    input:
        backgroundColor: '{colors.canvas}'
        textColor: '{colors.ink}'
        rounded: '{rounded.md}'
        padding: '0 12px'
        height: '36px'
---

# Design System: Redone

## Overview

**Creative North Star: "Modular Nodes"**

A single indigo tile snaps into a structure and the job is done. That is the whole system in one gesture: the mark, the quick-add bar, the Kanban card and the team matrix are the same three shapes at different scales. Redone has to feel like a sticky note when one person types a task on a phone, and like a project index when that same person delegates it to a team — without ever changing product or identity along the way.

The visual register is **Calm Precision**. Nothing on screen is there to decorate: the canvas is a warm slate rather than pure white so an all-day window never glares, the structure is drawn in hairlines rather than shadows, and colour is a signal. Indigo means "you can act here". Amber, rose and emerald mean something about a task — high, blocking, finished — and appear nowhere else. A quiet screen is a working screen.

Density is progressive and deliberate. The personal capture surface breathes (16px padding, 12px gaps); boards and team matrices tighten to 12px padding and 8px gaps because comparison, not calm, is the job there. The interface is read at 11–14px for hours at a time, so contrast, alignment and numeral stability outrank expression at every turn.

**Key Characteristics:**

- Warm-slate canvas, white cards, hairline borders — structure comes from lines, not shadows.
- One interactive colour (Electric Indigo); all other colour is semantic.
- Inter with `cv02`–`cv11` alternates; tabular numerals everywhere a number can change.
- A geometric mark built on the same 24-unit grid as the icon set it sits beside.
- Progressive density: airy list, tight board, no separate "enterprise" mode.

## Colors

Two neutral families and one accent, with a strictly semantic over-layer: the palette is quiet so the priority ramp can speak.

### Primary

- **Electric Indigo** (`indigo`, oklch 0.511 0.23 277 / #4F46E5; dark `indigo-night` oklch 0.55 0.21 277): every interactive affordance — primary buttons, links, focus rings, active nav rails, the "Add" action in the quick-add bar, selected dates. Dark mode drops one step deeper than the usual Indigo 500 so that white text still clears 4.5:1 against it.
- **Indigo Wash** (`indigo-wash`, oklch 0.95 0.022 277): the tinted ground for selected sheet tabs, hovered rows and the segmented-control thumb in light mode; in dark mode the equivalent surface is oklch 0.24 0.03 277.

### Secondary

- **Completion Emerald** (`emerald`, oklch 0.596 0.145 163.225 / #059669; dark `emerald-night` oklch 0.696 0.17 162.48): completed checkboxes, the Done column, and every project completion meter. It is the only "good" colour in the system and it is reserved for work actually finished.

### Tertiary

- **The priority ramp** — four surfaces and four inks that never swap roles. Low is muted slate (`priority-low` / `priority-low-ink`) and deliberately recedes so low-stakes items add no noise. Medium is soft indigo (`priority-medium` / `priority-medium-ink`), the calm default. High is warm amber (`priority-high` / `priority-high-ink`) — attention without alarm. Urgent is crisp rose (`priority-urgent` / `priority-urgent-ink`), reserved for blockers and overdue items only.
- **The status inks** — one hue per workflow column: slate to-do, indigo in-progress, amber in-review, emerald done. Columns are told apart by their dot and progress bar, never by a fill behind the whole column.
- **The workspace dots** — six 8px accents (indigo, emerald, amber, rose, cyan, violet) for telling personal work from client work in the sidebar switcher.

### Neutral

- **Warm Slate Canvas** (`canvas`, oklch 0.985 0 0 / #FAFAFA; dark `canvas-night` oklch 0.12 0.005 285.823 / #09090B): the page and board backdrop. Never pure white in light mode.
- **Elevated Card** (`surface`, oklch 1 0 0 / #FFFFFF; dark `surface-night` oklch 0.16 0.006 285.885 / #111113): task cards, the quick-add bar, sheets, popovers — one step above the canvas in both modes.
- **Ink** (`ink`, oklch 0.141 0.005 285.823 / #18181B; dark `ink-night` oklch 0.96 0.003 286.375 / #F4F4F5): task titles, headings, primary label text.
- **Muted Ink** (`ink-muted`, oklch 0.552 0.016 285.938 / #71717A; dark `ink-muted-night` oklch 0.705 0.015 286.067 / #A1A1AA): breadcrumbs, timestamps, notes, column hints.
- **Hairline** (`hairline`, oklch 0.92 0.004 286.32 / #E4E4E7; dark `hairline-night` oklch 0.25 0.006 286.033 / #27272A): card outlines, table dividers, input strokes, the segmented-control track border.

### Named Rules

**The One Channel Rule.** Indigo is the only interactive colour. If a surface is indigo, it is clickable, focused, or selected — nothing decorative may wear it. A screen with two unrelated indigo fills has a bug.

**The Reserved Meaning Rule.** Amber, rose and emerald are never used for decoration, emphasis, or branding. They appear only where the data carries that meaning: high priority, urgent/overdue, done. A "success" tick on a marketing block is a violation.

**The Recede Rule.** Low priority must be quieter than body text, not brighter than it. If a low-priority chip pulls the eye before the task title, the ramp is wrong.

## Typography

**Display Font:** Inter (with `ui-sans-serif`, `system-ui`, `sans-serif` fallbacks)
**Body Font:** Inter
**Label/Mono Font:** Inter with tabular figures

**Character:** One family, engineered for density. Inter's alternates give a single-storey _a_ and open, unambiguous digits, so 12px metadata stays readable on a phone in daylight, and the tabular figure set keeps counters from twitching as work is completed.

`font-feature-settings: 'cv02', 'cv03', 'cv04', 'cv11'` is set once on `body` and inherited everywhere; `tabular-nums` is applied per element wherever a number can change.

### Hierarchy

- **Display** (600, clamp 36→60px, line-height 1.05, tracking -0.02em): the welcome headline and nothing else. Two short lines, balanced, never more than seven words per line.
- **Headline** (600, 30px, 1.15): the dashboard's single hero figure — today's open task count.
- **Title** (600, 24px, 1.25, tracking -0.015em): one `<h1>` per page — Tasks, My Day, Reports, Organisation and Project names.
- **Wordmark** (600, 15px, 1.2, tracking -0.02em): the product name beside the mark, in the sidebar lockup and the welcome header only. It is set a step above body text so it balances a 32px mark; it is never used for page headings.
- **Body** (400, 14px, 1.55): task titles, descriptions, sheet prose. Cap reading text at ~52–65ch; the welcome column uses 52ch.
- **Label** (500, 11px, 1.2, 0.02em): column headers, counts, timestamps, sheet tab counts. 11px is the floor — nothing in the product is set below it, and uppercase micro-labels get 0.06em tracking.

### Named Rules

**The Tabular Figures Rule.** Any number that updates in place — step counters (`2/5`), badge counts, percentages, due dates — carries `tabular-nums`. Lists and Kanban headers must not shift horizontally when a count changes.

**The 11px Floor Rule.** Nothing renders below 11px, at any breakpoint, in any mode. If a label does not fit at 11px, shorten the label.

## Layout

A fixed icon-collapsible sidebar (inset variant, 256px expanded / 48px collapsed) beside a single content panel; the content panel is a card floating on the canvas rather than a page hanging off a header. Inside it, a sticky header carries breadcrumbs and actions, and the body is one vertical stack of 24px gaps.

Content columns are centred and capped: 6xl (1152px) for dashboard, tasks, my-day, reports and the welcome page; 5xl for project and organisation detail; 4xl for settings. Every page wrapper is `w-full min-w-0` inside the flex shell so a long string cannot push the layout wider than the viewport at 390px.

Density is set per surface, not per breakpoint: personal lists use 16px padding with 12px gaps (`p-4` / `gap-3`); Kanban columns, task cards and team matrices tighten to 12px padding with 8px gaps (`p-3` / `gap-2`). Card grids step 1 → 2 → 3 columns at `sm` (640px), `lg` (1024px); the board scrolls horizontally with fixed 288px columns rather than squeezing.

The rhythm is a 4px base with the working steps at 4 / 8 / 12 / 16 / 24 / 32. Sections are separated by 24px, related controls by 8px, and a card's own title-to-body gap is 4–6px.

## Elevation & Depth

Depth is tonal first and shadow second. The canvas, the surface and the sheet form three lightness steps in both modes; borders do the structural work that shadows do in heavier systems. Shadows exist only as a whisper that separates a card from the canvas (`shadow-xs`: `0 1px 2px rgb(0 0 0 / 0.05)`), and only two elements get more — the segmented-control thumb and the open sheet/dialog.

### Shadow Vocabulary

- **whisper** (`box-shadow: 0 1px 2px rgb(0 0 0 / 0.05)`): task cards, the quick-add bar, buttons, the active segment of a view switcher.
- **panel** (`box-shadow: 0 1px 3px rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)`): cards that group other cards.
- **overlay** (`box-shadow: 0 10px 38px -10px rgb(0 0 0 / 0.35)`): the task detail sheet, dialogs, dropdowns and popovers.

### Named Rules

**The Hairline Rule.** Structure is drawn with 1px `hairline` borders. No card may be identified by a shadow alone, and no element may carry a coloured left border thicker than 1px — status is a dot, a bar, or a chip, never a stripe.

**The Flat-At-Rest Rule.** Surfaces are flat until something happens to them. Hover shifts a fill by one tonal step; it does not lift, scale, or glow.

## Shapes

Everything is a rounded rectangle on a 2px family scale derived from a single `--radius` of 10px: inputs, buttons and chips at 8px, cards and sheets at 12px, group containers at 10px, and fully round only for dots, avatars and progress bars. There are no circles as containers, no hexagons, no tilted elements — the geometry stays square and calm so the mark's squared tiles feel native to the UI.

The mark itself — **Modular Nodes** — is an ink squircle (24 units inside a 32 grid, 6.5px equivalent corners) holding one indigo task tile beside a white structure tile, with a check sweeping beneath as the tail. It is monochrome-first with exactly one accent tile so it survives a 16px favicon, a 32px sidebar slot, and a 1024px app icon without redrawing. At 16px the full mark is replaced by a simplified variant: one indigo tile and a white check on the ink squircle.

Icons are lucide at 2px stroke, 16px in dense rows, 18–20px in headers — the same visual weight as the mark's own strokes.

## Components

Calm and precise: controls are quiet rectangles that answer to the pointer, never to fashion.

### Buttons

- **Shape:** rounded 8px (`rounded-md`), 36px tall at default size, 32px at small.
- **Primary:** Electric Indigo ground, canvas-white label, 16px horizontal padding, 14px medium label. Hover drops the ground to 90% opacity; focus adds a 3px `ring` at 50%. Contrast is measured, not assumed: ≥5.9:1 in light, ≥4.5:1 in dark.
- **Outline / Ghost:** outline is canvas ground with a hairline border and an indigo-wash hover; ghost is borderless muted ink that becomes ink on an indigo-wash hover. Destructive is the only other filled variant and uses the rose ramp.
- **Density:** icon-only buttons are 36×36px; buttons inside board cards and sheet footers use the small size so a column of them does not look upholstered.

### Chips

- **Style:** 8px radius, 2px vertical / 8px horizontal padding, 11px medium label, no border — the tint _is_ the chip. Four surfaces from the priority ramp with their paired inks; never a coloured dot plus a coloured fill for the same meaning.
- **State:** priority chips are read-only indicators, not filters. Interactive chips (filters, view switcher) use the muted track with a card-white active segment instead, so a filter never impersonates a priority.
- **Counts:** numeric chips use `tabular-nums` and the same 11px label size.

### Cards / Containers

- **Corner Style:** 12px for task cards and page panels, 10px for grouping containers.
- **Background:** `surface` against `canvas` in both modes — the step is functional, never decorative nesting.
- **Shadow Strategy:** whisper only; see Elevation & Depth.
- **Border:** 1px `hairline` on every card and on every internal divider.
- **Internal Padding:** 16px on the personal list, 12px inside boards and matrices; internal gaps 12px and 8px respectively.

### Inputs / Fields

- **Style:** hairline border on canvas ground, 8px radius, 36px tall, 14px text, muted placeholder. Focus shifts the border to indigo and adds a 2–3px indigo ring at 15–50% — the border is always visible, so the field never disappears into the card.
- **Quick-add:** the one input that leads with capture: a single line, a compact priority select, and a filled indigo Add. Enter submits, no confirmation step.
- **Error / Disabled:** invalid fields take the rose border and a 12px rose message below; disabled controls drop to 50% opacity and lose the pointer.

### Navigation

- **Style:** icon-collapsible inset sidebar. Labels at 14px medium, icons 18px, active item in `sidebar-accent` ground with a 3px indigo rail on its left edge and ink text.
- **Default / Hover:** muted ink, one tonal step on hover; nothing indigo until the item is genuinely current.
- **Header:** sticky, 56px, hairline bottom border, breadcrumbs on the left (with a section fallback so no page renders an empty header), page actions on the right, wrapping rather than clipping on narrow widths.
- **Mobile:** the sidebar becomes a sheet behind a 44px trigger; the header collapses to a single row with the breadcrumb truncated in the middle.

### Task Row (signature)

A 44–56px row: square checkbox, title, then right-aligned metadata — priority chip, project dot, due date in tabular figures, step counter. The whole row is the hit target; the checkbox is the only element that mutates completion, and it turns emerald with a strikethrough on the title when done.

### Task Board Column (signature)

A 288px column with a sticky 40px header: status dot, name, count in tabular figures, and a `+` that opens the quick-add inline. Cards inside are `surface` at 12px padding with the priority chip and due date; dragging lifts the card by shadow only. The column itself never takes a tinted fill — its status ink lives in the dot and in its progress bar.

## Do's and Don'ts

### Do:

- **Do** keep the canvas a step below the surface in both modes, and draw structure with 1px `hairline` borders.
- **Do** reserve indigo for interaction and let every other hue carry meaning.
- **Do** apply `tabular-nums` to any figure that updates in place — counters, percentages, dates, badge counts.
- **Do** set 11px as the minimum type size and 14px as the default body size.
- **Do** tighten to `p-3` / `gap-2` on boards and matrices, and keep `p-4` / `gap-3` on personal lists.
- **Do** verify both themes at 390px, 768px and 1440px before calling a surface done; every wrapper carries `w-full min-w-0`.
- **Do** keep the mark monochrome plus one indigo tile, drawn on the same grid as lucide icons.

### Don't:

- **Don't** introduce a second brand or accent colour, a gradient, or a tinted section background.
- **Don't** use amber, rose or emerald for decoration, emphasis, or "success" messaging that isn't literal completion.
- **Don't** build "enterprise" density as a separate mode — density changes with the surface's job, not with the customer's size.
- **Don't** use solid indigo pills for selected tabs or view switchers; selection is a card-white segment on a muted track or an indigo wash.
- **Don't** mark status with a coloured left border, a tinted column, or a fill behind a whole row.
- **Don't** set type below 11px, stretch a card shadow, or let a card be outlined by shadow alone.
- **Don't** put the level of nesting that produces a card inside a card inside a card; two levels of surface is the limit.
