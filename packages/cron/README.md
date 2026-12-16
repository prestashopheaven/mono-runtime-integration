# prestashopheaven/runtime-cron

The background work of a PrestaHaven module: a JSON cron URL per shop that checks the module's token, a named database lock that keeps two runs apart, and work after the response is sent.

## Use when

A module offers a cron URL (index.php?fc=module&module=<name>&controller=cron&cron_token=…) per shop for a periodic job, needs to compare a secret token safely, keeps two runs of a job apart, or runs work (an API call) after the response is sent so nobody waits.

## Install

```
composer require prestashopheaven/runtime-cron
```

## Usage

Keep two runs of the same job apart (a cron URL called twice, the cron URL and the console at once):

```php
use PrestaShopHeaven\Runtime\Cron\CronLock;

$lock = new CronLock('heavenexample', 'process');
if (!$lock->acquire()) {
    return; // another run is busy
}
try {
    // ... the job
} finally {
    $lock->release();
}
```

Run work after the response is sent, so the visitor or merchant does not wait (an API call for the event of this
request):

```php
use PrestaShopHeaven\Runtime\Cron\AfterResponse;

$afterResponse = new AfterResponse('heavenexample'); // one instance per request (a service)
$afterResponse->defer('subscribe:' . $email, function () use ($email): void {
    // ... the call; an exception is logged, the next task still runs
});
```

One shutdown function ends the request for the client once (`fastcgi_finish_request()` or
`litespeed_finish_request()`; on mod_php and the CLI the work runs at the end of the request) and runs the tasks in
order. The same key deferred again replaces the earlier task.

The lock is a named database lock (GET_LOCK): the database frees it when a process dies, so it never stays stale.
Compare a token with `CronToken::matches($expected, Tools::getValue('cron_token'))`; an empty expected token never
matches.

---

Read-only split of [`prestashopheaven/mono-runtime-integration`](https://github.com/prestashopheaven/mono-runtime-integration): changes,
issues and pull requests go there. MIT License.
