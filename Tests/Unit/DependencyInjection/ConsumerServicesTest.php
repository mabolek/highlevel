<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\DependencyInjection;

use Composer\InstalledVersions;
use Mabolek\Highlevel\DependencyInjection\ConsumerServices;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ConsumerServicesTest extends UnitTestCase
{
    protected bool $backupEnvironment = true;

    private string $root;

    /** @var array<mixed> */
    private array $installedVersions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->installedVersions = InstalledVersions::getAllRawData()[0];
        $this->root = sys_get_temp_dir() . '/' . uniqid('highlevel', true);

        $this->createExtension('with_yaml', ['mabolek/highlevel' => '*'], ['Configuration/Highlevel.yaml' => '']);
        $this->createExtension('with_services', ['mabolek/highlevel' => '*'], [
            'Classes/Example.php' => '',
            'Configuration/Services.yaml' => '',
        ]);
        $this->createExtension('unrelated', ['typo3/cms-core' => '*'], ['Configuration/Highlevel.yaml' => '']);
    }

    protected function tearDown(): void
    {
        InstalledVersions::reload($this->installedVersions);
        GeneralUtility::rmdir($this->root, true);

        parent::tearDown();
    }

    public static function modeDataProvider(): array
    {
        return ['Composer mode' => [true], 'classic mode' => [false]];
    }

    #[Test]
    #[DataProvider('modeDataProvider')]
    public function extensionsThatRequireHighlevelAreFound(bool $composerMode): void
    {
        $this->initializeMode($composerMode);

        [$yamlFiles, $namespaces] = $this->register();

        self::assertSame(['with_yaml'], array_keys($yamlFiles));
        self::assertFileExists($yamlFiles['with_yaml']);
        self::assertSame(
            ['Vendor\\WithYaml\\' => 'with_yaml', 'Vendor\\WithServices\\' => 'with_services'],
            $namespaces
        );
    }

    #[Test]
    public function missingPackageStatesFileIsNoProblem(): void
    {
        $this->initializeMode(false);
        unlink($this->root . '/typo3conf/PackageStates.php');

        self::assertSame([[], []], $this->register());
    }

    private function createExtension(string $key, array $require, array $files): void
    {
        $path = $this->root . '/typo3conf/ext/' . $key;
        $namespace = 'Vendor\\' . GeneralUtility::underscoredToUpperCamelCase($key) . '\\';
        $files['composer.json'] = json_encode([
            'name' => 'vendor/' . $key,
            'require' => $require,
            'autoload' => ['psr-4' => [$namespace => 'Classes/']],
            'extra' => ['typo3/cms' => ['extension-key' => $key]],
        ], JSON_THROW_ON_ERROR);

        foreach ($files as $name => $content) {
            GeneralUtility::mkdir_deep(dirname($path . '/' . $name));
            file_put_contents($path . '/' . $name, $content);
        }
    }

    private function initializeMode(bool $composerMode): void
    {
        $keys = ['with_yaml', 'with_services', 'unrelated'];

        Environment::initialize(
            Environment::getContext(),
            true,
            $composerMode,
            $this->root,
            $this->root,
            $this->root . '/var',
            $this->root . ($composerMode ? '/config' : '/typo3conf'),
            $this->root . '/index.php',
            'UNIX'
        );

        if ($composerMode) {
            InstalledVersions::reload([
                'root' => $this->installedVersions['root'],
                'versions' => array_combine(
                    array_map(static fn(string $key): string => 'vendor/' . $key, $keys),
                    array_map(fn(string $key): array => [
                        'type' => 'typo3-cms-extension',
                        'install_path' => $this->root . '/typo3conf/ext/' . $key,
                        'dev_requirement' => false,
                    ], $keys)
                ),
            ]);

            return;
        }

        $packages = array_combine(
            $keys,
            array_map(static fn(string $key): array => ['packagePath' => 'typo3conf/ext/' . $key . '/'], $keys)
        );

        file_put_contents(
            $this->root . '/typo3conf/PackageStates.php',
            '<?php return ' . var_export(['packages' => $packages, 'version' => 5], true) . ';'
        );
    }

    private function register(): array
    {
        $container = new ContainerBuilder();
        $loader = new PhpFileLoader($container, new FileLocator($this->root));
        $instanceof = [];

        return ConsumerServices::register(
            new ContainerConfigurator($container, $loader, $instanceof, __FILE__, __FILE__)
        );
    }
}
