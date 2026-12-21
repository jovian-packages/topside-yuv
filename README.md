# jovian/topside-yuv

Convert a [Venusian Topside](https://github.com/VenusianPHP/topside) painter's premultiplied `ARGB8888` frame into the pixel format a display expects. The `yuv` muxing driver uses libyuv to update the full frame or just the rectangle that changed. Applications keep calling `present()` as usual.

## Requirements

- Topside 0.12. No sibling Jovian packages are required.
- Little-endian Linux or macOS with PHP `~8.4.27 || ^8.5.12`, including PHP 8.6.
- [ext-yuv](https://github.com/php-io-extensions/yuv) `^0.12.0` with [libyuv](https://chromium.googlesource.com/libyuv/libyuv) 1904 or newer.
- [ext-posi](https://github.com/php-io-extensions/posi) 0.12 for tests and for Topside to allocate a conversion buffer when a surface supplies no usable target.

## Install

Choose a native package matching the PHP version and thread mode that runs your application. The examples use PHP 8.4 NTS and include POSI for buffer allocation.

| Platform | Command |
|---|---|
| macOS with [Homebrew](https://github.com/php-io-extensions/homebrew-tap) | `brew install php-io-extensions/tap/php8.4-yuv php-io-extensions/tap/php8.4-posi` |
| Debian or Ubuntu with the [APT repository](https://github.com/php-io-extensions/apt) configured | `sudo apt install php8.4-yuv php8.4-posi` |

Verify both modules in the PHP that runs your application.

```bash
php --ri yuv
php --ri posi
```

Once the 0.12 release is available on Packagist, install the driver in your Topside project.

```bash
composer require jovian/topside-yuv:^0.12.0
```

## Config

Venusian discovers [YUVServiceProvider](src/Providers/YUVServiceProvider.php) through Composer. Enable its driver in the application's environment.

```dotenv
PIXEL_MUXERS=yuv
```

Topside prefers the shortest conversion route and uses driver order to break ties. For example, to select YUV explicitly for an RGB565 panel, keep `yuv` in the driver list and set this entry in `config/muxing.php`.

```php
'routes' => [
    'ARGB8888:RGB565' => 'yuv',
],
```

## Use

With the muxing provider registered and `PIXEL_MUXERS=yuv`, a surface can present an ARGB8888 frame on an RGB565 panel. In a running Topside application, pass the attached surface and the painter that just finished the frame.

```php
use Surface\Contracts\Drawing\DrawingSurface;
use Surface\Contracts\Painting\PaintsMemory;

function presentFrame(DrawingSurface $surface, PaintsMemory $painter): void
{
    if (!$surface->present($painter)) {
        throw new RuntimeException('The frame could not be presented.');
    }
}
```

Topside selects the conversion from the painter and surface formats. It converts the first frame in full and can reuse the target for subsequent updates. The host receives the converted pixels and their row pitch through `showPixels()`.

## Conversions

| Target | Bytes per pixel | Little-endian layout |
|---|---:|---|
| `ABGR8888_STRAIGHT` | 4 | Straight red, green, blue, alpha |
| `ABGR8888` | 4 | Premultiplied red, green, blue, alpha |
| `XBGR8888` | 4 | Red, green, blue, unused |
| `RGB888` | 3 | Blue, green, red |
| `RGB565` | 2 | Packed red, green and blue with 5, 6 and 5 bits respectively, low byte first |

Choose `ABGR8888_STRAIGHT` for a host that multiplies colour by alpha itself. The driver reorders the channels in the target and divides out alpha there. Half-transparent white stays white with half alpha. With `ABGR8888` the same pixel stores half intensity in each colour channel.

Targets without alpha keep the premultiplied colours. Transparent black stays black and half-transparent white becomes grey. The converter requests tightly packed rows and honours the pitch of a borrowed target. For example, six RGB888 pixels occupy 18 bytes and can also be written directly into a 20-byte row.

## Testing

In a disposable checkout with both extensions loaded, run

```bash
composer install
php -d memory_limit=128M vendor/bin/pest --ci --fail-on-empty-test-suite --fail-on-skipped
```

The [suite](tests/Unit/YUVConverterTest.php) checks routing, full frames and partial updates for all five formats using native memory. It also presents RGB888 frames to a memory-backed host with packed and padded rows. No window opens.

See [SECURITY.md](SECURITY.md) for private reporting and [LICENSE](LICENSE) for the MIT license.
