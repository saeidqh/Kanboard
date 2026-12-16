# Manual Progress 1.4.13

Dual self-reported + accept progress for Kanboard.

## Behaviour (this release)

| Event | What happens |
|-------|----------------|
| Expert sets Self | Stores `manual_progress` (gray bar) |
| Manager sets Accept | Stores `accept_progress` + `accept_by` (green bar + name on card) |
| Move to **Done** | **No change** to either progress |
| Leave Done | **No change** to progress, **no color restore** |
| Close task | **No change** to either progress |

### Board bar

- Gray fill = Self (`manual_progress`)
- Green fill on top = Accept (`accept_progress`)
- Both percentages shown
- Accepter name under the bar when Accept is set

### Who can set what

- **Self**: current task owner (assignee), Admin or project Virtual role
- **Accept**: last active sender to current owner, or Creator when no active hop exists, or Admin or project Virtual role

## Data (task metadata)

- `manual_progress` — 0–100
- `accept_progress` — 0–100
- `accept_by` — user id who last set Accept

## Install

1. Backup existing `plugins/ManualProgress`
2. Replace folder with this package
3. Clear Kanboard cache if enabled
4. Hard-refresh the board (Ctrl+F5)

Run install-history.sql if the history table does not already exist. Existing 1.4.12 history is preserved. MySQL/MariaDB InnoDB required.

## Notes

- Plugin overrides `board/task_footer` so the dual bar is the single source of truth on cards.
- Disable/remove AutoProgressRollup if still installed (conflicts on the same slot).
