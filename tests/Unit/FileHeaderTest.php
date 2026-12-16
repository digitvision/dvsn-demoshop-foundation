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
 * every PHP file of src and tests starts with the same header: strict types, a blank line, the docblock of digitvision
 * and, where the file has one, the namespace in the line right after it.
 */
class FileHeaderTest extends TestCase
{
    private const HEADER = "#^<\\?php declare\\(strict_types=1\\);\n\n/\\*\\*\n \\* digitvision\n \\*\n \\* @category  digitvision\n \\* @package   Shopware\\\\Plugins\\\\DvsnDemoshopFoundation\n \\* @copyright \\(c\\) 2024 digitvision\n \\*/\n(?:namespace |\n(?!namespace))#";

    public function testEveryFileStartsWithTheHeader(): void
    {
        $root = \dirname(__DIR__, 2);
        $found = [];
        foreach (['src', 'tests'] as $folder) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $folder, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php' || str_contains($file->getPathname(), '/node_modules/')) {
                    continue;
                }
                if (preg_match(self::HEADER, (string) file_get_contents($file->getPathname())) !== 1) {
                    $found[] = substr($file->getPathname(), \strlen($root) + 1);
                }
            }
        }
        sort($found);

        static::assertSame([], $found, "files without the header:\n" . implode("\n", $found));
    }

    public function testTheHeaderSearchSeesABlankLineBeforeTheNamespace(): void
    {
        $header = "<?php declare(strict_types=1);\n\n/**\n * digitvision\n *\n * @category  digitvision\n * @package   Shopware\\Plugins\\DvsnDemoshopFoundation\n * @copyright (c) 2024 digitvision\n */\n";

        static::assertSame(1, preg_match(self::HEADER, $header . "namespace A;\n"));
        static::assertSame(0, preg_match(self::HEADER, $header . "\nnamespace A;\n"));
        static::assertSame(1, preg_match(self::HEADER, $header . "\n\$a = 1;\n"));
    }
}
