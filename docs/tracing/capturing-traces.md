# Capturing call traces

How to attach phossil to a PHP process (or spawn one) and capture call
stacks. For analysing the result, see
[magband-analyze-and-explore.md](magband-analyze-and-explore.md); for the
on-disk format, [binary-trace-format.md](binary-trace-format.md);
for opcode / native-frame / JIT captures,
[advanced-capture.md](advanced-capture.md); for using phpspy as the
tracing backend, [phpspy-hybrid.md](phpspy-hybrid.md).

## Commands

| Command | Shape |
|---|---|
| `inspector:trace` | Sample one process (by `-p <pid>`) or spawn one and sample it |
| `inspector:daemon` | Concurrently sample every process whose command-line matches a regex |
| `inspector:top` | UNIX-`top`-style live aggregated view across matching processes |
| `inspector:eg_address` | Just the EG address (e.g. to feed phpspy manually) |

All four require `CAP_SYS_PTRACE` on the phossil process (running as
root is usually enough).

Every option listed below exists on the actual CLI — run
`./phossil <command> --help` for the complete flag set and the default
values. The CLI help is the source of truth.

## `inspector:trace`

Sample a single process, either by attaching or by spawning:

```bash
# Attach to a running process
sudo php ./phossil inspector:trace -p <pid>

# Spawn and trace a new process
./phossil inspector:trace -- php script.php

# Capture to the compact .magband binary format (recommended for later
# analysis with magband:explore / magband:analyze / converter:*)
sudo php ./phossil inspector:trace -p <pid> -o trace.magband
```

Useful flags:

- `-f/--output-format=magband|magband-bundled|template:phpspy|template:phpspy_with_opcode|template:json_lines`
- `-o/--output <path>` — file path (default: stdout)
- `-d/--depth <N>` — max stack depth
- `-s/--sleep-ns <N>` — sleep between samples (default ~10 ms)
- `-S/--stop-process` — `SIGSTOP` the target for the duration of each sample (more accurate at a higher cost)
- `--with-native-trace`, `--native-trace-anytime` — see [advanced-capture.md](advanced-capture.md)
- `--trace-var=…` — see [../inspection/trace-var-command.md](../inspection/trace-var-command.md)

### What the output looks like

Pick the format with `-f`. If `-f` is omitted, the format is chosen
from the output destination: writing to a `.magband` file picks the
binary format, anything else (including stdout) falls back to the
configured default template — phpspy text out of the box.

#### Text (default: `-f template:phpspy`)

One block per sample, blank-line separated. Each line is
`<idx> <fqn> <file>:<line>`, deepest frame on top:

```
0 App\Controller::handle /app/src/Controller.php:17
1 App\Http\Router::dispatch /app/src/Router.php:42
2 <main> /app/public/index.php:9

0 PDO::query /app/src/Db.php:142
1 App\UserRepo::find /app/src/UserRepo.php:28
2 App\Controller::handle /app/src/Controller.php:18
3 App\Http\Router::dispatch /app/src/Router.php:42
4 <main> /app/public/index.php:9

```

Convenient for eyeballing live and for piping into any
phpspy-compatible tool. Note that the phpspy text format is **much
larger** than `.magband` for the same trace — for anything beyond a
quick look, capture to `.magband` instead.

#### Binary (`-f magband`, auto-selected for `-o *.magband`)

Compact append-only binary — typically a few bytes per sample after
string interning and run-length encoding. Not human-readable;
inspect or convert it with:

```bash
./phossil magband:explore   trace.magband          # interactive TUI
./phossil magband:analyze < trace.magband          # one-shot text report
./phossil converter:phpspy < trace.magband     # decode back to phpspy text
./phossil converter:speedscope < trace.magband # speedscope JSON
./phossil converter:pprof < trace.magband      # pprof
./phossil converter:flamegraph < trace.magband # flamegraph SVG (via Brendan Gregg's tool)
```

Recommended for any capture beyond a few seconds: `.magband` files stay
small enough to keep around, the analysers above all expect this
format, and every other text/visualisation format phossil supports is
reachable via `converter:*`. See [binary-trace-format.md](binary-trace-format.md)
for the format spec.

#### Choosing

