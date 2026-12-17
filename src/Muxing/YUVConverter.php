<?php

namespace Jovian\Graphics\YUV\Muxing;

use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Muxing\PixelConverter;
use Surface\Contracts\Muxing\PixelConversion;

/**
 * Converts pixels with libyuv. Its calls are told of the rectangle alone: both addresses are moved to
 * its first pixel.
 */
class YUVConverter implements PixelConverter
{
    public function conversions(): array
    {
        return [
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::ABGR8888_STRAIGHT),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::ABGR8888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::XBGR8888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::RGB888),
            new PixelConversion(PixelFormat::ARGB8888, PixelFormat::RGB565),
        ];
    }

    /**
     * libyuv takes rows of any length, so they lie end to end.
     */
    public function pitch(PixelConversion $conversion, int $width): int
    {
        return $width * $this->bytes($conversion->to);
    }

    /**
     * Straight color is made in the target: the bytes are put in order there, then alpha is divided out
     * of them where they lie, which is the same for either order.
     */
    public function convert(
        PixelConversion $conversion,
        SurfaceGeometry $size,
        PixelMemory $source,
        PixelMemory $target,
        Rect $area,
    ): bool {
        $width = (int) $area->width;
        $height = (int) $area->height;
        $from = $this->addressOf($conversion->from, $source, $area);
        $to = $this->addressOf($conversion->to, $target, $area);

        $status = match ($conversion->to) {
            PixelFormat::ABGR8888_STRAIGHT,
            PixelFormat::ABGR8888,
            PixelFormat::XBGR8888 => ARGBToABGR($from, $source->pitch, $to, $target->pitch, $width, $height),
            PixelFormat::RGB888 => ARGBToRGB24($from, $source->pitch, $to, $target->pitch, $width, $height),
            PixelFormat::RGB565 => ARGBToRGB565($from, $source->pitch, $to, $target->pitch, $width, $height),
            default => -1,
        };

        if ($status === 0 && $conversion->to === PixelFormat::ABGR8888_STRAIGHT) {
            $status = ARGBUnattenuate($to, $target->pitch, $to, $target->pitch, $width, $height);
        }

        return $status === 0;
    }

    /**
     * Nothing is kept between conversions, and libyuv has no state to let go.
     */
    public function release(): void {}

    private function addressOf(PixelFormat $format, PixelMemory $memory, Rect $area): int
    {
        return $memory->address + ((int) $area->y * $memory->pitch) + ((int) $area->x * $this->bytes($format));
    }

    private function bytes(PixelFormat $format): int
    {
        return match ($format) {
            PixelFormat::RGB565 => 2,
            PixelFormat::RGB888 => 3,
            default => 4,
        };
    }
}
