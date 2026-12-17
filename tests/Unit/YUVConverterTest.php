<?php

use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;
use Surface\Muxing\PixelMuxingRouter;
use Surface\Muxing\MuxingServiceProvider;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Surface\Contracts\Drawing\Commands\Rect;
use Jovian\Graphics\YUV\Providers\YUVServiceProvider;

/*
 * No window is opened: the painted frame and the converted one are memory from ext-posi.
 */

it('converts a painted frame whole, then only the rectangle the next frame changed', function (PixelFormat $format, int $bytes, array $expected, string $white) {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['muxing' => ['drivers' => ['yuv'], 'routes' => []]]));
    (new MuxingServiceProvider($app))->register();
    (new YUVServiceProvider($app))->register();

    $route = $app->get(PixelMuxingRouter::class)->route(PixelFormat::ARGB8888, $format);

    expect($route?->steps)->toHaveCount(1)
        ->and($route->steps[0]->driver)->toBe('yuv');

    ['converter' => $converter, 'conversion' => $conversion] = get_object_vars($route->steps[0]);
    $size = new SurfaceGeometry(6, 4, 1.0, $format);
    $pitch = $converter->pitch($conversion, $size->width);
    $source = new PixelMemory(posi_mem_alloc(6 * 4 * 4), 6 * 4);
    $target = new PixelMemory(posi_mem_alloc($pitch * 4), $pitch);

    // The colors are compared; a byte the format leaves unused may hold anything.
    $row = fn (int $y): array => array_map(
        fn (string $pixel) => bin2hex($format === PixelFormat::XBGR8888 ? substr($pixel, 0, 3) : $pixel),
        str_split(posi_mem_read($target->address, 6 * $bytes, $y * $pitch), $bytes),
    );

    // Red, green, blue, white at half alpha, a mixed color and clear, as premultiplied ARGB8888 words.
    $frame = pack('V*', 0xFFFF0000, 0xFF00FF00, 0xFF0000FF, 0x80808080, 0xFF336699, 0x00000000);
    posi_mem_write($source->address, str_repeat($frame, 4));

    expect($converter->convert($conversion, $size, $source, $target, new Rect(0.0, 0.0, 6.0, 4.0)))->toBeTrue();

    foreach (range(0, 3) as $y) {
        expect($row($y))->toBe($expected);
    }

    // The next frame is all white, and says only two columns of two rows changed.
    posi_mem_write($source->address, str_repeat("\xFF", 6 * 4 * 4));

    expect($converter->convert($conversion, $size, $source, $target, new Rect(2.0, 1.0, 2.0, 2.0)))->toBeTrue();

    $changed = array_replace($expected, [2 => $white, 3 => $white]);

    expect($row(0))->toBe($expected)
        ->and($row(1))->toBe($changed)
        ->and($row(2))->toBe($changed)
        ->and($row(3))->toBe($expected);

    $converter->release();
    posi_mem_free($source->address);
    posi_mem_free($target->address);
})->with([
    'ABGR8888_STRAIGHT' => [PixelFormat::ABGR8888_STRAIGHT, 4, ['ff0000ff', '00ff00ff', '0000ffff', 'ffffff80', '336699ff', '00000000'], 'ffffffff'],
    'ABGR8888' => [PixelFormat::ABGR8888, 4, ['ff0000ff', '00ff00ff', '0000ffff', '80808080', '336699ff', '00000000'], 'ffffffff'],
    'XBGR8888' => [PixelFormat::XBGR8888, 4, ['ff0000', '00ff00', '0000ff', '808080', '336699', '000000'], 'ffffff'],
    'RGB888' => [PixelFormat::RGB888, 3, ['0000ff', '00ff00', 'ff0000', '808080', '996633', '000000'], 'ffffff'],
    'RGB565' => [PixelFormat::RGB565, 2, ['00f8', 'e007', '1f00', '1084', '3333', '0000'], 'ffff'],
]);
