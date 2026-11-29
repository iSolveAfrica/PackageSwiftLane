# Developer workspace on temp

The app's left Developer menu is now the sole sidebar. The console uses the entire remaining width. Existing developer pages retain their permission checks, service sources, forms and actions.

## Reference coverage

| Reference area | Implementation and data source |
| --- | --- |
| Overview, KPIs, response/error charts, system status, live logs | Existing `dev_overview.php`, request recorder, service probes and log streams; panel snapshots every 30 seconds, log tail every 5 seconds. Architecture supports layer/topology views and full screen. |
| Services and detail drawers | Existing `dev_services.php`; live row measurements, counts and filters. |
| Logs, filters, raw/JSON and copying | Existing `dev_logs.php` live explorer. |
| Metrics: CPU, memory, network, disk, requests, latency, errors | Existing `dev_metrics.php`; charts and tables now refresh. Host histories require the existing collector cron. |
| Traces | New `dev_traces.php`: latest 100 sampled application requests in 24 hours, route/error filters and latency bars. Distributed spans require OpenTelemetry instrumentation; none are fabricated. |
| Infrastructure map, resource usage, storage, events, backups | Existing `dev_infrastructure.php` with refreshing measurements. Topology represents the actual host and configured dependencies, not invented cloud regions. |
| Alerts and deployments | Existing alert lifecycle, rule editor, pipeline and deployment history; refreshing table bodies and KPIs preserve controls. GitHub views display the integration's sync time. |
| Code stability and risk map | `dev_engineering.php`: unresolved evidence findings by severity, linked evidence and accountable owners. No unsupported health score. |
| Test reliability | Sourced pass/fail/duration records; mixed results are candidates for investigation, not automatic proof of flaky tests. |
| Healing, bug-fix activity and refactor impact | Verified evidence totals, 30-day activity graph, refactor distribution ring and recent fixes. |
| DORA | Latest revisions of production deployment evidence in the last 30 days; deployment frequency, failure rate, mean commit-to-production and mean failed-deployment recovery time. Missing durations excluded. Staging and CI builds excluded. |
| Memory cortex and living docs | Versioned runbook, architecture decision and knowledge records, source links, owners and review dates. |
| Evolution engine, sequences and Smart PR view | Workflow evidence registry plus cached GitHub PR review queue. Workflow execution and autonomous PR generation are not implemented by the evidence ledger; existing GitHub integrations remain the execution/source system. |
| Repositories, connected tools, billing/seats, API keys and settings | Links to the existing GitHub/integrations, message costs, developer access and API access management. No new subscription billing or seat metering is introduced. |
| ISO/IEC 27001:2022 | All 93 Annex A IDs, applicability assessments, owners, evidence URLs, review dates, expired evidence, runtime security signals and revision history. This does not certify compliance or replace clauses 4–10 and the wider ISMS. |

## Deployment and data requirements

1. Deploy the branch's PHP, JavaScript and styles together.
2. Apply `migrations/2026_11_29_dev_evidence.sql` using the application's normal database migration process. It only creates `cdb_dev_evidence`; there are no seeded production measurements. Before installation the evidence forms explain the missing migration and remain disabled.
3. The console owner has access automatically. Grant the new **Engineering health** and **ISO 27001 evidence** sections to other assigned developers in Developer Access. Traces uses the existing metrics grant.
4. Keep `cron/devops_collector.php` scheduled once per minute for host history. Existing request recording supplies request metrics as traffic arrives. GitHub data requires the existing connection and sync process. Dashboard polling reads the cache; it does not sync GitHub or dispatch a deployment.
5. Register sourced engineering evidence through the form. Reuse an ID only to revise the same observation; use distinct IDs per run, deployment or remediation event. Corrections remain in the append-only history. Verified means a reviewer recorded that status, not an automated independent verification.

The snapshot endpoint accepts only known pages and scalar query parameters. It uses login, `view_developer`, the console lock and section grants. Evidence writes additionally require POST and the existing CSRF guard, validate all fields, bind SQL parameters, honor demo mode, retain actor/time and log changes. Evidence URLs must use HTTPS without embedded credentials; the server does not fetch them. Notes and URLs are escaped at render time. Neither endpoint returns stored credentials.

Polling backs off after errors, labels stale data, pauses in background tabs, preserves forms, open details and active focus, and stops on 401/403/423. The panel pause is independent of the existing log-tail pause. Reduced-motion preferences disable animation. Protected, editable or focused regions are deliberately held steady while the rest refreshes.

## Validation

- `php tests/developer/evidence_test.php` — invalid URLs/dates/counts, all 93 controls, unknown evidence, production-only DORA, missing-duration exclusion, verified-only remediation and persistent unresolved risk.
- `CHROMIUM_PATH=/usr/bin/chromium node tests/developer/workspace_browser_test.cjs` — requires Playwright; checks metric/chart refresh, form preservation, pause, stale values and locked-session shutdown. Omit `CHROMIUM_PATH` when using Playwright's installed Chromium.
- `php tests/developer/render_fixture.php dashboard` (also `dora`, `tests`, `healing`, `risk`, `memory`, `automation`, `tools`, `security`, `traces`) renders isolated test data without loading the application or accessing its database. Serve its HTML with the repository assets to inspect templates.
- PHP/JS syntax and the repository AJAX guard audit were checked. Rendered fixtures were checked at 1440px and 390px, including control filtering and assessment selection.

Production authentication, the migration against MySQL, evidence writes and real external integrations require a configured application environment and remain deployment verification steps. Fixture data is test-only and is never inserted into production.
