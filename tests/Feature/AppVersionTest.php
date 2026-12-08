<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AppVersionTest extends TestCase
{
    private function resolveVersion(array $environment): string
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';

            $app = require 'bootstrap/app.php';

            $app->make(
                \Illuminate\Contracts\Console\Kernel::class
            )->bootstrap();

            echo config('app.version');
            PHP;

        // Use an isolated configuration cache path.
        $environment['APP_CONFIG_CACHE'] = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'e5-config-'
            . bin2hex(random_bytes(8))
            . '.php';

        $process = new Process(
            [PHP_BINARY, '-r', $code],
            base_path(),
            $environment,
            null,
            30
        );

        $process->mustRun();

        return trim($process->getOutput());
    }

    public function test_explicit_app_version_is_prioritized(): void
    {
        $version = $this->resolveVersion([
            'APP_VERSION' => 'issue73-manual-test',
        ]);

        $this->assertSame('issue73-manual-test', $version);
    }

    public function test_empty_app_version_is_resolved_from_git(): void
    {
        $git = new Process(
            ['git', 'describe', '--tags', '--always'],
            base_path()
        );

        $git->setTimeout(2);

        try {
            $git->run();
        } catch (\Throwable) {
            $this->markTestSkipped('Git is unavailable.');
        }

        if (! $git->isSuccessful()) {
            $this->markTestSkipped('Git version cannot be resolved.');
        }

        $expected = trim($git->getOutput());

        if (strlen($expected) > 50) {
            $git = new Process(
                ['git', 'rev-parse', '--short=12', 'HEAD'],
                base_path()
            );

            $git->setTimeout(2);
            $git->mustRun();

            $expected = trim($git->getOutput());
        }

        $version = $this->resolveVersion([
            'APP_VERSION' => '',
        ]);

        $this->assertNotSame('', $expected);
        $this->assertSame($expected, $version);
    }

    public function test_git_failure_falls_back_to_dev(): void
    {
        $invalidGitDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'e5-missing-git-'
            . bin2hex(random_bytes(8));

        $version = $this->resolveVersion([
            'APP_VERSION' => '',
            'GIT_DIR' => $invalidGitDirectory,
        ]);

        $this->assertSame('dev', $version);
    }

    public function test_long_git_version_falls_back_to_short_commit_sha(): void
    {
        $directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'e5-version-test-'
            . bin2hex(random_bytes(8));

        $this->assertTrue(mkdir($directory));

        try {
            $runGit = static function (array $arguments) use ($directory): string {
                $process = new Process(
                    array_merge(['git'], $arguments),
                    $directory,
                    [
                        'GIT_DIR' => false,
                        'GIT_WORK_TREE' => false,
                    ]
                );

                $process->setTimeout(10);
                $process->mustRun();

                return trim($process->getOutput());
            };

            $runGit(['init', '--quiet']);

            $runGit([
                '-c', 'user.name=E5 Test',
                '-c', 'user.email=test@example.com',
                '-c', 'commit.gpgsign=false',
                'commit', '--allow-empty', '--quiet',
                '-m', 'Version test',
            ]);

            $longTag = 'release-' . str_repeat('a', 60);

            $runGit(['tag', '--no-sign', $longTag]);

            $this->assertSame(
                $longTag,
                $runGit(['describe', '--tags', '--always'])
            );

            $expected = $runGit(['rev-parse', '--short=12', 'HEAD']);

            $version = $this->resolveVersion([
                'APP_VERSION' => '',
                'GIT_DIR' => $directory . DIRECTORY_SEPARATOR . '.git',
                'GIT_WORK_TREE' => $directory,
            ]);

            $this->assertSame($expected, $version);
            $this->assertLessThanOrEqual(50, strlen($version));
        } finally {
            (new Filesystem)->deleteDirectory($directory);
        }
    }
}