# RequestPlugin 1.4.0 — audited soft deletion and edit review

## Installation
Back up the database and plugin folders. Install the complete RequestPlugin folder from this release (do not install as a differently named plugin folder). Open Kanboard once; Schema/Mysql.php migration 8 will add is_deleted, deleted_by, deleted_at and the source/deleted composite index. The supplied database export already recorded RequestPlugin schema version 7, although the supplied source declared version 6. Version 8 is intentionally used. MySQL/MariaDB is the target; other drivers received an additive deletion-field migration, but the pre-existing driver-specific typed request schema differences are not addressed. Verify the columns after migration. No changes to Kanboard core, HierarchicalRoles, TaskForward or ManualProgress.

Apply the separate companion release after the RequestPlugin migration. Replace TaskWorkflowTimeline with 1.1.2 and merge only the two query filters in ExecutiveReports/Model/ReportModel.php (or replace that file if it still matches the supplied project snapshot). These make board/request report counts ignore deleted requests.

## Behavior
- A single shared confirmation and POST delete endpoint covers all request types, including closed requests and requests already converted to tasks.
- The delete authorization policy is the request creator, application Admin, or a user with any is_virtual=1 role, as defined by the existing HierarchicalRoles global virtual-role helper. It is not based on owner/holder, project manager, submitted actor ID, or UI visibility.
- No hard delete of requests or cascading delete of tasks, files, comments, transfer history or impact scores. The original status and reference remain. The request disappears from Inbox, Sent, All, Archive, task request links and badge counts; direct active detail/edit/download/comment/convert paths reject deleted requests. The underlying files remain on disk for audit. Restore/trash UI is not part of this release.
- A conditional update and a deleted history event are committed in the same transaction. Duplicate submissions do not overwrite deleted_by/deleted_at or add a second event. Reference generation still considers deleted records.
- Request-only changes may not trigger the core board's polling; reload the board to see new counts.
- Existing task records created from a request are deliberately not deleted. A conversion form already open in another tab may still create a separate task through the native task form, but the guarded conversion hook will not link it back to a deleted request.

## Edit review
- Creator-only/open-request edit policy is unchanged; confirmation and POST persistence both enforce authorization. The POST route uses Kanboard's getValues CSRF validation before rendering errors. Server validates common fields and limits.
- Document fields now show existing values and validate lookup IDs. Historical lookup selections are preserved.
- Risk and Issue Register edit can explicitly update impact selections. Leave the checkbox unchecked to preserve the original score and historical coefficients. If changed, score is recalculated on the server and the edited fields, replacement score rows and update history commit together.
- Project/Technical/Other extra fields are historically embedded in description. They remain editable as description text; no unreliable split or data migration.
- Existing individual file names are preserved. Additional edit uploads receive unique disk paths.
- Existing active-request read authorization, unrelated workflow action permissions and the legacy Forward role-update table typo (plugin_requests vs requests) were not redesigned. Those need a separate review; the delete endpoint has independent strict authorization.

## Verify
SELECT version FROM plugin_schema_versions WHERE plugin = 'requestplugin';
SHOW COLUMNS FROM requests LIKE 'is_deleted';
SHOW COLUMNS FROM requests LIKE 'deleted_by';
SHOW COLUMNS FROM requests LIKE 'deleted_at';
SELECT id, reference, request_type, status, is_deleted, deleted_by, deleted_at
FROM requests WHERE is_deleted = 1 ORDER BY deleted_at DESC;
SELECT request_id, user_id, action, created_at
FROM request_history WHERE action = 'deleted' ORDER BY created_at DESC;

Test on staging: creator/admin/virtual each delete one request; holder/non-creator/project manager without virtual role cannot see or call Delete; forged GET or invalid-CSRF POST denied; repeat delete doesn't add events; all six types disappear, counts decrease, original tasks/files/comments/history retained; deleted request cannot be edited or downloaded by old URL; edit Document fields and Risk/Issue scores; invalid edits do not leak attachments to non-creators. Test closed/converted requests too. No PHP/MySQL runtime was available in the build environment; SQL fixture tests and source consistency checks were performed, not a live deployment.
