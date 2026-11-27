# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

The primary user is one person capturing their own work: they add a task in seconds, often from a phone between other things. The same account grows into a small team, where that person's tasks sit inside shared projects, teams, and delegated responsibilities. Confirmed with the product owner as "solo → small team": personal capture is the entry point, organisation-scale structure is the destination.

## Product Purpose

Redone is a task manager that stays as light as a sticky note when one person captures a task, yet carries whole organisations once projects, teams, and delegation appear. Success is a user who never has to migrate to a heavier tool as their work grows: the same screen that takes a quick personal task also holds a project board, a team's workload, and a report.

## Positioning

Progressive scale in one interface. Neighbouring task tools pick a side: single-player to-do apps that fall apart the moment a second person joins, or enterprise work platforms that make a personal errand feel like a ticket. Redone keeps one capture surface and one visual system across both ends, so the distance between "buy milk" and "ship the client milestone" is structure the user adds, never a different product.

## Operating Context

Open all day on a desk next to other work, and briefly on a phone during the day. Work moves between a flat list (fast scan and capture), a Kanban board (status and flow), and a calendar (dates), with a detail sheet for steps, comments, files, blockers, and recurrence. Recurring work, reminders, calendar feeds, and webhooks are part of the job, not add-ons.

## Capabilities and Constraints

Confirmed in code: personal and project tasks, sub-steps, priorities (low, medium, high, urgent), statuses (to do, in progress, in review, done), due dates, recurrence, reminders, saved views, My Day, search, reporting, comments, attachments, blockers, notifications, organisations, projects, teams, members, invitations, calendar feeds, and webhooks.

Constraints: Laravel 13 + Inertia 3 + React 19 on the server-rendered web app; Tailwind CSS v4 with shadcn/ui components; light and dark themes; responsive down to phone widths. Native iOS/Android shells are planned around this same web app (icons and a mobile-safe mark are first-class deliverables), but the design language stays web: it is a wrapper around the web app, not a per-OS language.

Undecided: per-organisation or per-project accent colour is not stored in the data model yet; the palette exists in the theme, the picker and column do not.

## Brand Commitments

Product name is Redone. The mark is "Modular Nodes": rounded-square tiles, one indigo task node beside a connected structure, monochrome-first with a single indigo accent so it holds from a 16px favicon to a 1024px app icon. Theme direction is "Calm Precision": warm-slate/zinc neutrals, Electric Indigo as the only brand interactive colour, and red/amber/emerald reserved strictly for semantic states. Type is Inter (with its `cv02`–`cv11` alternates) for a calm, ultra-legible UI voice. Density is progressive: airy for personal lists, tighter inside boards and team matrices.

## Evidence on Hand

No customer logos, testimonials, benchmarks, or marketing claims exist; none may be invented. Real product content is the seeded data in `database/seeders/DatabaseSeeder.php`.

## Product Principles

1. One surface, two scales. Personal capture and organisation-scale structure share the same components; structure is added, never a mode switch.
2. Calm by default. Colour carries meaning, not decoration; a quiet screen is a working screen.
3. Legible before expressive. The interface is read all day at small sizes, so contrast, alignment, and numerals outrank flourish.
4. Speed of capture is the product. Anything between the thought and the saved task is a bug.
5. Structure is earned. The interface reveals projects, teams, and reporting as the user's work grows rather than up front.

## Accessibility & Inclusion

Body and secondary text must hold 4.5:1 contrast in both themes; semantic states may never be carried by colour alone; every control reachable and operable with the keyboard, including the board's status fallback for drag-and-drop.
