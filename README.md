# Larafony Flysystem Bridge

This package provides integration between Larafony Framework and [Flysystem](https://flysystem.thephpleague.com/) - a filesystem abstraction library.

## Installation

```bash
composer require larafony/storage-flysystem
```

### Optional adapters

```bash
# Amazon S3
composer require league/flysystem-aws-s3-v3

# FTP
composer require league/flysystem-ftp

# SFTP
composer require league/flysystem-sftp-v3

# In-memory (for testing)
composer require league/flysystem-memory
```

## Configuration

Create `config/filesystems.php`:

```php
return [
    'default' => 'local',

    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'prefix' => '',
        ],

        'ftp' => [
            'driver' => 'ftp',
            'host' => env('FTP_HOST'),
            'username' => env('FTP_USERNAME'),
            'password' => env('FTP_PASSWORD'),
            'port' => 21,
            'root' => '/',
            'passive' => true,
            'ssl' => false,
        ],

        'sftp' => [
            'driver' => 'sftp',
            'host' => env('SFTP_HOST'),
            'username' => env('SFTP_USERNAME'),
            'password' => env('SFTP_PASSWORD'),
            'privateKey' => env('SFTP_PRIVATE_KEY'),
            'port' => 22,
            'root' => '/',
        ],
    ],
];
```

## Usage

Register the service provider:

```php
use Larafony\Storage\Flysystem\ServiceProviders\FlysystemServiceProvider;

$app->withServiceProviders([
    FlysystemServiceProvider::class
]);
```

### Basic operations

```php
use Larafony\Storage\Flysystem\FlysystemStorage;
use Larafony\Framework\Web\Application;
use Larafony\Framework\Web\Controller;
use Larafony\Framework\Routing\Advanced\Attributes\Route;
use Larafony\Framework\Http\Factories\ResponseFactory;
use Psr\Http\Message\ServerRequestInterface;

final class UploadController extends Controller
{
    #[Route('/upload', methods: ['POST'])]
    public function upload(
        FlysystemStorage $storage,
        ServerRequestInterface $request
    ): \Psr\Http\Message\ResponseInterface {
        $files = $request->getUploadedFiles();
        $file = $files['photo'];

        // Write file
        $storage->put('uploads/' . $file->getClientFilename(), $file->getStream()->getContents());

        // Check existence
        if ($storage->exists('uploads/' . $file->getClientFilename())) {
            return ResponseFactory::createJsonResponse(['uploaded' => true]);
        }

        return ResponseFactory::createJsonResponse(['error' => 'Upload failed'], 500);
    }

    #[Route('/files/{filename}')]
    public function download(FlysystemStorage $storage, string $filename): \Psr\Http\Message\ResponseInterface
    {
        $content = $storage->get('uploads/' . $filename);

        return ResponseFactory::createResponse($content, 200, [
            'Content-Type' => $storage->mimeType('uploads/' . $filename)
        ]);
    }
}
```

### Working with directories

```php
// Create directory
$storage->createDirectory('uploads/images');

// Check directory exists
$storage->directoryExists('uploads/images');

// Delete directory (and contents)
$storage->deleteDirectory('uploads/images');

// List contents
$files = $storage->listContents('uploads');
foreach ($files as $file) {
    echo $file['path'] . ' - ' . $file['type'] . "\n";
}
```

### File metadata

```php
$size = $storage->size('document.pdf');           // bytes
$modified = $storage->lastModified('document.pdf'); // timestamp
$mime = $storage->mimeType('document.pdf');        // e.g., 'application/pdf'
```

### Multiple disks

```php
use Larafony\Storage\Flysystem\FlysystemFactory;

$factory = $container->get(FlysystemFactory::class);

// Get specific disk
$local = $factory->disk('local');
$s3 = $factory->disk('s3');

// Upload to S3
$s3->put('backups/database.sql', $dumpContent);

// Copy from local to S3
$content = $local->get('exports/report.pdf');
$s3->put('reports/report.pdf', $content);
```

### Streams (for large files)

```php
// Write from stream
$stream = fopen('/path/to/large-file.zip', 'r');
$storage->putStream('uploads/large-file.zip', $stream);
fclose($stream);

// Read as stream
$stream = $storage->getStream('uploads/large-file.zip');
// Process stream...
fclose($stream);
```

## Features

- **Unified API** - Same interface for local, S3, FTP, SFTP, and more
- **Multiple disks** - Configure different storage backends
- **Lazy loading** - Adapters created only when needed
- **Stream support** - Efficient handling of large files
- **Full Flysystem access** - `getFilesystem()` for advanced operations

## Learn How It's Built - From Scratch

Interested in **how Larafony is built step by step?**

Check out my full PHP 8.5 course, where I explain everything from architecture to implementation - no magic, just clean code.

Get it now at [masterphp.eu](https://masterphp.eu)

## License

MIT License. Larafony-storage-flysystem is open-sourced software licensed under the [MIT license](https://opensource.org/license/MIT).
