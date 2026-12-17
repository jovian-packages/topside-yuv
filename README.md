# jovian/topside-yuv

[libyuv](https://chromium.googlesource.com/libyuv/libyuv) for Venusian Topside: a pixel muxing driver. It converts a painted frame to the pixel format its surface is shown in.

## Requirements

- Linux or macOS on a little-endian machine, PHP 8.4.27+ or 8.5.12+
- ext-yuv 0.11, with libyuv 1904 or newer

## Install

```bash
composer require jovian/topside-yuv
```

Name the driver in `config/muxing.php`, or in the environment:

```
PIXEL_MUXERS=yuv
```

Presenting code does not change. `present()` converts a frame when the surface's format is not the painter's.

## Conversions

From premultiplied `ARGB8888`, which every painter paints:

| To | Bytes a pixel |
|---|---|
| `ABGR8888_STRAIGHT` | 4 |
| `ABGR8888` | 4 |
| `XBGR8888` | 4 |
| `RGB888` | 3 |
| `RGB565` | 2 |

- `ABGR8888_STRAIGHT` has alpha divided out of its colors, for a surface that multiplies them itself.
- A target without alpha gets the colors as they were painted, so a clear part of the frame comes out black.

## License

MIT. See [LICENSE](LICENSE).
