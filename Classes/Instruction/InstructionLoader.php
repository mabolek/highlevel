<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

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
                $instruction = $this->loadSingle($file);

                $this->initializeInstruction($package, $file, $instruction);

                $this->instructionRegistry->register($instruction);
            }
        }
    }

    protected function loadSingle(SplFileInfo $file): AbstractInstruction
    {
        return (static fn(string $filename): AbstractInstruction => require $filename)($file->getPathname());
    }

    protected function findInPackage(PackageInterface $package): ?Finder
    {
        $instructionPath = $package->getPackagePath() . self::INSTRUCTION_PATH;

        if (!file_exists($instructionPath)) {
            return null;
        }

        return (new Finder())->files()->ignoreUnreadableDirs()->depth(0)->name('*.php')->in($instructionPath);
    }

    protected function initializeInstruction(PackageInterface $package, SplFileInfo $file, AbstractInstruction $instruction): void
    {
        $packageKey = strtolower(str_replace('_', '', $package->getPackageKey()));
        $fileName = strtolower($file->getFilenameWithoutExtension());

        if ($packageKey === $fileName) {
            $instruction->setIdentifier($packageKey);
        } else {
            $instruction->setIdentifier($package->getPackageKey() . '_' . $file->getFilenameWithoutExtension());
        }

        $instruction->setPackage($package);
    }
}
