---
type: Module
title: YUV pixel conversion
description: How Topside selects the driver and supplies pixel memory for libyuv.
resource: src/Muxing/YUVConverter.php
tags: [yuv, muxing]
status: draft
generated: { by: codex, at: 2026-12-21T21:36:55+00:00 }
---

# Routing

[YUVServiceProvider](../../src/Providers/YUVServiceProvider.php) registers `yuv` with Topside's PixelMuxerManager. The router considers enabled drivers in order and prefers a shorter route. XBGR8888 accepts ABGR8888 pixels because its fourth byte is ignored.

# Buffers and conversion

[YUVConverter](../../src/Muxing/YUVConverter.php) borrows two whole-frame buffers. Each starting address advances by the rectangle's y coordinate times that buffer's pitch, then by x times the bytes per pixel of that format. libyuv receives the rectangle dimensions and both original pitches. Neither pointer is retained.

ARGBToABGR handles the three four-byte targets. For straight alpha, ARGBUnattenuate runs in place on the converted rectangle only. ARGBToRGB24 and ARGBToRGB565 produce packed three-byte and two-byte pixels. The driver reports success only when all native calls return zero.

Topside owns presentation and buffer reuse. A host can supply writable backing memory. When Topside allocates a conversion buffer, its PixelBuffer uses POSI to map the memory.
