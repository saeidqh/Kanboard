# RequestPlugin v1.3.0

## Fixes & features (requested)

1. **DCC target for managers (levels 1–4)**  
   - Both **Document Request** and **Other Request** now expose the DCC role (`role_id = 164`) when the sender’s organizational level is **1, 2, 3 or 4**.  
   - Previous behaviour: only Document + levels 2 and 3.

2. **Attachment download**  
   - Uploaded files are listed on the request detail page with a working **Download** link.  
   - Backend `downloadAttachment` was already present; the UI was missing.

3. **Edit request (creator only)**  
   - New routes: `/requests/edit/:request_id` and `/requests/update/:request_id`.  
   - Only the original requester can edit, and only while status is not completed / cancelled / rejected.  
   - Editable fields: title, description, category, priority, due date, needed by, external reference.  
   - Creator can also attach an additional file while editing.

## Install / upgrade

Replace the existing `plugins/RequestPlugin` folder with this package and clear cache if needed.  
Schema is unchanged (no new migration required).
