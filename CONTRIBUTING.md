# Contributing

## Project boundaries

This repository is exclusively for DegnanfSoft Unlock Platform. Do not import, copy, merge or share code, credentials, workflows, release artifacts or databases from other DegnanfSoft repositories unless the owner gives explicit project-specific authorization.

## Workflow

- Work on focused branches; do not push unreviewed experimental work directly to `main`.
- Keep changes small and explain the reason in commit/PR descriptions.
- Add tests for business rules, permissions, financial operations and state transitions.
- Update documentation when behavior, configuration or deployment requirements change.
- Never commit secrets, real customer data, device identifiers or payment data.
- Do not add a dependency without explaining its purpose, maintenance status and hosting impact.
- Do not add AI APIs, model integrations, agents or token-metered services.

## Definition of done

A change is complete only when relevant tests pass, authorization and validation are covered, documentation is updated, and no secrets or prohibited device-service capabilities are introduced.
