# Licence administration runbook

## Access
Only users with the dedicated `licenses.manage` permission can open the licence administration module. The permission is seeded for the administrator role; it is not granted to managers, operators, support staff or customers.

## Suspension
Use suspension for a temporary stop while investigating a customer or billing/support issue. Supply a concise reason. The license remains recorded and can be reviewed by an administrator, but online activation and heartbeat checks reject it. The current interface does not provide a resume action.

## Revocation
Revocation is permanent in the current interface. Confirm the license reference and reason before submitting. The action records the revocation timestamp and reason, changes all active installations to revoked, and writes an audit event. There is no self-service undo or reissue action.

## Installation transfer
For a customer moving to a replacement server, identify the old installation by its installation name and last-seen timestamp. Deactivate only that installation with a reason. This releases its activation slot; the customer then activates the replacement installation using their license key. Never request or record hardware serials, MAC addresses, IMEI, passwords or activation tokens during support.

## Offline limitation
Administrative revocation is enforced by the central API. It cannot instantly invalidate a signed offline license document on a disconnected customer system. Until signed revocation snapshots are shipped and verified by the offline client, communicate this limitation accurately and do not promise immediate offline revocation.

## Data safety
A suspended, revoked or expired license must never delete customer data, disable backup/export or make customer records inaccessible. Preserve audit history and follow the documented retention policy.
