<?php

declare(strict_types=1);

namespace DaggerModule;

use Dagger\Directory;
use Dagger\File;
use function Dagger\dag;

class Zip
{
    private const ALPINE_IMAGE = 'alpine:latest';
    private const ARCHIVE_PATH = '/tmp/archive';
    private const EXTRACTION_DIR = '/tmp/extracted';

    private const STRIPPED_DIR = '/tmp/stripped';

    public function __construct(private File $file)
    {
    }

    /**
     * @param bool $gzip Decompress a gzip-compressed archive (-z)
     * @param bool $bzip2 Decompress a bzip2-compressed archive (-j)
     * @param bool $xz Decompress an xz-compressed archive (-J)
     * @param int|null $stripComponents Number of leading components to strip from file names on extraction (--strip-components=N)
     */
    public function extract(
        ?int $stripComponents = null
    ): Directory {

        if ($stripComponents !== null && $stripComponents < 0) {
            throw new \InvalidArgumentException('$stripComponents must not be negative');
        }

        $command = ['unzip', '-q', self::ARCHIVE_PATH, '-d', self::EXTRACTION_DIR];

        $container = dag()
            ->container()
            ->from(self::ALPINE_IMAGE)
            ->withExec(['apk', 'add', '--no-cache', 'tar'])
            ->withFile(self::ARCHIVE_PATH, $this->file)
            ->withExec(['mkdir', '-p', self::EXTRACTION_DIR])
            ->withExec($command);

        if ($stripComponents === null) {
            return $container->directory(self::EXTRACTION_DIR);
        }

        $depth = (string) ($stripComponents + 1);

        $container = $container->withExec(['mkdir', '-p', self::STRIPPED_DIR])
            ->withExec([
                'find',
                self::EXTRACTION_DIR,
                '-mindepth',
                $depth,
                '-maxdepth',
                $depth,
                '-exec',
                'mv',
                '-t',
                self::STRIPPED_DIR,
                '{}',
                '+',
            ]);

        return $container->directory(self::STRIPPED_DIR);
    }
}