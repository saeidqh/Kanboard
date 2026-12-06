# ResourceLoading Plugin for Kanboard

**Resource Loading Chart** (also known as Resource Histogram / Workload Chart) for Kanboard.

Shows how many hours each assignee is loaded with across **all projects the current user can access**.

## Features

- Cross-project view (only projects you have permission on)
- Uniform distribution of `time_estimated` between `date_started` and `date_due`
- Only main tasks (subtasks are ignored)
- Only open tasks that have an assignee and `time_estimated > 0`
- Default daily capacity: **8 hours** (configurable)
- Default date range: today → +30 days (configurable)
- Filters:
  - Date range
  - Users (multi-select)
  - Projects / Disciplines (multi-select – use projects as proxy for department/discipline)
- Stacked bar chart (Chart.js) + capacity line
- Summary table with total hours and number of overload days per user
- Menu entry in Dashboard sidebar and next to project view switcher (near Gantt)

## Requirements

- Kanboard ≥ 1.2.20 (tested conceptually against latest 1.2.x)
- Internet access for Chart.js CDN (or host it yourself)

## Installation

1. Download / unzip this plugin.
2. Make sure the folder is named exactly `ResourceLoading`.
3. Copy it into your Kanboard `plugins/` directory:
   ```
   plugins/ResourceLoading/
   ```
4. Go to **Settings → Plugins** and enable it (or just refresh – Kanboard auto-discovers plugins).
5. You will see **Resource Loading** in the Dashboard sidebar.

## How the load is calculated

For every open task that has:

- an assignee (`owner_id > 0`)
- `time_estimated > 0`
- at least one of `date_started` or `date_due`

the estimated hours are spread **evenly** across all calendar days between start and due date (inclusive).

Only the portion that falls inside the selected date range is counted.

Tasks without any start/due date are skipped.

## Notes / Limitations

- Calendar days are used (no weekend exclusion). You can extend the Model later if you need working-days only.
- “Department / Discipline” is implemented via **project filter**. If you use Categories, Groups or custom fields for real departments, you can extend the controller easily.
- Chart.js is loaded from jsDelivr CDN. For offline environments, download Chart.js and put it in `Assets/js/` and change the loader in `resource_loading.js`.

## License

MIT

## HierarchicalRoles integration (v1.2.0+)

When the **HierarchicalRoles** plugin is installed and enabled:

- Non-admin / non-virtual users only see **their hierarchical subordinates** in the chart and user filter.
- The visibility rule is identical to Task Assign / Forward (`getAssignableRoleTargets` + vacant-walk):
  - Direct child roles are always visible.
  - If a child role is **vacant**, its subtree is also opened.
  - If a child role has people, deeper levels under it are **not** shown.
- The current user is always included in their own view.
- Admins and users with a Virtual role still see everyone.
- The filter is enforced server-side (cannot be bypassed by manipulating the request).

If HierarchicalRoles is not present, behaviour falls back to the previous "all accessible projects" mode.
