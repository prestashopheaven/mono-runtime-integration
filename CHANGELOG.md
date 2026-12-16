# Changelog

All packages of this monorepo share one version. Per package details: its own `CHANGELOG.md`.

## 1.3.0

- `runtime-cron` 1.3.0: `AfterResponse` runs a module's work after the response is sent (one shutdown function,
  fastcgi_finish_request()/litespeed_finish_request() once, tasks in order by key, failures logged); replaces the
  copies in four modules; first user heavennewsletterbridge.

## 1.2.1

- `runtime-anthropic` 1.2.1: `CurlTransport` checks for the curl extension first (PrestaShop validator rule).

## 1.2.0

- New package `runtime-anthropic` 1.2.0: `ClaudeClient` for the Claude Messages API over curl (structured outputs,
  effort, refusal fallback, error classes with retry-after, masked keys); first user heavenblogtranscreator.
- `runtime-cron` 1.2.0: `CronLock`, a named database lock that keeps two runs of a job apart.

## 1.1.0

- New package `runtime-page-cache` 1.1.0: `PageCachePurger` asks JPresta Page Cache and LiteSpeed Cache to forget
  product, category, CMS or all pages (CMP-20), so modules stop copying the two hook calls.

## 1.0.0

- `runtime-cron` 1.0.0: `CronFrontController` (token, JSON answers, maintenance, module switched off in the shop, no
  error details) and `CronToken`. Fixture module `tests/fixture/heavenmonointegration` (8.1.0 and 9.2.0: 37/37 steps).

## Before 1.0.0

- Monorepo created (2026-11-07).