| Criterion | `template:phpspy` (default on stdout) | `magband` (auto-selected for `-o *.magband`) |
|---|---|---|
| File size | large (text per sample) | small (interned, RLE) |
| Human-readable | yes | no — use `magband:analyze` / `magband:explore` |
| Live tail (`tail -f`, `less`) | yes | no |
| Works with `magband:analyze` / `magband:explore` | no — convert with `converter:magband` first | yes |
| Per-sample annotations (`--trace-var`) | yes (`#` comment lines) | yes |
| Per-sample timestamps, segment markers | no | yes |
| Long captures (minutes+) | not recommended | recommended |

## `inspector:daemon`

Trace every process whose command line matches a regex. Common for
`php-fpm` pools or any worker army:

```bash
# Live view (phpspy-style text output per worker)
sudo php ./phossil inspector:daemon -P "^/usr/sbin/httpd"

# Per-worker .magband files (zero IPC overhead between workers)
sudo php ./phossil inspector:daemon -P "^php-fpm" -f magband -o ./traces/
```

Useful flags (in addition to the `inspector:trace` set):

- `-P/--target-regex <regex>` (required)
- `-T/--threads <N>` — worker pool size (default 8)

Output modes for `.magband` come in two flavours: per-worker files
(`-f magband -o <dir>/`) which each worker writes independently, or a
single bundled stream. See [binary-trace-format.md](binary-trace-format.md).

### Sizing `-T`

Workers are phossil's tracer threads, not target threads. Match `-T`
roughly to the number of target processes you expect the regex to
match concurrently:

- **Workers > matched targets**: idle workers stay parked. With
  `-f magband -o <dir>/` the per-worker output stream is opened lazily on
  the first attach, so workers that never get assigned a target leave
  no `worker_<pid>.magband` artifact behind. Extra workers are therefore a
  scheduling/resource concern only, not an output-cleanup concern.
- **Workers < matched targets**: surplus matches share workers
  round-robin. Each worker can sample multiple targets, but the
  effective per-target rate drops with the share count. For dense
  pools (php-fpm with many children, FrankenPHP worker arrays),
  raise `-T` until each worker handles a small handful of targets.
- **Default 8** is sized for "medium pool" cases. A 64-worker
  php-fpm pool will under-cover at the default; a single-target
  smoke test will leave 7 workers idle.

## `inspector:top`

UNIX-`top`-style aggregated view, updated live as samples come in.
Useful as a quick "what is this pool doing right now?" check:

```bash
# Across a pool of processes
sudo php ./phossil inspector:top -P "^php-fpm"

# Or against a single PID — same output, no regex needed
sudo php ./phossil inspector:top -p <pid>
```

`-p` and `-P` are interchangeable target selectors here (the `--help`
text marks `-P` as required, but `-p <pid>` is also accepted and goes
through the same aggregation path). Other flags are the regex/pool
subset of `inspector:daemon`: `-T/--threads`, `-d/--depth`,
`-s/--sleep-ns`, `--with-native-trace`.

## `inspector:eg_address`

Just the EG address, no sampling. Useful if you want to feed phpspy
manually, or script an integration that needs to bootstrap phpspy
itself with an EG address (which phpspy alone cannot resolve for
ZTS):

```bash
$ sudo php ./phossil inspector:eg_address -p <pid>
0x555ae7825d80
```

If all you wanted was "phpspy but ZTS-aware", reach for
[phpspy-hybrid.md](phpspy-hybrid.md) instead — `phpspy:trace` wraps
the EG lookup and the phpspy launch into one command.

## See also

- [magband-analyze-and-explore.md](magband-analyze-and-explore.md) — read the captured trace
- [binary-trace-format.md](binary-trace-format.md) — `.magband` format spec, converters, `magband:recover`
- [advanced-capture.md](advanced-capture.md) — opcodes, native traces, JIT
- [phpspy-hybrid.md](phpspy-hybrid.md) — phpspy as the tracer backend, ZTS-aware
- [frankenphp.md](frankenphp.md) — profiling FrankenPHP (embedded PHP in Caddy)
- [swoole.md](swoole.md) — profiling Swoole (coroutines, server workers, threads)
- [../inspection/trace-var-command.md](../inspection/trace-var-command.md) — attach variable values to each sample
