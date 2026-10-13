# Watched contracts

Edit this file to match your API. The scheduled check walks every row.

| Surface | Spec | Docs | Source of truth |
| --- | --- | --- | --- |
| Public REST v1 | `openapi/v1.yaml` in Postman | `docs/api/v1` in Notion | Spec |
| Public REST v2 | `openapi/v2.yaml` in Postman | `docs/api/v2` in Notion | Spec |

## Probe only these

Safe, idempotent reads against staging, with the test token in `API_CONTRACT_TOKEN`:

- `GET /v1/invoices?limit=1`
- `GET /v2/invoices?limit=1`
- `GET /v2/customers?limit=1`

## Drift classes

`breaking`, `behavioral`, `undocumented`, `docs`, `deprecation` — see the skill for what each means.
