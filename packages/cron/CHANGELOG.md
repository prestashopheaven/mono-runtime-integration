# Changelog

The version is the one of the monorepo `mono-runtime-integration`.

## 1.2.0

- `CronLock`: a named database lock (GET_LOCK/RELEASE_LOCK) that keeps two runs of a job apart, freed by the
  database when a process dies (was `DbSendLock` in heavenbingindexnow).

## 1.0.0

- First version.
