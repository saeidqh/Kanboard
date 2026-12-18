# Request Plugin for Kanboard (v1.3)

Send formal **requests** to any member of any project. Separate from tasks: requests can go upward or sideways; tasks stay for subordinates / project work.

## Features

- **Inbox / Sent / Archive / All** views
- Create request: choose type (Document, Other, Risk, …) → role targets → submit
- Recipient can **Accept**, **Reject**, **Forward**, **Comment**
- Requester or holder can **Convert to Task** (once only)
- Full **timeline**
- **Attachments** with download
- **Edit** by the original creator (while open)
- **DCC** available as target for org levels **1–4** on Document + Other requests

## Install

1. Copy the `RequestPlugin` folder into `plugins/` (folder name must be `RequestPlugin`).
2. Enable **Request** in **Settings → Plugins**.
3. Schema is created/updated automatically on first load.
4. Open **Requests** from the sidebar or the project header **Request** button (with ProfessionalProjectNav).

## Workflow

```
Create → Submitted → (Forward*) → Accept / Reject
                         ↓
              Convert to Task (optional, once)
                         ↓
                    Completed
```

\* Forward moves current holder to another allowed role/member.

## v1.3 changes

See `CHANGELOG_v1.3.md`.

## Compatibility

Kanboard ≥ 1.2.0 · works with HierarchicalRoles

## 1.4.0
See CHANGELOG_v1.4.md for additive migration, permissions, soft-delete behavior, edit fixes and companion Board/ExecutiveReports integration.
