<?php

namespace Jovian\Graphics\YUV\Providers;

use Surface\Muxing\PixelMuxerManager;
use Voyager\NutsAndBolts\ServiceProvider;
use Jovian\Graphics\YUV\Muxing\YUVConverter;

class YUVServiceProvider extends ServiceProvider
{
    /**
     * Adds this library's driver to topside's manager, for config.muxing.drivers to name.
     */
    public function register(): void
    {
        $this->callAfterResolving(
            PixelMuxerManager::class,
            fn(PixelMuxerManager $muxers) => $muxers->extend('yuv', fn() => new YUVConverter()),
        );
    }
}
