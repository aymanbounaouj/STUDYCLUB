# Institution administrator walkthrough

![Institution administrator workspace in the synthetic institution](../gallery/current/admin-dashboard.png)

## Accounts and session controls

Open Accounts, search, and select a person. Provision from the account list with an initial password and administrator confirmation. Return to the detail page to check the audit before another role, activation or session change.

- **ACC-01 · Search and list institution accounts** — [Admin accounts](../gallery/current/admin-accounts.png)
- **ACC-02 · View account details and audit history** — [Sensitive account actions require the current administrator password](../gallery/current/admin-account-confirmation.png) · [Admin account role](../gallery/current/admin-account-role.png)
- **ACC-03 · Provision an account** — [Admin provision form](../gallery/current/admin-provision-form.png) · [New synthetic account details after administrator-confirmed provisioning](../gallery/current/admin-account-provisioned.png) · [Dashboard reached by signing in as the newly provisioned student](../gallery/current/student-provisioned-sign-in.png)
- **ACC-04 · Change a role** — [Sensitive account actions require the current administrator password](../gallery/current/admin-account-confirmation.png) · [Admin account role](../gallery/current/admin-account-role.png)
- **ACC-05 · Disable an account** — [Admin account disable](../gallery/current/admin-account-disable.png) · [Attempted self-disable is refused while the only administrator remains active](../gallery/current/admin-last-admin.png)
- **ACC-06 · Reactivate an account** — [Admin account reactivate](../gallery/current/admin-account-reactivate.png)
- **ACC-07 · Revoke account sessions** — [Admin account revoke](../gallery/current/admin-account-revoke.png)
- **ACC-08 · Confirm a sensitive change** — [Sensitive account actions require the current administrator password](../gallery/current/admin-account-confirmation.png) · [Incorrect administrator confirmation preserves the target version](../gallery/current/admin-reauth-rejected.png)

## Clubs and assignments

Create the club, select it, and open Edit. Choose the eligible supervisor separately from creation. For archive or reactivation, use the lifecycle confirmation on the club detail.

- **CLUB-01 · Browse and search clubs** — [Admin clubs](../gallery/current/admin-clubs.png) · [Student clubs](../gallery/current/student-clubs.png) · [Student no results](../gallery/current/student-no-results.png)
- **CLUB-02 · Open club detail and view associated events** — [Student club](../gallery/current/student-club.png) · [Supervisor club](../gallery/current/supervisor-club.png)
- **CLUB-03 · Create a club** — [Admin clubs](../gallery/current/admin-clubs.png) · [Admin club created](../gallery/current/admin-club-created.png) · [Admin duplicate club](../gallery/current/admin-duplicate-club.png) · [Required club name reaches the browser validation state before a write](../gallery/current/admin-required-field.png)
- **CLUB-04 · Edit club name and description** — [Admin club assigned form](../gallery/current/admin-club-assigned-form.png) · [Admin club edited](../gallery/current/admin-club-edited.png)
- **CLUB-05 · Assign, replace or clear a supervisor** — [Admin club assigned form](../gallery/current/admin-club-assigned-form.png) · [Admin club assigned](../gallery/current/admin-club-assigned.png) · [Admin club reassigned](../gallery/current/admin-club-reassigned.png)
- **CLUB-06 · Archive a club** — [Admin archive confirm](../gallery/current/admin-archive-confirm.png) · [Admin club archived](../gallery/current/admin-club-archived.png) · [Supervisor club archived](../gallery/current/supervisor-club-archived.png) · [Student club archived](../gallery/current/student-club-archived.png) · [Admin stale archive refused](../gallery/current/admin-stale-archive-refused.png)
- **CLUB-07 · Reactivate a club** — [Admin reactivation confirm](../gallery/current/admin-reactivation-confirm.png) · [Admin club reactivated](../gallery/current/admin-club-reactivated.png)

## Applications, rosters and aggregate export

Review the pending queue, then open a club roster to check the resulting membership. Direct additions are possible under separate policy. Check an ended member in roster history after confirming removal with a reason. The export contains counts, not account or roster data.

