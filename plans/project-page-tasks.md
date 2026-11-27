# Tasks on the project page

## Goal

Let visitors add and manage a project's tasks directly on `projects/{project}`,
reusing the existing quick-add bar, list view, detail sheet and task endpoints.

## Constraints

- Laravel 13 / Inertia v3 / React 19 / strict TS; Pest + Larastan 7 + Pint.
- No new routes, no migrations, no authorization changes.
- Reuse `POST /tasks`, `PATCH /tasks/{task}`, `GET /tasks/{task}/detail`,
  `DELETE /tasks/{task}` and the existing task components.
- Keep the authenticated console visual language of `Projects/Show`.

## Plan

- [x] 1. Extract the shared task-list relations/counts into
      `App\Support\Tasks\TaskListQuery` — `app/Support/Tasks/TaskListQuery.php`.
- [x] 2. Use it in `TaskController` (index, initial task, completed) with
      identical behavior; delete the private const/method —
      `app/Http/Controllers/Web/TaskController.php`.
- [x] 3. Load project tasks through the same helper and pass a `projects`
      picker prop from `ProjectController::show` —
      `app/Http/Controllers/Web/ProjectController.php`.
- [x] 4. Make `TaskDraft` project/team-aware and have the sheet honor a draft's
      project/team — `resources/js/types/tasks.ts`,
      `resources/js/components/Tasks/QuickAddTaskBar.tsx`,
      `resources/js/components/Tasks/TaskDetailSheet.tsx`.
- [x] 5. Add the Tasks section (quick add, counts, list, empty state, detail
      sheet) to `resources/js/pages/Projects/Show.tsx`.
- [x] 6. Cover the project page payload (tasks with steps/assignees, `projects`
      picker) and the outsider rejection in
      `tests/Feature/ProjectManagementTest.php`.
- [x] 7. Run gates: Pest, Pint, PHPStan, `types:check`, `check`, `build`.
- [x] 8. Extract the project picker query into
      `App\Support\Tasks\ProjectPicker` so both controllers share it —
      `app/Support/Tasks/ProjectPicker.php`.
- [x] 9. Let `vp check` format `DESIGN.md` and `.impeccable/design.json`,
      which were already failing its formatter (quote style/indent only).

## Decisions

- Project page lists every project task (open and done) because the header
  summary reports open/done counts; ordering matches the task board
  (`position`, then newest).
- `TaskDraft` gains optional `project_id`/`team_id` because the current type
  cannot carry the project the sheet must file into; the sheet treats missing
  values as "personal / no team", so existing drafts behave unchanged.
- Tasks sit above "Teams & Responsibilities": the work is the primary surface,
  team structure is reference.
- `TaskListQuery::apply()` takes a `Builder` so controllers compose it with
  `visibleTo()`/relation scopes; no generic query abstraction.
- `ProjectController::show` loads tasks via `setRelation('tasks', ...)` on a
  `TaskListQuery` builder rather than an eager-load closure, so both pages go
  through one typed entry point.
- Extracting the project picker (step 8) went slightly beyond the brief's
  "relations/counts" ask, but it prevents a second copy of the same
  project-and-teams query.
- Gates: 175 tests / 895 assertions pass; Pint PASS; PHPStan level 7 OK;
  `types:check` clean; `npm run check` exits 0 with one pre-existing warning in
  `resources/js/components/command-palette.tsx`; `npm run build` succeeds.

## Open questions

- None.

## Progress log

- [x] Baseline suite: 173 tests / 870 assertions passing.
- [x] Shared `TaskListQuery` + `ProjectPicker` support classes added; task and
      project controllers now share them.
- [x] Project page exposes `project.tasks` (steps, assignees, team, counters)
      and a `projects` picker.
- [x] Tasks section added to the project page; drafts carry the project so the
      sheet files new tasks there.
- [x] Two project-page tests added; all gates green.
- [x] Done — project pages now add and manage tasks in place.
