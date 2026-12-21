# Agent guidance — jovian/topside-yuv

1. Read [the index](.okf/index.md) and [converter notes](.okf/architecture/converter.md). Follow Topside's `Surface\Contracts\Muxing\PixelConverter` contract. Discuss contract changes before changing it.
2. Keep the `yuv` driver registered through `PixelMuxerManager`. Topside chooses routes and manages fallback buffers. The converter borrows both buffers for one call and retains neither.
3. Use ext-yuv directly. Keep FFI and sibling Jovian packages out of production, tests and CI. POSI provides test memory and supports Topside's optional buffer allocation.
4. Follow [the testing runbook](.okf/runbooks/testing.md). Check observable pixels against explicit expected values, including unchanged pixels after partial updates. Ignore the unused XBGR byte. Avoid comparisons to other renderers, machine-specific assumptions, synthetic edge cases and performance thresholds.
5. Run in a disposable copy. Keep vendor directories, lock files and scratch files out of this repository.
6. Keep the three Ubuntu jobs for PHP 8.4, 8.5 and 8.6. Build the pinned libyuv revision and verify ext-yuv and ext-posi before Composer. Preserve branch-only pushes, exact-commit reuse on main, superseded-run cancellation and full manual runs.
7. Keep the README, knowledge notes, timestamps and log current with behaviour changes. Update SECURITY.md when native memory access or ownership changes.
