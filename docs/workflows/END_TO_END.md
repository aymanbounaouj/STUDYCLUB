# Cross-role scenarios

The scenarios use independent accounts in a disposable institution. The running application matched the verified publication baseline commit shown in the [verification guide](../TESTING.md). Database checks used the owned loopback instance.

## 1. Provision and sign in

The institution administrator created the synthetic student with password confirmation. The student then signed in through the normal HTTPS form.

1. [Admin provision form](../gallery/current/admin-provision-form.png)
2. [New synthetic account details after administrator-confirmed provisioning](../gallery/current/admin-account-provisioned.png)
3. [Dashboard reached by signing in as the newly provisioned student](../gallery/current/student-provisioned-sign-in.png)

## 2. Create a club and assign its supervisor

An administrator created Robotics Workshop, initially assigned the second supervisor, and then selected the primary supervisor. The final assignment was checked in MariaDB.

1. [Admin club created](../gallery/current/admin-club-created.png)
2. [Admin club assigned form](../gallery/current/admin-club-assigned-form.png)
3. [Admin club assigned](../gallery/current/admin-club-assigned.png)
4. [Admin club reassigned](../gallery/current/admin-club-reassigned.png)

## 3. Submit and review a membership application

The student applied for Robotics Workshop. The assigned supervisor opened the pending application and approved it. The database contained one approved application and an active membership for the pair.

1. [Student application pending](../gallery/current/student-application-pending.png)
2. [Application approve queue](../gallery/current/application-approve-queue.png)
3. [Student application approved](../gallery/current/student-application-approved.png)
4. [Supervisor approved roster](../gallery/current/supervisor-approved-roster.png)

## 4. Observe independent terminal outcomes

Separate club fixtures show a staff rejection and a student cancellation. These decisions retain the application record without creating a membership.

1. [Application reject queue](../gallery/current/application-reject-queue.png)
2. [Student application rejected](../gallery/current/student-application-rejected.png)
3. [Application cancel queue](../gallery/current/application-cancel-queue.png)
4. [Student view of the terminal Cancelled application](../gallery/current/student-application-cancelled.png)

## 5. Manage an event and view it as a student

The assigned supervisor created and edited Prototype Lab. The student could read the saved event. Event authoring was tested separately under the administrator account.

1. [Supervisor event created](../gallery/current/supervisor-event-created.png)
2. [Supervisor event edit](../gallery/current/supervisor-event-edit.png)
3. [Supervisor event edited](../gallery/current/supervisor-event-edited.png)
4. [Student event detail](../gallery/current/student-event-detail.png)

## 6. Exchange a participant-only message

A student sent a synthetic message to the supervisor. The supervisor opened the saved message. The administrator got the safe not-found response when trying to open that conversation from outside the participant pair.

1. [Studio student message compose](../gallery/current/studio-student-message-compose.png)
2. [Studio student message sent](../gallery/current/studio-student-message-sent.png)
3. [Studio student message received](../gallery/current/studio-student-message-received.png)
4. [Administrator cannot open a message between other accounts](../gallery/current/admin-nonparticipant-denied.png)

## 7. End a membership and check access boundaries

The student left Robotics Workshop and retained the approved application. In a separate club the supervisor removed an eligible member with a reason. The historical row and restricted reapplication were checked.

1. [Student leave confirm](../gallery/current/student-leave-confirm.png)
2. [Ended membership remains without an option to apply again](../gallery/current/student-membership-ended.png)
3. [Supervisor remove confirm](../gallery/current/supervisor-remove-confirm.png)
4. [Supervisor membership history](../gallery/current/supervisor-membership-history.png)
5. [Unassigned private rosters and event edits show the same access-denied page](../gallery/current/supervisor-outside-roster-denied.png)

## 8. Archive and reactivate a club

The administrator archived Robotics Workshop. The assigned supervisor and student saw its archived state. Reactivation reopened club activity while preserving the ended membership and its original application decision.

1. [Admin archive confirm](../gallery/current/admin-archive-confirm.png)
2. [Admin club archived](../gallery/current/admin-club-archived.png)
3. [Supervisor club archived](../gallery/current/supervisor-club-archived.png)
4. [Student club archived](../gallery/current/student-club-archived.png)
5. [Admin reactivation confirm](../gallery/current/admin-reactivation-confirm.png)
6. [Admin club reactivated](../gallery/current/admin-club-reactivated.png)
