# Manual Progress 1.4.0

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

- **Self**: current task owner (assignee) or Admin
- **Accept**: last forwarder to current owner, or Creator (if never forwarded), or hierarchical parent role, or Admin

## Data (task metadata)

- `manual_progress` — 0–100
- `accept_progress` — 0–100
- `accept_by` — user id who last set Accept
- `needs_progress_prompt` — always `0` (legacy)

## Install

1. Backup existing `plugins/ManualProgress`
2. Replace folder with this package
3. Clear Kanboard cache if enabled
4. Hard-refresh the board (Ctrl+F5)

No SQL migration required.

## Notes

- Plugin overrides `board/task_footer` so the dual bar is the single source of truth on cards.
- Disable/remove AutoProgressRollup if still installed (conflicts on the same slot).
