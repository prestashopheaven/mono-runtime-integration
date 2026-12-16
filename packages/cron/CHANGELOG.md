# Changelog

The version is the one of the monorepo `mono-runtime-integration`.

## 1.3.0

- `AfterResponse`: work after the response is sent, so a visitor or merchant never waits (one shutdown function,
  the request ended once with fastcgi_finish_request() or litespeed_finish_request(), tasks in order by key, a
  failing task logged; replaces ShutdownSendBuffer of heavenbingindexnow and the copies in three other modules).

## 1.2.0

- `CronLock`: a named database lock (GET_LOCK/RELEASE_LOCK) that keeps two runs of a job apart, freed by the
  database when a process dies (was `DbSendLock` in heavenbingindexnow).

## 1.0.0

- First version.
