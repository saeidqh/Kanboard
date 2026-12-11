# RequestPlugin v1.2 – Inbox / Sent / Document→DCC

## Workflow design

| Box | Contents |
|-----|----------|
| **Inbox** | `current_holder_id = me` and status not completed/cancelled/rejected |
| **Sent** | `requester_id = me` **OR** I have a `forwarded` history row |

### After actions

| Action | Inbox (holder) | Sent |
|--------|----------------|------|
| Create | Recipient sees in Inbox | Creator sees in Sent |
| Forward | Leaves previous holder Inbox | Previous holder keeps in Sent with badge **You forwarded** |
| Accept | Stays in holder Inbox (status Accepted) | Visible in creator Sent |
| Reject | Leaves Inbox (closed) | Creator Sent shows Rejected |
| Mark Complete | Leaves Inbox (closed) | Everyone’s Sent shows Completed |

### Accept vs Mark Complete

- **Accept** = “I take ownership / acknowledge” — work continues; request remains active in Inbox.
- **Mark Complete** = “Work is finished” — closes the lifecycle for everyone.

## Document Request → DCC (role_id 164)

When type = `document` **and** sender/forwarder hierarchical **level is 2 or 3**,
target list includes normal upward roles **plus** DCC role `164`.

## Other

- Issue Request renamed to **Issue Register**
- Search filters on Inbox and Sent: free text, type, status, priority
