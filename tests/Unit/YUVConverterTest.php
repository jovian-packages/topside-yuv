<?php

use Surface\Muxing\Muxing;
use Voyager\Config\Repository;
use Surface\Drawing\PixelSurface;
use Voyager\Core\RenderedInstance;
use Surface\Muxing\PixelMuxingRouter;
use Surface\Muxing\MuxingServiceProvider;
use Surface\Contracts\Drawing\PixelFormat;
use Surface\Contracts\Drawing\PixelMemory;
use Surface\Contracts\Drawing\SurfaceHost;
use Surface\Contracts\Drawing\Commands\Rect;
use Surface\Contracts\Painting\PaintsMemory;
use Surface\Contracts\Drawing\DrawingSurface;
use Surface\Contracts\Drawing\SurfaceBacking;
use Surface\Contracts\Drawing\SurfaceGeometry;
use Jovian\Graphics\YUV\Providers\YUVServiceProvider;

beforeEach(function () {
    $app = new RenderedInstance(dirname(__DIR__, 2));
    $app->registerInstance('config', new Repository(['muxing' => ['drivers' => ['yuv'], 'routes' => []]]));
    (new MuxingServiceProvider($app))->register();
    (new YUVServiceProvider($app))->register();

    $this->router = $app->get(PixelMuxingRouter::class);
});

afterEach(function () {
    Muxing::close();
});

it('converts a painted frame whole, then only the rectangle the next frame changed', function (PixelFormat $format, int $bytes, array $expected, string $white) {
    $route = $this->router->route(PixelFormat::ARGB8888, $format);

    expect($route?->steps)->toHaveCount(1)
        ->and($route->steps[0]->driver)->toBe('yuv');

    $converter = $route->steps[0]->converter;
    $conversion = $route->steps[0]->conversion;
    $size = new SurfaceGeometry(6, 4, 1.0, $format);
    $pitch = $converter->pitch($conversion, $size->width);
    expect($pitch)->toBe($size->width * $bytes);

    $source = new PixelMemory(posi_mem_alloc(6 * 4 * 4), 6 * 4);
    $target = new PixelMemory(posi_mem_alloc($pitch * 4), $pitch);

    try {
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

        // Distinct source pixels expose an incorrect read origin, even when the destination is correct.
        $middle = pack('V*', 0, 0, 0xFFFFFFFF, 0xFFFFFFFF, 0, 0);
        $outer = str_repeat("\x00", $source->pitch);
        posi_mem_write($source->address, $outer.$middle.$middle.$outer);

        expect($converter->convert($conversion, $size, $source, $target, new Rect(2.0, 1.0, 2.0, 2.0)))->toBeTrue();

        $changed = array_replace($expected, [2 => $white, 3 => $white]);

        expect($row(0))->toBe($expected)
            ->and($row(1))->toBe($changed)
            ->and($row(2))->toBe($changed)
            ->and($row(3))->toBe($expected);
    } finally {
        posi_mem_free($target->address);
        posi_mem_free($source->address);
    }
})->with([
    'ABGR8888_STRAIGHT' => [PixelFormat::ABGR8888_STRAIGHT, 4, ['ff0000ff', '00ff00ff', '0000ffff', 'ffffff80', '336699ff', '00000000'], 'ffffffff'],
    'ABGR8888' => [PixelFormat::ABGR8888, 4, ['ff0000ff', '00ff00ff', '0000ffff', '80808080', '336699ff', '00000000'], 'ffffffff'],
    'XBGR8888' => [PixelFormat::XBGR8888, 4, ['ff0000', '00ff00', '0000ff', '808080', '336699', '000000'], 'ffffff'],
    'RGB888' => [PixelFormat::RGB888, 3, ['0000ff', '00ff00', 'ff0000', '808080', '996633', '000000'], 'ffffff'],
    'RGB565' => [PixelFormat::RGB565, 2, ['00f8', 'e007', '1f00', '1084', '3333', '0000'], 'ffff'],
]);

it('presents RGB888 directly into packed or padded host rows', function (int $pitch) {
    $surface = new PixelSurface();
    $host = $this->createStub(SurfaceHost::class);
    $painter = $this->createStub(PaintsMemory::class);
    $source = new PixelMemory(posi_mem_alloc(48), 24);
    $lent = new PixelMemory(posi_mem_alloc(2 * $pitch), $pitch);

    try {
        // Two different rows make a missing pitch adjustment visible on the display.
        posi_mem_write($source->address, str_repeat(pack('V', 0xFFFF0000), 6).str_repeat(pack('V', 0xFF0000FF), 6));
        $painter->method('geometry')->willReturn(new SurfaceGeometry(6, 2, format: PixelFormat::ARGB8888));
        $painter->method('memory')->willReturn($source);
        $painter->method('repainted')->willReturn([]);

        $host->method('showPixels')->willReturnCallback(function (DrawingSurface $surface, PixelMemory $pixels) use ($lent) {
            expect($pixels->address)->toBe($lent->address)
                ->and($pixels->pitch)->toBe($lent->pitch);

            return true;
        });

        $geometry = new SurfaceGeometry(6, 2, format: PixelFormat::RGB888);
        expect($surface->claim($host))->toBeTrue()
            ->and($surface->attach($host, $geometry, new SurfaceBacking(memory: $lent)))->toBeTrue()
            ->and($surface->present($painter))->toBeTrue()
            ->and(bin2hex(posi_mem_read($lent->address, 18)))->toBe(str_repeat('0000ff', 6))
            ->and(bin2hex(posi_mem_read($lent->address, 18, $pitch)))->toBe(str_repeat('ff0000', 6));
    } finally {
        $surface->detach($host);
        $surface->release($host);
        posi_mem_free($lent->address);
        posi_mem_free($source->address);
    }
})->with([
    'padded host rows' => 20,
    'packed host rows' => 18,
]);
