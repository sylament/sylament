<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureDatabase;
use Sylament\Website\Database\FixtureSeedWarmer;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $this->directory = WorkerDirectory::path() . '/website/fixture-seed-warmer';

    DocsKernel::useSource($this->directory, []);

    // The image's step: `prod` without debug on a fresh var directory, and no `APP_SECRET`.
    $this->warmUpAsTheImage = function (string $source): Process {
        $process = new Process([PHP_BINARY, 'apps/website/bin/docs', 'cache:warmup', '--env=prod'], dirname(__DIR__, 3), [
            'SYLAMENT_DOCS_SOURCE' => $source,
            'SYLAMENT_DOCS_VAR' => "{$this->directory}/served-var",
            'APP_ENV' => false,
            'XDEBUG_MODE' => 'off',
        ]);
        $process->setTimeout(300);
        $process->run();

        return $process;
    };
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('writes the same seed on every warm-up', function (): void {
    $warmer = $this::getContainer()->get(FixtureSeedWarmer::class);

    $warmer->warmUp("{$this->directory}/first");
    $warmer->warmUp("{$this->directory}/second");

    expect(file_get_contents("{$this->directory}/first/" . FixtureSeedWarmer::FILE))
        ->toBe(file_get_contents("{$this->directory}/second/" . FixtureSeedWarmer::FILE));
});

it('records the schema, the seed and the mapped tables', function (): void {
    $this::getContainer()->get(FixtureSeedWarmer::class)->warmUp("{$this->directory}/warmed");

    $fixtures = require "{$this->directory}/warmed/" . FixtureSeedWarmer::FILE;

    expect($fixtures['tables'])->toBe(['Author', 'Post', 'PostSection', 'PostSeo', 'Tag', 'post_tag', 'user'])
        ->and($fixtures['schema'])->not->toBeEmpty()->each->toStartWith('CREATE ');

    $inserts = array_count_values(array_map(
        static fn(array $write): string => preg_match('/^INSERT INTO (\w+) /', $write[0], $match) === 1 ? $match[1] : $write[0],
        $fixtures['seed'],
    ));

    expect($inserts)->toBe(['Author' => 4, 'Tag' => 5, 'Post' => 12, 'PostSection' => 3, 'post_tag' => 22]);
});

it("warms beside Doctrine's metadata warmer in the image's warm-up", function (): void {
    $source = (string) realpath("{$this->directory}/source");
    $process = ($this->warmUpAsTheImage)($source);
    $cacheDir = "{$this->directory}/served-var/cache/prod/" . hash('xxh3', $source);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput() . $process->getOutput())
        ->and("{$cacheDir}/" . FixtureSeedWarmer::FILE)->toBeFile()
        ->and(array_keys((require "{$cacheDir}/doctrine/orm/default_metadata.php")[0]))->toEqualCanonicalizing([
            'App__Entity__Author__CLASSMETADATA__',
            'App__Entity__Post__CLASSMETADATA__',
            'App__Entity__PostSection__CLASSMETADATA__',
            'App__Entity__PostSeo__CLASSMETADATA__',
            'App__Entity__Tag__CLASSMETADATA__',
            'App__Entity__User__CLASSMETADATA__',
        ]);
});

it('warms a seed past the limit of the log a preview carries, which the seed never joins', function (): void {
    $filesystem = new Filesystem();
    $fixtures = [...DocsKernel::fixtures(), 'fixtures/DataFixtures/BlogFixtures.php' => <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace App\DataFixtures;

        use App\Entity\Tag;
        use Doctrine\Persistence\ObjectManager;

        final class BlogFixtures
        {
            public function load(ObjectManager $manager): void
            {
                foreach (range(1, 300) as $number) {
                    $tag = new Tag();
                    $tag->setName(sprintf('tag-%03d', $number));
                    $manager->persist($tag);
                }

                $manager->flush();
            }
        }
        PHP];

    foreach ($fixtures as $path => $contents) {
        $filesystem->dumpFile("{$this->directory}/oversized-source/{$path}", $contents);
    }

    $source = (string) realpath("{$this->directory}/oversized-source");
    $process = ($this->warmUpAsTheImage)($source);

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput() . $process->getOutput());

    $seed = (require "{$this->directory}/served-var/cache/prod/" . hash('xxh3', $source) . '/' . FixtureSeedWarmer::FILE)['seed'];

    expect($seed)->toHaveCount(300)
        ->and(mb_strlen(json_encode($seed, JSON_THROW_ON_ERROR), '8bit'))->toBeGreaterThan(FixtureDatabase::LOG_LIMIT);
});
