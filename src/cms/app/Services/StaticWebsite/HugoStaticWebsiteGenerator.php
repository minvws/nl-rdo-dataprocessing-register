<?php

declare(strict_types=1);

namespace App\Services\StaticWebsite;

use App\Events\StaticWebsite\AfterBuildEvent;
use App\Facades\AdminLog;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Support\Facades\Process;
use Psr\Log\LoggerInterface;

use function sprintf;

class HugoStaticWebsiteGenerator implements StaticWebsiteGenerator
{
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly LoggerInterface $logger,
        private readonly string $baseUrl,
        private readonly string $hugoContentFolder,
        private readonly string $hugoProjectPath,
        private readonly string $staticWebsiteFolder,
    ) {
    }

    /**
     * @throws BuildException
     */
    public function generate(): void
    {
        $sourcePath = $this->filesystem->path($this->hugoContentFolder);
        $destinationPath = $this->filesystem->path($this->staticWebsiteFolder);

        AdminLog::log('Generating static website files', [
            'baseUrl' => $this->baseUrl,
            'hugoProjectPath' => $this->hugoProjectPath,
            'sourcePath' => $sourcePath,
            'destinationPath' => $destinationPath,
        ]);

        try {
            $this->generateStaticWebsite($sourcePath, $destinationPath);
        } catch (ProcessFailedException $processFailedException) {
            $message = sprintf('build process failed: %s', $processFailedException->getMessage());
            $this->logger->error($message, ['output' => $processFailedException->result->output()]);

            throw new BuildException($message, $processFailedException->getCode(), $processFailedException);
        }

        $this->generateSearchIndex($destinationPath);

        AfterBuildEvent::dispatch();
    }

    private function generateStaticWebsite(string $sourcePath, string $destinationPath): void
    {
        $hugoCommand = sprintf('hugo -c %s -d %s -b %s --cleanDestinationDir', $sourcePath, $destinationPath, $this->baseUrl);

        $result = Process::path($this->hugoProjectPath)
            ->run($hugoCommand)
            ->throw();

        $this->logger->debug('Generating static website files: Success!', [
            'output' => $result->output(),
        ]);
    }

    private function generateSearchIndex(string $destinationPath): void
    {
        try {
            $result = Process::run(sprintf('pagefind --site %s', $destinationPath))
                ->throw();
        } catch (ProcessFailedException $processFailedException) {
            $this->logger->warning('Generating search index failed, publishing without search', [
                'message' => $processFailedException->getMessage(),
                'output' => $processFailedException->result->output(),
            ]);

            return;
        }

        $this->logger->debug('Generating search index: Success!', [
            'output' => $result->output(),
        ]);
    }
}
