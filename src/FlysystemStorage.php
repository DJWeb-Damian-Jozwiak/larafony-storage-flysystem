<?php

declare(strict_types=1);

namespace Larafony\Storage\Flysystem;

use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemException;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;

/**
 * Flysystem-based storage abstraction for Larafony.
 *
 * Provides a unified API for working with various storage backends:
 * - Local filesystem
 * - Amazon S3
 * - FTP/SFTP
 * - In-memory (for testing)
 * - And many more via Flysystem adapters
 *
 * Example usage:
 * ```php
 * // Local storage
 * $storage = FlysystemStorage::local('/var/www/storage');
 *
 * // Write file
 * $storage->put('uploads/photo.jpg', $imageContent);
 *
 * // Read file
 * $content = $storage->get('uploads/photo.jpg');
 *
 * // Check existence
 * if ($storage->exists('uploads/photo.jpg')) {
 *     $storage->delete('uploads/photo.jpg');
 * }
 * ```
 */
class FlysystemStorage
{
    private Filesystem $filesystem;

    public function __construct(FilesystemAdapter $adapter)
    {
        $this->filesystem = new Filesystem($adapter);
    }

    /**
     * Create storage with local filesystem adapter.
     */
    public static function local(string $rootPath): self
    {
        return new self(new LocalFilesystemAdapter($rootPath));
    }

    /**
     * Create storage with custom adapter.
     */
    public static function withAdapter(FilesystemAdapter $adapter): self
    {
        return new self($adapter);
    }

    /**
     * Get the underlying Flysystem instance.
     */
    public function getFilesystem(): Filesystem
    {
        return $this->filesystem;
    }

    /**
     * Write content to a file.
     *
     * @throws UnableToWriteFile
     */
    public function put(string $path, string $contents): void
    {
        $this->filesystem->write($path, $contents);
    }

    /**
     * Write a stream to a file.
     *
     * @param resource $stream
     *
     * @throws UnableToWriteFile
     */
    public function putStream(string $path, $stream): void
    {
        $this->filesystem->writeStream($path, $stream);
    }

    /**
     * Read file contents.
     *
     * @throws UnableToReadFile
     */
    public function get(string $path): string
    {
        return $this->filesystem->read($path);
    }

    /**
     * Read file as a stream.
     *
     * @return resource
     *
     * @throws UnableToReadFile
     */
    public function getStream(string $path)
    {
        return $this->filesystem->readStream($path);
    }

    /**
     * Check if a file exists.
     */
    public function exists(string $path): bool
    {
        return $this->filesystem->fileExists($path);
    }

    /**
     * Check if a directory exists.
     */
    public function directoryExists(string $path): bool
    {
        return $this->filesystem->directoryExists($path);
    }

    /**
     * Delete a file.
     *
     * @throws FilesystemException
     */
    public function delete(string $path): void
    {
        $this->filesystem->delete($path);
    }

    /**
     * Delete a directory and all its contents.
     *
     * @throws FilesystemException
     */
    public function deleteDirectory(string $path): void
    {
        $this->filesystem->deleteDirectory($path);
    }

    /**
     * Copy a file to a new location.
     *
     * @throws FilesystemException
     */
    public function copy(string $source, string $destination): void
    {
        $this->filesystem->copy($source, $destination);
    }

    /**
     * Move a file to a new location.
     *
     * @throws FilesystemException
     */
    public function move(string $source, string $destination): void
    {
        $this->filesystem->move($source, $destination);
    }

    /**
     * Create a directory.
     *
     * @throws FilesystemException
     */
    public function createDirectory(string $path): void
    {
        $this->filesystem->createDirectory($path);
    }

    /**
     * List contents of a directory.
     *
     * @return array<int, array{path: string, type: string}>
     *
     * @throws FilesystemException
     */
    public function listContents(string $path = '', bool $deep = false): array
    {
        $listing = $this->filesystem->listContents($path, $deep);
        $contents = [];

        foreach ($listing as $item) {
            $contents[] = [
                'path' => $item->path(),
                'type' => $item->isFile() ? 'file' : 'dir',
            ];
        }

        return $contents;
    }

    /**
     * Get file size in bytes.
     *
     * @throws FilesystemException
     */
    public function size(string $path): int
    {
        return $this->filesystem->fileSize($path);
    }

    /**
     * Get last modification timestamp.
     *
     * @throws FilesystemException
     */
    public function lastModified(string $path): int
    {
        return $this->filesystem->lastModified($path);
    }

    /**
     * Get MIME type of a file.
     *
     * @throws FilesystemException
     */
    public function mimeType(string $path): string
    {
        return $this->filesystem->mimeType($path);
    }

    /**
     * Set file visibility (public/private).
     *
     * @param string $visibility 'public' or 'private'
     *
     * @throws FilesystemException
     */
    public function setVisibility(string $path, string $visibility): void
    {
        $this->filesystem->setVisibility($path, $visibility);
    }

    /**
     * Get file visibility.
     *
     * @return string 'public' or 'private'
     *
     * @throws FilesystemException
     */
    public function getVisibility(string $path): string
    {
        return $this->filesystem->visibility($path);
    }

    /**
     * Prepend content to a file.
     *
     * @throws FilesystemException
     */
    public function prepend(string $path, string $contents): void
    {
        $existing = $this->exists($path) ? $this->get($path) : '';
        $this->put($path, $contents . $existing);
    }

    /**
     * Append content to a file.
     *
     * @throws FilesystemException
     */
    public function append(string $path, string $contents): void
    {
        $existing = $this->exists($path) ? $this->get($path) : '';
        $this->put($path, $existing . $contents);
    }
}
