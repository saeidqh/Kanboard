# RequestPlugin 1.5.0 — quick delete and request documents

Base: RequestPlugin 1.4.0 (soft-delete release). No core or companion-plugin modifications.

## What changed
- Request list cards (Inbox, Sent, All): an independent red trash action, using the existing authorization and POST/CSRF-protected soft-delete action. Confirm before posting; the existing confirmation page is the fallback without JavaScript.
- Shared multiple-file picker for all new request types and edit/detail pages. Modern browsers allow adding files in successive selections and removing selected files before upload.
- Attachment upload is available on the detail page to the creator, current holder, admin and virtual-role users while the request is active (not completed, cancelled or rejected).
- Attachments are grouped by uploader, with user ID, original filename, size and upload time. A participant can read attachments after forwarding. The uploader can soft-delete their own file on an active request; admin and virtual-role users may soft-delete any attachment on a non-deleted request. Attachment removal does not remove the request or physical file.
- Download requires request participation or privileged access. Soft-deleted requests and attachments cannot be downloaded. Explicit UTF-8 filename and ASCII fallback preserve extensions; legacy filenames with missing extensions are repaired only when known MIME/path evidence exists.
- New files are stored under DATA_DIR/files/requests/<request ID> using unique non-executable storage names; DB paths are relative to DATA_DIR. Legacy Windows/Linux absolute paths are resolved by basename inside the corresponding request folder. The destination folder must contain the original physical files; a database dump does not include files.
- Upload validates each file independently, enforces 20 MiB per file, identifies MIME on server, removes the physical file if the database write fails, and reports per-file failures. Successful files and the created/updated request are retained when some files fail.

## Database and deployment
MySQL/MariaDB migration 9 adds is_deleted, deleted_by and deleted_at to request_attachments, plus idx_req_att_active (request_id,is_deleted). Existing records default to active. The migration is additive and skips existing columns/index. Back up database and data/files/requests before replacement. Use the ordinary schema updater. This release targets the supplied MySQL/MariaDB installation; other DB engines in the base plugin do not have equivalent full typed-request migrations.

Example server settings (adjust to available memory/disk/network):
- upload_max_filesize = 20M
- post_max_size = 256M
- max_file_uploads = 50
- Set web-server/proxy body limit to at least the selected post_max_size; make DATA_DIR writable by the PHP runtime, not world-writable.
- Keep DATA_DIR outside the web root or deny direct HTTP access to the entire data directory. Kanboard's Apache .htaccess must be honored if using Apache; for Nginx configure equivalent deny access. Test a direct data/files URL returns 403/404.
- No permanent attachment-count cap in the plugin. PHP limit applies per HTTP submission; upload another batch on the request detail page. Some uploads may fail while other files save. If validation of the request form fails, browser security requires reselecting local files.
- After replacement do not keep a second RequestPlugin directory inside plugins. Clear PHP opcode cache/restart PHP runtime if needed; refresh browser assets.

## Acceptance tests on staging
1. In Inbox/Sent, creator/admin/virtual see trash; ordinary unrelated user does not. Cancel does nothing. Confirm deletes from normal lists, related counts unchanged in semantics, database retains request/attachments/history. Try direct delete as unauthorized user: forbidden.
2. In each request type, select three files, add another, remove one, submit. Exactly three attachments appear. Two different files with the same basename do not overwrite each other.
3. Download Persian and English XLSX, DOCX, PDF and ZIP. Compare byte hashes to original files. Verify Content-Disposition includes filename and filename*.
4. Forward A to B, B adds documents, forward B to C; C can download earlier documents and attach their own; previous holder can download but cannot add unless they are creator/privileged. The uploader name and date are independent for every file.
5. Delete one attachment: only that row disappears, direct download denied, record has is_deleted=1/deleted_by/deleted_at; other attachments still work. A non-uploader ordinary participant cannot remove another user's file.
6. Try 21 MiB file and valid file in one batch: valid file retained, clear failure reported. Try batch larger than PHP max_file_uploads or post_max_size. Test with file permissions and HTTP access restrictions.
7. Migrate an older Windows database and copy data/files/requests from Windows to Linux: old downloads should work with their original names if the files were copied and not overwritten historically.

Development checks performed: JavaScript syntax and standalone selection/removal/confirm test; source and schema consistency review. PHP CLI / MySQL server unavailable in the development workspace; real application and server-side tests above are required before production.
