<?php declare(strict_types=1);

/**
 * digitvision
 *
 * @category  digitvision
 * @package   Shopware\Plugins\DvsnDemoshopFoundation
 * @copyright (c) 2024 digitvision
 */
namespace Dvsn\DemoshopFoundation\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * every short class name of the plugin is unique: the name alone says what a class is, and no import needs an alias to
 * tell two of them apart.
 */
class ClassNameTest extends TestCase
{
    public function testEveryShortClassNameIsUnique(): void
    {
        static::assertSame([], $this->duplicates(\dirname(__DIR__, 2) . '/src'));
    }

    public function testTheSearchFindsTwoClassesOfTheSameName(): void
    {
        $folder = sys_get_temp_dir() . '/dvsn-class-name-' . bin2hex(random_bytes(4));
        mkdir($folder . '/A', 0o777, true);
        mkdir($folder . '/B', 0o777, true);
        file_put_contents($folder . '/A/LookupService.php', '<?php');
        file_put_contents($folder . '/B/LookupService.php', '<?php');

        static::assertSame(['LookupService' => ['A/LookupService.php', 'B/LookupService.php']], $this->duplicates($folder));
    }

    /**
     * short names that appear more than once, with their paths
     *
     * @return array<string, list<string>>
     */
    private function duplicates(string $source): array
    {
        $names = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = $file->getPathname();
            if ($file->getExtension() !== 'php' || str_contains($path, '/Resources/')) {
                continue;
            }
            $names[$file->getBasename('.php')][] = substr($path, \strlen($source) + 1);
        }
        foreach ($names as $name => $paths) {
            sort($paths);
            $names[$name] = $paths;
        }

        return array_filter($names, static fn (array $paths): bool => \count($paths) > 1);
    }
}