- **CLUB-08 · Read roster and membership history** — [Supervisor roster empty](../gallery/current/supervisor-roster-empty.png) · [Supervisor approved roster](../gallery/current/supervisor-approved-roster.png) · [Supervisor membership history](../gallery/current/supervisor-membership-history.png) · [Unassigned private rosters and event edits show the same access-denied page](../gallery/current/supervisor-outside-roster-denied.png)
- **CLUB-09 · Download filtered club aggregate CSV** — [Administrator aggregate export link. Its CSV response was checked separately](../gallery/current/admin-csv-entry.png) · [Supervisor aggregate export link. Its CSV excludes the other assigned club](../gallery/current/supervisor-csv-entry.png)
- **APP-03 · Open the application review queue** — [Application approve queue](../gallery/current/application-approve-queue.png) · [Application reject queue](../gallery/current/application-reject-queue.png) · [Supervisor archived application](../gallery/current/supervisor-archived-application.png)
- **APP-04 · Approve a pending application** — [Application approve queue](../gallery/current/application-approve-queue.png) · [Student application approved](../gallery/current/student-application-approved.png) · [Supervisor approved roster](../gallery/current/supervisor-approved-roster.png)
- **APP-05 · Reject a pending application** — [Application reject queue](../gallery/current/application-reject-queue.png) · [Student application rejected](../gallery/current/student-application-rejected.png)
- **MEM-01 · View and search institution memberships** — [Admin member add](../gallery/current/admin-member-add.png) · [Admin membership added](../gallery/current/admin-membership-added.png)
- **MEM-02 · Add a member directly** — [Admin member add](../gallery/current/admin-member-add.png) · [Admin membership added](../gallery/current/admin-membership-added.png)
- **MEM-04 · Remove an active member** — [Supervisor remove confirm](../gallery/current/supervisor-remove-confirm.png) · [Supervisor membership history](../gallery/current/supervisor-membership-history.png) · [Admin member removal confirm](../gallery/current/admin-member-removal-confirm.png) · [Admin member removal result](../gallery/current/admin-member-removal-result.png)

## Events and personal workspace

Create or edit events with a calendar date compatible with the status. Messages, notifications and settings follow the same participant and owner checks as other roles.

- **EVENT-03 · Create an event** — [Supervisor events](../gallery/current/supervisor-events.png) · [Supervisor event created](../gallery/current/supervisor-event-created.png) · [Admin events](../gallery/current/admin-events.png) · [Admin event created](../gallery/current/admin-event-created.png)
- **EVENT-04 · Edit an event** — [Supervisor event edit](../gallery/current/supervisor-event-edit.png) · [Supervisor event edited](../gallery/current/supervisor-event-edited.png) · [Admin event edit](../gallery/current/admin-event-edit.png) · [Admin event edited](../gallery/current/admin-event-edited.png) · [Supervisor archived event edit refused](../gallery/current/supervisor-archived-event-edit-refused.png) · [Unassigned private rosters and event edits show the same access-denied page](../gallery/current/supervisor-outside-roster-denied.png)
- **MSG-01 · Read inbox or sent list and find recipients** — [Supervisor messages](../gallery/current/supervisor-messages.png) · [Studio student message sent](../gallery/current/studio-student-message-sent.png) · [Supervisor message sent](../gallery/current/supervisor-message-sent.png) · [Admin message sent](../gallery/current/admin-message-sent.png)
- **MSG-02 · Send a private message** — [Studio student message sent](../gallery/current/studio-student-message-sent.png) · [Supervisor message sent](../gallery/current/supervisor-message-sent.png) · [Admin message sent](../gallery/current/admin-message-sent.png) · [Studio student message compose](../gallery/current/studio-student-message-compose.png) · [Admin message compose](../gallery/current/admin-message-compose.png) · [Supervisor message compose](../gallery/current/supervisor-message-compose.png)
- **MSG-03 · Open a private message** — [Studio student message received](../gallery/current/studio-student-message-received.png) · [Supervisor message received](../gallery/current/supervisor-message-received.png) · [Admin message received](../gallery/current/admin-message-received.png) · [Administrator cannot open a message between other accounts](../gallery/current/admin-nonparticipant-denied.png)
- **NOTIF-01 · View personal notifications** — [Student notifications empty](../gallery/current/student-notifications-empty.png) · [Student notifications](../gallery/current/student-notifications.png) · [Supervisor notifications](../gallery/current/supervisor-notifications.png) · [Admin notifications](../gallery/current/admin-notifications.png)
- **NOTIF-02 · Mark a personal notification as read** — [Student notification read](../gallery/current/student-notification-read.png) · [Supervisor notification read](../gallery/current/supervisor-notification-read.png) · [Admin notification read](../gallery/current/admin-notification-read.png) · [Student message notification read](../gallery/current/student-message-notification-read.png)
- **PROFILE-01 · View own profile and settings** — [Admin settings](../gallery/current/admin-settings.png) · [Supervisor settings](../gallery/current/supervisor-settings.png) · [Student settings](../gallery/current/student-settings.png)
- **PROFILE-02 · Update own profile name** — [Student profile confirmed](../gallery/current/student-profile-confirmed.png) · [Admin profile confirmed](../gallery/current/admin-profile-confirmed.png) · [Supervisor profile confirmed](../gallery/current/supervisor-profile-confirmed.png)
- **PROFILE-03 · Change own password** — [Student profile confirmed](../gallery/current/student-profile-confirmed.png) · [Signed out](../gallery/current/signed-out.png) · [Admin profile confirmed](../gallery/current/admin-profile-confirmed.png) · [Supervisor profile confirmed](../gallery/current/supervisor-profile-confirmed.png)

[Coverage and source links](COVERAGE.md) · [Cross-role walkthrough](END_TO_END.md)
