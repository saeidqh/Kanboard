# Professional Project Nav 1.1.0

Clean project-header navigation for Kanboard + WrikeTheme.

## What it does

1. Hides the core **List** button in the view switcher.
2. Inserts **Request** in the same switcher row as Overview / Board / Calendar / …
3. Permanent **Requests** button next to the project selector in the top header.
4. Does **not** force flex on `ul.views` — keeps WrikeTheme float layout so the board does not shift.

## Install

1. Copy `ProfessionalProjectNav` into `plugins/`.
2. Enable in Settings → Plugins.
3. Hard-refresh (Ctrl+F5).

## Depends on

- RequestPlugin

## Changelog

### 1.1.0
- Removed aggressive display:flex on ul.views that split the page and pushed the board right.
- Styles now match existing .views li float layout.
- Added permanent Request button beside the board/project selector.
