# Contributing

## Project boundaries

This repository is exclusively for DegnanfSoft Unlock Platform. Do not import, copy, merge or share code, credentials, workflows, release artifacts or databases from other DegnanfSoft repositories unless the owner gives explicit project-specific authorization.

## Workflow

- Work on focused branches; do not push unreviewed experimental work directly to `main`.
- Keep changes small and explain the reason in commit/PR descriptions.
- Add tests for business rules, permissions, financial operations and state transitions.
- Update documentation when behavior, configuration and deployment requirements change.
- Never commit secrets, real customer data, device identifiers or payment data.
- Do not add a dependency without explaining its purpose, maintenance status and hosting impact.
- Do not add AI APIs, model integrations, agents or token-metered services.

## Licensing and contributor rights

The project is licensed under AGPL-3.0-or-later, with a separate commercial licensing option offered by the copyright holder where sufficient rights exist.

A CLA or equivalent rights agreement has not yet been adopted. Until an approved agreement and contribution workflow are published, maintainers must not merge third-party code contributions intended for commercial relicensing. Contributors retain copyright in their work unless they expressly agree otherwise. See [docs/CONTRIBUTOR_RIGHTS.md](docs/CONTRIBUTOR_RIGHTS.md).

## Definition of done

A change is complete only when relevant tests pass, authorization and validation are covered, documentation is updated, no secrets or prohibited device-service capabilities are introduced, and the licensing/provenance requirements are satisfied.
