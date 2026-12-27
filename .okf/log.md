# Log

## 2026-12-26

* **0.12.1**: CI has three jobs, Sequoia, Noble Arm64 and Noble x86, each with all six PHPs. The extensions come from brew and apt. The suite passed on all six PHPs on a Mac; the Noble jobs have not run yet. [testing](runbooks/testing.md)

## 2026-12-21

* **0.12.0** added three Ubuntu jobs with pinned libyuv, YUV and POSI. Strengthened the partial update fixture and checked presentation to packed and padded RGB888 host buffers. Local macOS NTS runs passed seven cases and 79 assertions each on PHP 8.4.29, 8.5.14 and 8.6.1. See [testing](runbooks/testing.md).
