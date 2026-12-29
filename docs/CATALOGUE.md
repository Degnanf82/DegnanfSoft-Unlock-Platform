# Service catalogue

## Data model

- `service_categories`: customer-facing grouping, with an active flag and display order.
- `service_providers`: provider identity and contact email, active state, authorization verification timestamp/expiry and an internal verification reference. Provider API credentials do not belong here.
- `service_offerings`: category/provider links, public description, decimal price, ISO-4217-shaped currency code, estimated turnaround, status and publication timestamp.

## Publication gate

A service is publicly visible only when all conditions are true:
1. Offering status is `published` and `published_at` is set.
2. Customer authorization is required.
3. Its category is active.
4. Its provider is active.
5. Provider authorization has been explicitly verified and has not expired.

The same query scope is used for catalogue listings and direct detail URLs. Hiding a draft in the list is not sufficient; direct URLs must also return not found.

## Provider review

New providers are created inactive and unverified. An administrator with both `admin.access` and `catalogue.manage` must explicitly confirm that evidence has been checked, enter an internal verification reference and optionally set an expiry date. Disabling a provider immediately removes its offerings from the public catalogue.

The application records audit events for provider creation, verification, disablement and offering/category creation. Verification is a human review workflow; the application does not claim to independently certify a provider.

## Customer authorization

Every offering is stored with `requires_customer_authorization=true`. This value is not accepted from the admin form, so a request cannot turn the requirement off. The future order workflow must capture and retain the customer's explicit authority before fulfilment begins.

## Price and turnaround

- Price must be numeric, non-negative and within the supported decimal range.
- Currency must be a three-letter uppercase code. A later localization phase should validate codes against the supported ISO 4217 currency registry.
- Turnaround values are optional whole hours from 0 to 8,760; when both are supplied, maximum must not be less than minimum.

## Safety exclusions

The catalogue must not contain stolen-device services, unauthorized account access, anti-theft/activation-lock/FRP bypass, security-control circumvention, IMEI/serial alteration or cloning. Only lawful services performed with device-owner authority and by appropriately authorized providers may be listed.
