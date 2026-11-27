# Task Forward 1.0.0

Hierarchical task forwarding for Kanboard, integrated with **HierarchicalRoles** (`is_virtual`) and **ManualProgress** (`accept_progress`).

## Features
- Forward task only to org-structure subordinates (or anyone if role is Virtual)
- Participant table so the whole chain sees the task on the board
- Forward history (who → whom, when, elapsed)
- Activity stream + system comment on each forward

## Depends on
- HierarchicalRoles (org tree + `is_virtual`)
- ManualProgress (optional, for Accept progress UI)

## Tables
- `plugin_task_forward_chain`
- `plugin_task_participants`

Run `SQL/01_schema_navicat.sql` from the package root before enabling.
