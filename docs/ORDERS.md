# Customer orders and fulfilment workflow

## Customer order submission

A customer must be authenticated and select a currently public service offering. The order captures:
- A unique order number.
- Customer, service offering and provider references.
- Immutable service/provider name, price and currency snapshots.
- Optional device make/model and customer notes.
- Explicit confirmation that the customer owns the device or has the owner's permission.
- Consent statement version `device-owner-authority-v1` and timestamp.

The versioned statement shown at checkout is:

> I confirm that I own this device or have explicit permission from its owner to request this service.

No IMEI, serial number, password, account credential or raw IP address is collected in this initial order phase. Additional device identifiers require a service-specific need, security review and retention policy before collection.

## Order status lifecycle

`submitted -> under_review -> accepted -> in_progress -> waiting_provider -> completed`

Terminal alternatives:
- `rejected`
- `cancelled`

Only transitions declared in `App\Enums\OrderStatus` are accepted. The workflow locks the order row during transition, updates the current state and appends a history row in one database transaction. Every transition also writes an audit event.

Customers may cancel only while an order is `submitted` or `under_review`. Staff transitions require the `orders.manage` permission.

## Customer/staff visibility

- Customers can only view orders where they are the owner.
- Customer pages display only history entries marked customer-visible.
- Staff order pages require `orders.manage` and can view internal notes.
- Staff choose explicitly whether a status note is customer-visible.
- Customer notes and internal staff notes are separate fields/records.

## Commercial boundary

The service price and currency are snapshotted when the order is placed. Catalogue price changes do not rewrite existing orders. This phase does not accept or record payments; payment processing and reconciliation belong to Phase 5.
