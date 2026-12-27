---
type: Runbook
title: Testing
description: Check the YUV muxing driver and its native dependencies in a disposable copy.
resource: tests/Unit/YUVConverterTest.php
tags: [yuv, pest]
status: draft
generated: { by: codex, at: 2026-12-21T21:36:55+00:00 }
---

# Local suite

Use a little-endian host with ext-yuv and ext-posi 0.12.x enabled in the selected PHP CLI. The standard posix extension alone cannot allocate the test buffers. Start at the package root and use a fresh copy per PHP series.

```bash
php --ri yuv
php --ri posi
workbench="$(mktemp -d)"
cp -R composer.json phpunit.xml src tests "$workbench/"
cd "$workbench"
composer update --prefer-stable --no-interaction --no-progress
php -d memory_limit=128M vendor/bin/pest --ci --fail-on-empty-test-suite --fail-on-skipped
```

The suite uses POSI memory and opens no windows. It checks the five routed formats, pixels inside and outside a partial update and presentation to a host lending packed or padded RGB888 rows. Remove the disposable copy after testing.

# CI

[tests.yml](../../.github/workflows/tests.yml) runs three jobs: Sequoia, Noble Arm64 and Noble x86. Each runs PHP 8.4, 8.5 and 8.6, NTS and ZTS, through `.github/scripts/cells.sh` on macOS and `.github/scripts/linux-cells.sh` in an `ubuntu:noble` container. Sequoia runs on the runner the variable `RUNNER_MACOS_15` names. Pull requests, and every run while the variable is unset, use GitHub's own. The extensions come from php-io-extensions/tap on macOS and from the php-io-extensions apt repository on Noble. The apt repository carries libyuv 1904, as Ubuntu 24.04's own 1883 is too old; the library version is checked. A skipped test fails its PHP. Every PHP runs even after one fails.

A push to main reuses the latest default-branch push result only when that run succeeded at the exact commit. Pull requests and manual dispatches always run fresh tests. Superseded runs are cancelled by event and ref. Tags do not trigger this workflow.
