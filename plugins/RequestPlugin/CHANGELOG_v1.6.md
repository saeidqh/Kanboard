# RequestPlugin 1.6.0 — Edit modal and personal requests

Base: verified 1.5.0 attachments release. MySQL/MariaDB schema stays 9. No new migrations, no new columns, no other plugins changed.

## Edit
- Detail Edit request opens a real Kanboard AJAX modal. Direct URL has a styled full-page fallback. Both reuse the request creation modal design, type-specific header, sections and shared file picker.
- Existing title, description, project, branch, dates, category, priority, impact scores, document/department choices and attachments are loaded. Historic inactive lookup values are retained. The creator-only edit rule and server-side field whitelist remain unchanged.
- The current holder and project are display-only; use Forward for reassignment. Project/technical/other extra text was historically stored in description, so it remains editable there without guessing how to split old text.
- AJAX edit uses multipart FormData and CSRF. On validation failure, the modal remains open with messages and selected files. Native form submissions have the same styled fallback. Original Gregorian database dates and the configured Gregorian picker format are normalized to SQL DATE.
- Impact assessments are only changed if explicitly enabled. Document/non-document sections use the shared toggle. Existing attachments retain download/delete controls; immediate attachment deletion warns that unsaved edits will be discarded. Fix attachment_count being filtered out before upload processing.

## Create and personal Inbox
- Recipient is optional on all six types. The empty option is "Keep in my Inbox". A role is required only when choosing a recipient or explicitly choosing a vacant role.
- When no recipient/role is selected the server sets requester_id, assignee_id and current_holder_id to the authenticated creator. It uses the actual active role in the project (or a sole valid role); otherwise owner_role_id is NULL. Personal role-less requests remain visible in the creator's matching project/role Inbox and All context.
- Explicit vacant-role selection remains a legacy distinct option; choosing it is not the same as leaving recipient and role empty. A request kept personally still appears in Sent under its existing created-by-me meaning until closed.
- The project remains mandatory. Creation checks actual project membership/role context (admin/virtual retain unrestricted projects); it no longer offers the entire project list to unrelated ordinary users.
- A selected recipient and role must match the organizational targets shown by the form; no partial or forged role/user pair can be saved. Existing DCC and reverse-hierarchy rules are retained.
- Creation errors return the chosen type's form, with entered values and lookup choices, instead of the type picker. Only one project control is rendered for document requests. Department options follow the selected project.
- Forward uses the selected eligible role in the same requests update as the new holder (previous code attempted to update a non-existent plugin_requests table). Existing request project is retained; use All context if the destination role belongs to another project.

## Deployment and acceptance tests
Backup existing RequestPlugin folder outside plugins and database, replace only RequestPlugin, preserve data/files/requests, refresh browser cache. Verify version 1.6.0 and schema 9.
1. Open a request created by you, click Edit request, verify a modal appears with saved values; cancel without changes; edit and save title and attachments. Force server validation error and check fields/files stay in modal.
2. Test all six types, including impact checkbox off/on and document branch. Check dates on PersianBoard server, including clearing a date.
3. Create with no recipient as ordinary user in an authorized project. Verify requester_id=assignee_id=current_holder_id, and Inbox shows it in matching context. Create again with an eligible different user and role. Try submitting an incomplete/unauthorized role/person pair, and an inaccessible project.
4. Forward a personal request; verify new current_holder_id and owner_role_id and destination Inbox in corresponding context / All. Edit as creator after forwarding; holder must stay unchanged.
5. Check prior 1.5.0 attachment upload/download/delete and request soft-deletion. When editing an existing attachment, the delete confirmation warns about unsaved edits.

Development verification: JavaScript syntax, isolated simulated DOM recipient behavior, AJAX multipart duplicate-submit/validation/redirect behavior, PHP delimiter structure, SQL Inbox filtering simulation, unchanged attachment model and schema, archive integrity. PHP executable and live MariaDB/Kanboard runtime unavailable in workspace; test in staging before production.
