# Extra & Unusual Files

This document tracks files in the repository that fall outside the normal
Laravel / module layout — vendored third-party assets, binary data files, and
one-off / hand-rolled utilities. They exist for a reason; this note records
what each is, why it's here, and anything to watch out for. Most are tied to
the **Assessment Test quizzes** and **mind-map** features in the Course module.

## Binary data files

| File | What it is | Notes |
| --- | --- | --- |
| `VIBES_Course1 (Laser)_Quiz_Bank.xlsx` | Source Excel workbook holding the Laser Course 1 quiz bank (daily quiz sheets M1–M11 + a Final Exam sheet). | Consumed by the `course:import-laser-quizzes` command via `XlsxReader`. It's staged in git but **deleted in the working tree** — decide whether it belongs in version control (binary, ~source data) or should live outside the repo and be passed as a CLI argument. The space and parentheses in the filename also require quoting in shells. |

## Vendored third-party front-end assets

Committed minified libraries under `public/assets/` (no npm/build step pulls
these in — they're loaded directly by Blade views).

| File | Library | Purpose |
| --- | --- | --- |
| `public/assets/plugins/markmap/d3.min.js` (276K) | D3.js | Dependency of markmap; SVG rendering. |
| `public/assets/plugins/markmap/markmap-view.min.js` (52K) | markmap-view | Renders the course mind-map node tree in the browser. |
| `public/assets/plugins/panzoom/panzoom.min.js` (12K) | panzoom | Pan/zoom interaction for the rendered mind-map. |
| `public/assets/css/animate.min.css` (72K) | animate.css | CSS animation utility classes. |

Because these are vendored (not managed by a package manager), upgrades are
manual — note the version when replacing them.

## Hand-rolled / one-off utilities

| File | What it does | Why it's unusual |
| --- | --- | --- |
| `Modules/Course/Services/XlsxReader.php` | Minimal read-only XLSX parser (ZipArchive + SimpleXML), resolves shared strings, returns rows as column-letter => value maps. | Deliberately avoids the `phpoffice/phpspreadsheet` dependency. Read-only and minimal — won't handle every spreadsheet edge case. |
| `Modules/Course/Services/MindmapOutline.php` | Converts a Markdown mind-map outline into the node tree that `markmap-view` renders client-side. | Custom Markdown subset (headings set depth, lists/indent nest, inline bold + links); node content is emitted as HTML. |
| `Modules/Course/Console/Commands/ImportLaserQuizBank.php` | Artisan command `course:import-laser-quizzes` that imports the quiz-bank workbook into Assessment Test quizzes (one quiz per module + a course Final Exam). | One-off data importer tied to a specific workbook layout. Idempotent — safe to re-run; matches quizzes per module / per course+title. |
| `Modules/Course/database/seeders/AddPicoLaserMindmapSeeder.php` | Seeds a Pico Laser mind-map outline into course content. | One-off content seeder for the mind-map feature. |

## Related (untracked) files

The mind-map / quiz-admin feature also adds files not yet committed — listed
here for completeness:

- `Modules/Course/Http/Controllers/Backend/QuizQuestionsController.php`
- `Modules/Course/Http/Controllers/Backend/QuizzesController.php`
- `Modules/Course/Resources/views/backend/courses/partials/` (quiz-form, question-form)
- `Modules/Course/Resources/views/backend/courses/quizzes/questions.blade.php`
- `Modules/Course/database/migrations/2026_06_19_120000_add_body_to_course_contents_table.php`

## Root-level oddities (repo-wide sweep)

Files at the project root that are non-standard for a Laravel app. None contain
real secrets (the committed env files use placeholders), but several are
scratch/dev artifacts that probably shouldn't be in version control.

| File | What it is | Recommendation |
| --- | --- | --- |
| `.env.development`, `.env.staging` | Per-environment env files committed to the repo. Values are placeholders (`APP_KEY=base64:GENERATE…`, `DB_PASSWORD=secure…`, OAuth `your_…`), so no live secrets leak. | Unusual to commit env files. Confirm they stay placeholder-only; real per-env secrets belong outside git. (`.env.example` is the conventional one to keep.) |
| `next-day.md` | A flat dump of `…trycloudflare.com/admin/...` URLs — a working/scratch note, tied to an ephemeral Cloudflare tunnel hostname. | Scratch file; the tunnel URL is already stale. Safe to delete or move out of the repo. |
| `_devices_smoke.php` | One-off "smoke test" script. Tracked in git but already **deleted in the working tree**. | Leftover. Either commit the deletion or restore intentionally. |
| `start.sh` | Dev-stack launcher: `php artisan serve` + `cloudflared` tunnel, rewrites `APP_URL` in `.env`, clears caches, starts a queue worker. | Legit dev helper — note it edits `.env` in place and depends on `cloudflared`. |
| `boost.json` | Laravel Boost config (`agents: [copilot]`, `editors: [vscode]`). | Tooling config; harmless. |
| `Pest.php` | Pest bootstrap at the repo root (normally lives at `tests/Pest.php`). | Unusual location — verify the test runner actually picks it up here. |
| `VIBES_Course1 (Laser)_Quiz_Bank.xlsx` | Quiz-bank source workbook (see "Binary data files" above). | — |

### Tracked binary assets (outside the quiz feature)

| File | Notes |
| --- | --- |
| `public/examples/example-assets/books/intro.pdf` | Demo/example asset shipped in the repo. |
| `public/vendor/laravel-filemanager/files/adobe.pdf` | Sample file bundled with the laravel-filemanager vendor package. |

### Local caches / artifacts (not tracked — correctly ignored)

- `.phpunit.result.cache` — PHPUnit run cache; already in `.gitignore`. No action needed.

### Windows "Mark of the Web" artifact (already removed)

- `.env:Zone.Identifier` — WSL-surfaced NTFS stream tagging `.env` as
  internet-downloaded. Removed from git and disk. Consider adding
  `*:Zone.Identifier` to `.gitignore` to prevent recurrence.
