<?php

declare(strict_types=1);

namespace Larafony\Storage\Flysystem\ServiceProviders;

use Larafony\Framework\Config\Contracts\ConfigContract;
use Larafony\Framework\Container\Contracts\ContainerContract;
use Larafony\Framework\Container\ServiceProvider;
use Larafony\Storage\Flysystem\FlysystemFactory;
use Larafony\Storage\Flysystem\FlysystemStorage;

/**
 * Service provider for Flysystem integration.
 *
 * Registers FlysystemFactory and FlysystemStorage in the container,
 * providing a unified API for filesystem operations across different backends.
 *
 * Configuration in config/filesystems.php:
 * ```php
 * return [
 *     'default' => 'local',
 *     'disks' => [
 *         'local' => [
 *             'driver' => 'local',
 *             'root' => storage_path('app'),
 *         ],
 *         'public' => [
 *             'driver' => 'local',
 *             'root' => storage_path('app/public'),
 *         ],
 *         's3' => [
 *             'driver' => 's3',
 *             'key' => env('AWS_ACCESS_KEY_ID'),
 *             'secret' => env('AWS_SECRET_ACCESS_KEY'),
 *             'region' => env('AWS_DEFAULT_REGION'),
 *             'bucket' => env('AWS_BUCKET'),
 *         ],
 *     ],
 * ];
 * ```
 */
class FlysystemServiceProvider extends ServiceProvider
{
    /**
     * @return array<int|string, class-string>
     */
    public function providers(): array
    {
        return [
            FlysystemFactory::class => FlysystemFactory::class,
            FlysystemStorage::class => FlysystemStorage::class,
        ];
    }

    public function register(ContainerContract $container): self
    {
        $config = $container->get(ConfigContract::class);
        $filesystemConfig = $config->get('filesystems', []);

        $factory = new FlysystemFactory($filesystemConfig);

        $container->set(FlysystemFactory::class, $factory);
        $container->set(FlysystemStorage::class, $factory->disk());

        return $this;
    }
}
