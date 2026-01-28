<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

use Mabolek\Highlevel\Instruction\Configuration\AbstractInstructionConfiguration;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use TYPO3\CMS\Core\Package\PackageInterface;
use TYPO3\CMS\Core\Package\PackageManager;

class InstructionLoader
{
    protected const INSTRUCTION_PATH = 'Configuration/Instruction';

    protected InstructionRegistry $instructionRegistry;

    public function __construct(
        protected readonly PackageManager $packageManager
    ) {}

    public function load(): void
    {
        $this->instructionRegistry = new InstructionRegistry();

        foreach ($this->packageManager->getActivePackages() as $package) {
            $files = $this->findInPackage($package) ?? [];

            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                $configuration = $this->loadSingle($file);

                $this->initializeInstruction($package, $file, $configuration);
            }
        }
    }

    protected function loadSingle(SplFileInfo $file): AbstractInstructionConfiguration
    {
        return (static fn(string $filename): AbstractInstructionConfiguration => require $filename)($file->getPathname());
    }

    protected function findInPackage(PackageInterface $package): ?Finder
    {
        $instructionPath = $package->getPackagePath() . self::INSTRUCTION_PATH;

        if (!file_exists($instructionPath)) {
            return null;
        }

        return (new Finder())->files()->ignoreUnreadableDirs()->depth(0)->name('*.php')->in($instructionPath);
    }

    protected function initializeInstruction(PackageInterface $package, SplFileInfo $file, AbstractInstructionConfiguration $configuration): void
    {
        $packageKey = strtolower(str_replace('_', '', $package->getPackageKey()));
        $fileName = strtolower($file->getFilenameWithoutExtension());

        $identifier = $packageKey;

        if ($packageKey !== $fileName) {
            $identifier .= '_' . $file->getFilenameWithoutExtension();
        }

        $identifier = (string)preg_replace('/[^a-z0-9_]/', '', $identifier);

        $counter = 0;
        foreach ($configuration->getWithDistinctTargets() as $distinctlyTargetedConfiguration) {
            $instructionClassName = $distinctlyTargetedConfiguration->getInstructionClassName();
            $instruction = new $instructionClassName(
                $identifier . $counter++,
                $distinctlyTargetedConfiguration,
                new InstructionContext(package: $package)
            );

            $this->instructionRegistry->register($instruction);
        }
    }
}
