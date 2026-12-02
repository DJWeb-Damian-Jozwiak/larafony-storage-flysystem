<?php

declare(strict_types=1);

namespace Larafony\Storage\Flysystem\Tests;

use Larafony\Storage\Flysystem\FlysystemStorage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FlysystemStorageTest extends TestCase
{
    private string $tempDir;
    private FlysystemStorage $storage;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/flysystem_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);
        $this->storage = FlysystemStorage::local($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $files = scandir($dir);
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }

    #[Test]
    public function itWritesAndReadsFile(): void
    {
        $this->storage->put('test.txt', 'Hello, World!');

        $this->assertTrue($this->storage->exists('test.txt'));
        $this->assertSame('Hello, World!', $this->storage->get('test.txt'));
    }

    #[Test]
    public function itDeletesFile(): void
    {
        $this->storage->put('to-delete.txt', 'content');
        $this->assertTrue($this->storage->exists('to-delete.txt'));

        $this->storage->delete('to-delete.txt');
        $this->assertFalse($this->storage->exists('to-delete.txt'));
    }

    #[Test]
    public function itCopiesFile(): void
    {
        $this->storage->put('original.txt', 'original content');

        $this->storage->copy('original.txt', 'copied.txt');

        $this->assertTrue($this->storage->exists('original.txt'));
        $this->assertTrue($this->storage->exists('copied.txt'));
        $this->assertSame('original content', $this->storage->get('copied.txt'));
    }

    #[Test]
    public function itMovesFile(): void
    {
        $this->storage->put('to-move.txt', 'moving content');

        $this->storage->move('to-move.txt', 'moved.txt');

        $this->assertFalse($this->storage->exists('to-move.txt'));
        $this->assertTrue($this->storage->exists('moved.txt'));
        $this->assertSame('moving content', $this->storage->get('moved.txt'));
    }

    #[Test]
    public function itCreatesDirectory(): void
    {
        $this->storage->createDirectory('subdir');

        $this->assertTrue($this->storage->directoryExists('subdir'));
    }

    #[Test]
    public function itDeletesDirectory(): void
    {
        $this->storage->createDirectory('to-delete-dir');
        $this->storage->put('to-delete-dir/file.txt', 'content');

        $this->storage->deleteDirectory('to-delete-dir');

        $this->assertFalse($this->storage->directoryExists('to-delete-dir'));
    }

    #[Test]
    public function itListsContents(): void
    {
        $this->storage->put('file1.txt', 'content1');
        $this->storage->put('file2.txt', 'content2');
        $this->storage->createDirectory('subdir');

        $contents = $this->storage->listContents();

        $this->assertCount(3, $contents);

        $paths = array_column($contents, 'path');
        $this->assertContains('file1.txt', $paths);
        $this->assertContains('file2.txt', $paths);
        $this->assertContains('subdir', $paths);
    }

    #[Test]
    public function itGetsFileSize(): void
    {
        $content = 'Hello, World!';
        $this->storage->put('sized.txt', $content);

        $size = $this->storage->size('sized.txt');

        $this->assertSame(strlen($content), $size);
    }

    #[Test]
    public function itGetsLastModified(): void
    {
        $this->storage->put('modified.txt', 'content');

        $lastModified = $this->storage->lastModified('modified.txt');

        $this->assertGreaterThan(0, $lastModified);
        $this->assertLessThanOrEqual(time(), $lastModified);
    }

    #[Test]
    public function itAppendToFile(): void
    {
        $this->storage->put('append.txt', 'Hello');
        $this->storage->append('append.txt', ', World!');

        $this->assertSame('Hello, World!', $this->storage->get('append.txt'));
    }

    #[Test]
    public function itPrependToFile(): void
    {
        $this->storage->put('prepend.txt', 'World!');
        $this->storage->prepend('prepend.txt', 'Hello, ');

        $this->assertSame('Hello, World!', $this->storage->get('prepend.txt'));
    }

    #[Test]
    public function itAppendsToNonExistentFile(): void
    {
        $this->storage->append('new-append.txt', 'content');

        $this->assertTrue($this->storage->exists('new-append.txt'));
        $this->assertSame('content', $this->storage->get('new-append.txt'));
    }
}
