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

[tests.yml](../../.github/workflows/tests.yml) runs PHP 8.4, 8.5 and 8.6 on Ubuntu 24.04. Its system libyuv 1883 is below the extension's minimum of 1904. Build revision 1993 from the same commit as the native extension workflow, configure YUV with `--with-yuv` and POSI with `--enable-posi`. Verify both 0.12.x modules and the library version before installing Composer dependencies.

The three jobs check the exact commit on pushes to main. They skip setup and tests only after confirming the latest default-branch push run for that commit succeeded. Unknown results run fresh tests. Pull requests and manual dispatches run all three versions. Tags skip this workflow.
