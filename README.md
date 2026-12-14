<h1 align="center">
  <img src="docs/images/logos/banner_bg_white.png" alt="Phossil" width="100%">
</h1>

![PHP (runner): 8.5.0+](https://img.shields.io/badge/php%20%28runner%29-8.5.0%2B-blue.svg)
![PHP (target): 7.0+](https://img.shields.io/badge/php%20%28target%29-7.0%2B-8892BF.svg)
[![Packagist](https://img.shields.io/packagist/v/phossil/phossil.svg)](https://packagist.org/packages/phossil/phossil)
[![Github Actions](https://github.com/martin-juul/phossil/workflows/build/badge.svg)](https://github.com/martin-juul/phossil/actions)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/phossil/phossil/badges/quality-score.png?b=0.12.x)](https://scrutinizer-ci.com/g/phossil/phossil/?branch=0.12.x)
[![Coverage Status](https://coveralls.io/repos/github/phossil/phossil/badge.svg?branch=0.12.x)](https://coveralls.io/github/phossil/phossil?branch=0.12.x)
![Psalm coverage](https://shepherd.dev/github/phossil/phossil/coverage.svg?)

Phossil is a sampling profiler (or a VM state inspector) written in PHP. It can read information about a running PHP script from outside the process. It's a standalone CLI tool, so target programs don't need any modifications.

Use it for call-trace sampling (where time is spent), memory-graph analysis (where memory is used), runtime variable inspection, and condition-triggered captures. For first-use, see [docs/getting-started.md](docs/getting-started.md); for the task map, see the [documentation index](docs/README.md).

## Showcase

A taste of what phossil looks like in use.

### Sampling with a live hot-frames feed — `inspector:trace` + `watch magband:analyze`

Capture to `.magband` in one terminal while running `magband:analyze` through `watch(1)` in another for a live-refreshing "top of the hot frames" view — the data streams in as samples are taken.

```bash
# Terminal A — capture (`-f magband` is implied by the .magband extension)
$ phossil inspector:trace -p <pid> -o trace.magband

# Terminal B — live analysis, refreshed every 0.2 seconds
$ watch -n0.2 'phossil magband:analyze --last --last-depth=10 --top=10 --sections="tail,self+total" --crop-anchor=right --path=short --crop=auto < trace.magband'
```

<p align="center">
  <img src="docs/images/magband-analyze-watch-demo.gif" alt="watch magband:analyze — live hot-frames" width="100%">
</p>

**What you're looking at.** phossil is a *sampling* profiler — every ~10 ms it takes a snapshot of the target's PHP call stack. The top pane is what the target is running *right now*. The self / total tables below rank frames by how many accumulated snapshots they've appeared in: more appearances = more wall time spent there. *Self* is time directly in the frame; *Total* is time in the frame **plus** anything it called.

**Compact enough to leave running.** At default 10 ms sampling, an hour of trace is rarely more than a few MB of `.magband` — capture now, analyse later.

Analyser reference: [docs/tracing/magband-analyze-and-explore.md](docs/tracing/magband-analyze-and-explore.md)

### Interactive trace browsing — `magband:explore`

Capture to `.magband`, open the sandwich / flamegraph / tree TUI.

```bash
$ phossil inspector:trace -p <pid> -o trace.magband
$ phossil magband:explore trace.magband
```

<p align="center">
  <img src="docs/images/magband-explore-demo.gif" alt="magband:explore demo" width="100%">
</p>

Full tour (keymap, filters, `--with-opcode`, mouse, live tail): [docs/tracing/magband-analyze-and-explore.md](docs/tracing/magband-analyze-and-explore.md)<br>
`.magband` format spec and converters (speedscope, pprof, callgrind, etc): [docs/tracing/binary-trace-format.md](docs/tracing/binary-trace-format.md)<br>
Advanced capture (opcodes / native frames / JIT): [docs/tracing/advanced-capture.md](docs/tracing/advanced-capture.md)

### Memory graph visualization — `rmem:viz` / `rmem:explore`

Render the heap as a standalone HTML file — Circle Pack, Treemap, Sunburst, 3D Force — or serve it live with a shared focus bus that `rmem:explore` (TUI), browsers, and an MCP client all follow in sync.

```bash
# Recommended for production: short stop, then offline analysis.
$ phossil inspector:memory:dump -p <pid> -o snapshot.rdump
$ phossil inspector:memory:analyze snapshot.rdump -f rmem -o snapshot.rmem

# Standalone HTML
$ phossil rmem:viz snapshot.rmem
# wrote snapshot.rmem.viz.html

# Live (HTTP/SSE) with follow-from-TUI
$ phossil rmem:explore snapshot.rmem --http-bridge=8080
# press `f` in the TUI, then open http://127.0.0.1:8080/
```

<p align="center">
  <img src="docs/images/rmem-explore-viz-demo.gif" alt="rmem:explore ↔ browser follow mode" width="100%">
</p>

**What you're looking at.** phossil walks the target's PHP heap into a graph — every value (objects, arrays, strings, call frames…) is a node, every reference is an edge. `rmem:viz` renders that graph as a standalone HTML page; `rmem:explore --http-bridge` (or the standalone `rmem:live`) serves it over HTTP with a shared cursor that the terminal TUI, browser views, and an MCP client all follow at once. Useful for chasing memory leaks and finding which classes eat the most memory.

Full tour (views, palettes, focus bus, mouse, MCP): [docs/memory/rmem-explore-and-serve.md](docs/memory/rmem-explore-and-serve.md)

### Automated memory findings — `inspector:memory:report`

Capture a snapshot and get a prioritised report back — dominant classes, cycles, choke points, deduplication candidates — each with severity, hypothesis, and next steps.

```bash
# Recommended for production: short stop, then offline analysis.
$ phossil inspector:memory:dump -p <pid> -o snapshot.rdump
$ phossil inspector:memory:analyze snapshot.rdump -f rmem -o snapshot.rmem
$ phossil inspector:memory:report snapshot.rmem
```

<p align="center">
  <img src="docs/images/memory-report-output.png" alt="inspector:memory:report — findings and tables" width="100%">
</p>

**What you're looking at.** phossil scans the captured heap graph for known waste patterns — dominant classes, reference cycles, choke points, dedup candidates — and prints each finding with a severity, a hypothesis, and a next-investigation step.

You can also compare two snapshots to track regressions or verify fixes:

```bash
$ phossil inspector:memory:compare before.rmem after.rmem
```

Full reference (output formats, thresholds, JSON mode): [docs/memory/memory-report.md](docs/memory/memory-report.md)<br>
Capture options (`--exclude-heap`, portable dumps): [docs/memory/memory-dump.md](docs/memory/memory-dump.md)<br>
Core-file analysis (crashed / post-mortem): [docs/memory/coredump.md](docs/memory/coredump.md)

## Troubleshooting

Common hitches (non-standard `php` binary name, `-S` for accuracy, Amazon Linux 2 memory maps, stale analysis cache): [docs/troubleshooting.md](docs/troubleshooting.md).

## How it works

Under the hood, phossil:

- Parses the ELF binary of the PHP interpreter.
- Reads the target's memory map from `/proc/<pid>/maps`.
- Reads memory of the target process through `ptrace(2)` and `process_vm_readv(2)` via FFI.
- Analyses the internal data structures of the PHP VM (aka Zend Engine).

This keeps target-side overhead low in our benchmarks: 1.00–1.06× baseline at typical sampling rates, with profiler CPU spent in the separate phossil process. See [docs/bench/RESULTS.md](docs/bench/RESULTS.md) for the numbers.

## Goals
We would like to achieve the following 5 goals through this project.

- To be able to closely observe what is happening inside a running PHP script.
- To be a framework for PHP programmers to create a freely customizable PHP profiler.
- To be experimentation for the use of PHP outside of the web, where recent improvements of PHP like JIT and FFI have opened the door.
- Another entry point for PHP programmers to learn about PHP's internal implementation.
- To create a program that remains fun for us to write, even as AI coding agents become part of how we build software.

## LICENSE
- MIT (mostly)
- tools/flamegraph/flamegraph.pl is copied from https://github.com/brendangregg/FlameGraph and licenced under the CDDL 1.0. See tools/flamegraph/docs/cddl1.txt and the header of the script.
- Some C headers defining internal structures are extracted from php-src. They are licensed under the Zend Engine License or the PHP License. See src/Lib/PhpInternals/Headers . So here are the words required by the Zend Engine License and the PHP License.
```
This product includes the Zend Engine, freely available at
     http://www.zend.com
```

```
This product includes PHP software, freely available from
     <http://www.php.net/software/>
```

## What does the name "Phossil" mean?
Given its functionality, you might naturally think that the name stands for "Reverse Elephpantineer's Lovable Infrastructure". But unfortunately, it's not true.

"Phossil" means nothing, though you are free to think of this tool as something reliable, religious, relishable, or whatever other phossil-s you like.

Initially, the name of this tool was just "php-profiler".
Due to a licensing problem ([#175](https://github.com/reliforp/reli-prof/issues/175)), this perfectly good name had to be changed.

So we applied a randomly chosen string manipulation function to the original name. `strrev('php-profiler')` results in `'phossil-php'`, and it can be read as "phossil for p(php)".

Thus, the name of this tool is "Phossil for PH*" now. And you can also just call it "Phossil".

## See also
- [adsr/phpspy](https://github.com/adsr/phpspy) — Phossil is heavily inspired by phpspy. For how the two differ and when to reach for which, see [docs/comparison.md](docs/comparison.md).
