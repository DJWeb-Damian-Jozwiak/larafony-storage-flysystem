<?php

declare(strict_types=1);

namespace Larafony\Storage\Flysystem;

use League\Flysystem\FilesystemAdapter;
use League\Flysystem\Local\LocalFilesystemAdapter;

/**
 * Factory for creating Flysystem storage instances from configuration.
 *
 * Supports multiple disk configurations, allowing different storage backends
 * for different purposes (uploads, cache, backups, etc.).
 *
 * Example configuration (config/filesystems.php):
 * ```php
 * return [
 *     'default' => 'local',
 *     'disks' => [
 *         'local' => [
 *             'driver' => 'local',
 *             'root' => '/var/www/storage',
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
class FlysystemFactory
{
    /**
     * @var array<string, FlysystemStorage>
     */
    private array $disks = [];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config = [],
    ) {
    }

    /**
     * Get a storage disk by name.
     */
    public function disk(?string $name = null): FlysystemStorage
    {
        $name ??= $this->getDefaultDisk();

        if (! isset($this->disks[$name])) {
            $this->disks[$name] = $this->createDisk($name);
        }

        return $this->disks[$name];
    }

    /**
     * Get the default disk name.
     */
    public function getDefaultDisk(): string
    {
        return $this->config['default'] ?? 'local';
    }

    /**
     * Create a storage disk from configuration.
     */
    private function createDisk(string $name): FlysystemStorage
    {
        $diskConfig = $this->config['disks'][$name] ?? null;

        if ($diskConfig === null) {
            throw new \InvalidArgumentException("Disk [{$name}] is not configured.");
        }

        $adapter = $this->createAdapter($diskConfig);

        return FlysystemStorage::withAdapter($adapter);
    }

    /**
     * Create a Flysystem adapter from configuration.
     *
     * @param array<string, mixed> $config
     */
    private function createAdapter(array $config): FilesystemAdapter
    {
        $driver = $config['driver'] ?? 'local';

        return match ($driver) {
            'local' => $this->createLocalAdapter($config),
            's3' => $this->createS3Adapter($config),
            'ftp' => $this->createFtpAdapter($config),
            'sftp' => $this->createSftpAdapter($config),
            default => throw new \InvalidArgumentException("Unsupported driver [{$driver}]."),
        };
    }

    /**
     * Create local filesystem adapter.
     *
     * @param array<string, mixed> $config
     */
    private function createLocalAdapter(array $config): LocalFilesystemAdapter
    {
        return new LocalFilesystemAdapter(
            $config['root'] ?? '/tmp',
        );
    }

    /**
     * Create S3 adapter.
     *
     * Requires: composer require league/flysystem-aws-s3-v3
     *
     * @param array<string, mixed> $config
     */
    private function createS3Adapter(array $config): FilesystemAdapter
    {
        if (! class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            throw new \RuntimeException(
                'S3 adapter requires league/flysystem-aws-s3-v3. ' .
                'Install it via: composer require league/flysystem-aws-s3-v3'
            );
        }

        /** @phpstan-ignore class.notFound */
        $client = new \Aws\S3\S3Client([
            'credentials' => [
                'key' => $config['key'],
                'secret' => $config['secret'],
            ],
            'region' => $config['region'],
            'version' => 'latest',
        ]);

        /** @phpstan-ignore return.type */
        return new \League\Flysystem\AwsS3V3\AwsS3V3Adapter(
            $client,
            $config['bucket'],
            $config['prefix'] ?? '',
        );
    }

    /**
     * Create FTP adapter.
     *
     * Requires: composer require league/flysystem-ftp
     *
     * @param array<string, mixed> $config
     */
    private function createFtpAdapter(array $config): FilesystemAdapter
    {
        if (! class_exists(\League\Flysystem\Ftp\FtpAdapter::class)) {
            throw new \RuntimeException(
                'FTP adapter requires league/flysystem-ftp. ' .
                'Install it via: composer require league/flysystem-ftp'
            );
        }

        /** @phpstan-ignore class.notFound */
        $options = \League\Flysystem\Ftp\FtpConnectionOptions::fromArray([
            'host' => $config['host'],
            'username' => $config['username'],
            'password' => $config['password'],
            'port' => $config['port'] ?? 21,
            'root' => $config['root'] ?? '/',
            'passive' => $config['passive'] ?? true,
            'ssl' => $config['ssl'] ?? false,
        ]);

        /** @phpstan-ignore return.type */
        return new \League\Flysystem\Ftp\FtpAdapter($options);
    }

    /**
     * Create SFTP adapter.
     *
     * Requires: composer require league/flysystem-sftp-v3
     *
     * @param array<string, mixed> $config
     */
    private function createSftpAdapter(array $config): FilesystemAdapter
    {
        if (! class_exists(\League\Flysystem\PhpseclibV3\SftpAdapter::class)) {
            throw new \RuntimeException(
                'SFTP adapter requires league/flysystem-sftp-v3. ' .
                'Install it via: composer require league/flysystem-sftp-v3'
            );
        }

        /** @phpstan-ignore class.notFound */
        $provider = new \League\Flysystem\PhpseclibV3\SftpConnectionProvider(
            $config['host'],
            $config['username'],
            $config['password'] ?? null,
            $config['privateKey'] ?? null,
            $config['passphrase'] ?? null,
            $config['port'] ?? 22,
        );

        /** @phpstan-ignore return.type */
        return new \League\Flysystem\PhpseclibV3\SftpAdapter(
            $provider,
            $config['root'] ?? '/',
        );
    }
}
