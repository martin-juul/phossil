# Profiling Swoole

[Swoole](https://www.swoole.com/) runs PHP inside its own event loop with
coroutines, and commonly in one of three process shapes:

1. **Single-process coroutine runtime** — `Swoole\Coroutine\run(...)`,
   Hyperf / framework workers, or `Swoole\Runtime::enableCoroutine()` in a
   plain CLI script. One OS process, one (or a few) OS threads, many
   user-space coroutines.
2. **Classic Swoole server** — `Swoole\Http\Server` / `Swoole\Server` with
   `SWOOLE_PROCESS`: a master process, a manager process, and forked
   worker / task-worker processes. Each worker is an ordinary PHP process.
3. **Thread mode** (`--enable-swoole-thread`, ZTS PHP) — `Swoole\Thread`
   or a thread-mode server: one process with several ZTS PHP threads, each
   with its own TSRM, executor globals and ZendMM heap. This is the shape
   used by [baander](https://github.com/baander-app/baander).

Phossil works against all three without Swoole-specific flags: Swoole is a
normal `php` binary (loaded from `/usr/local/bin/php`, `/usr/bin/php`, or
similar), so the default `--php-regex` matches it. Everything below is
about picking the right PID/TID and reading the output correctly.

## Attach to a single process or worker

For shape 1, just pass the process PID:

```bash
sudo php ./phossil inspector:trace -p <pid> -o trace.magband
sudo php ./phossil inspector:memory:dump -p <pid> -o dump.rdump
```

For shape 2, pass a **worker** PID (from `ps` / `pgrep`), not the master or
manager PID:

```bash
ps -ef | grep 'swoole'
sudo php ./phossil inspector:trace -p <worker-pid> -o trace.magband
```

For shape 3, pass the **TID** of the PHP thread you want. Every thread has
its own executor globals and its own ZendMM heap:

```bash
# List threads of the process
ps -L -p <pid> -o tid,comm

sudo php ./phossil inspector:trace -p <tid> -o trace.magband
sudo php ./phossil inspector:memory:dump -p <tid> -o dump.rdump
```

Swoole names its OS threads `php` by default. `Swoole\Thread::setName()` can
give them distinct names, which is useful for `--target-thread-regex`:

```php
Swoole\Thread::setName('swoole-worker-0');
```

## Trace many workers — `inspector:daemon` / `inspector:top`

`inspector:daemon -P <regex>` matches the **command line** (from
`/proc/<pid>/cmdline`) and then traces every thread of each matching
process. On a classic Swoole server the master, manager and worker
processes usually share the same command line, so `-P 'swoole'` matches all
of them:

```bash
sudo php ./phossil inspector:daemon -P 'swoole' \
    --target-thread-regex='^php$' \
    -f magband -o ./traces/
```

The master and manager processes have no active request scope, so tries
against them fail at attach and are remembered as invalid in the binary
analysis cache — the workers still trace fine. To avoid those first-pass
attach attempts (and the matching debug log lines), give the processes
distinct names from your startup code:

```php
$server->on('start', function () { swoole_set_process_name('my-app-master'); });
$server->on('managerStart', function () { swoole_set_process_name('my-app-manager'); });
$server->on('workerStart', function () { swoole_set_process_name('my-app-worker'); });
```

then select only the workers:

```bash
sudo php ./phossil inspector:daemon -P 'my-app-worker' -f magband -o ./traces/
```

Swoole's server workers fork from the master; the worker PIDs are the ones
that actually run PHP request handlers. The same applies to task workers if
you want to profile them too — name them separately and add another `-P`
or include both in the regex.

In thread mode, all PHP threads are named `php` by default; either omit
`--target-thread-regex` (all threads are valid PHP threads) or use
`--target-thread-regex='^php$'`, or filter by names set via
`Swoole\Thread::setName()`.

## Reading Swoole coroutine traces

Swoole coroutines are user-space stacks, not OS threads. Each coroutine has
its own PHP VM stack, and a sampler that attaches from outside the process
sees the **currently running** coroutine's call stack through
`executor_globals.current_execute_data`. Two consequences:

- **Suspended coroutines are not visible.** A sample is always of whichever
  coroutine is on the CPU at that instant, or of the event loop if all
  coroutines are suspended. That is the usual sampling trade-off and is
  fine for finding hot functions.
- **Idle event-loop time appears as the runtime entry frame.** When all
  coroutines are sleeping or waiting on I/O, the active stack is the event
  loop's PHP entry point, e.g.:

  ```text
  Swoole\Coroutine\Scheduler::start
  Swoole\Coroutine\run
  <main>
  ```

  for `Swoole\Coroutine\run(...)`, or `Swoole\Server::start` for a classic
  server worker between requests. Treat those frames as **idle/waiting**
  time, the same way you would treat `sleep()`, `epoll_wait` or a blocking
  `fgets()` in a non-Swoole target. Real coroutine work appears as the
  handler frames underneath (for example `threadHotInner`, controller
  methods, etc.).

If your workload is mostly idle, lower the sampling interval (`-s`) or
filter the analysis to the interesting call path (`magband:analyze
--match=...`) and discount the scheduler-entry frame.

## Memory profiling

Memory commands work against Swoole workers in the same way as against any
PHP process:

- **Classic server worker**: `inspector:memory:dump -p <worker-pid>` or
  `inspector:memory -p <worker-pid>` walks that worker's ZendMM heap.
- **Thread mode**: each PHP thread has its own ZendMM heap (ZTS PHP), so
  dump the specific thread TID: `inspector:memory:dump -p <tid>`. The dump
  contains that thread's executor globals, ZendMM chunks and its coroutine
  VM stacks (which are allocated in ZendMM chunks and show up under the
  `vm_stack` root).
- **Master / manager / non-worker processes**: they have no request scope
  and no ZendMM main chunk, so `inspector:memory:dump` fails with
  `failed to find ZendMM main chunk` — the same limitation as an idle
  php-fpm or regular-mode FrankenPHP worker. Target a worker PID/TID.

By default `inspector:memory:dump` stops the target (`--stop-process`) for
the duration of the read. In thread mode this stops the selected TID;
other threads of the same process keep running. ZendMM heaps are
per-thread, so dumping one thread's heap is safe, but if your application
shares state across threads via `Swoole\Thread\Table` / `Map` you may see
those cells change while the dump runs — pass `--no-stop-process` if the
target has short request deadlines and you would rather not pause it at
all.

If your application calls Swoole's built-in memory tracer / profiler
(`swoole_tracer_prof_begin`, leak detection) the extension installs its
own ZendMM allocator handlers (`use_custom_heap` in `zend_mm_heap`). Phossil
reads through those handlers like any other ZendMM heap, but memory
attribution will reflect the tracer's bookkeeping; turn the Swoole tracer
off for measurements you intend to compare against a non-Swoole baseline.

## PHP 8.5 / 8.6 and ZTS notes

- **PHP 8.5** target support is `v85` and requires **PHP 8.5.13+**; the
  target and phossil should be in sync on PHP 8.5.x. PHP 8.5.13 changed the
  `zend_mm_heap` layout (`hard_limit`, `hard_limit_percent`, `fallible`,
  `max_allocs`); phossil's `v85.h` tracks that layout and does not support
  earlier 8.5 patch releases.
- **PHP 8.6** target support is `v86`. The official PHP 8.6 Docker images
  are built with `--enable-zts`, which is also what Swoole's thread mode
  needs; if you compile Swoole with `--enable-swoole-thread`, the PHP
  build must be ZTS.
- **Swoole on PHP 8.6 uses a local compatibility patch**: released Swoole
  (through 6.3.1) does not compile against PHP 8.6 upstream because removed
  Zend aliases and JSON/stream API changes are still referenced, and the
  upstream PHP 8.6 compatibility PRs were closed. `Dockerfile-test-swoole`
  builds Swoole 6.3.1 after applying `patches/swoole-6.3.1-php86.patch`,
  and the Swoole test suite / CI run against both PHP 8.5 and PHP 8.6 ZTS
  targets. Once upstream ships PHP 8.6 support, bump the Swoole version and
  drop the patch.
- **TSRM in thread mode**: when attaching to a thread TID, phossil resolves
  `_tsrm_ls_cache` from that thread's TLS block (via ptrace) and caches the
  per-binary offset on disk for later attaches. An idle thread that has
  never entered PHP may have an uninitialized slot; phossil reports a TSRM
  error for that TID — retry against another thread or push traffic
  through the worker first.
- **Permissions**: attaching across containers requires the same UID or
  `CAP_SYS_PTRACE` in the target's PID namespace, just like any other
  Linux target. On Docker that usually means running phossil in a container
  with `--pid=container:<target>` (or `--pid=host`), `--cap-add=SYS_PTRACE`,
  and `--security-opt seccomp=unconfined`.

## Caveats

- **Swoole's coroutine hooks redirect blocking functions** (filesystem,
  sockets, sleep) to event-loop coroutine versions. Sampling still records
  the PHP function name (`Swoole\Coroutine::sleep`, etc.) at the top of
  the stack; the C implementation does not matter for PHP-level traces.
- **Swoole server process titles**: `swoole_set_process_name()` changes the
  process title seen by `ps`/`/proc/<pid>/cmdline`; adjust `-P` accordingly.
  The binary memory map still contains the `php` executable, so
  `--php-regex` keeps working.
- **`--with-native-trace`** on thread mode captures native frames for the
  sampled TID only, matching the PHP-level stack selection above.

## See also

- [capturing-traces.md](capturing-traces.md) — `inspector:trace`, `inspector:daemon`, `inspector:top`
- [frankenphp.md](frankenphp.md) — sibling multi-threaded runtime notes
- [../troubleshooting.md](../troubleshooting.md) — `--php-regex` and target-resolution errors
- [../internals/binary-analysis-cache.md](../internals/binary-analysis-cache.md) — how TLS offsets are cached across runs
