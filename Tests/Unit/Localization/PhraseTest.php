<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Localization;

use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Localization\Phrase;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PhraseTest extends UnitTestCase
{
    private const FILE = 'Resources/Private/Language/locallang_errors.xlf';

    #[Test]
    public function argumentsAreTranslatedToo(): void
    {
        $exception = new LocalizedException('Expected %s, but got %s. %s', 1, [
            new Phrase('text', 'type.text'),
            'this',
            new LocalizedException('100% wrong', 2),
        ]);

        self::assertSame('Expected text, but got this. 100% wrong', $exception->getMessage());
        self::assertSame(
            'this statt Text. 100 % falsch',
            $exception->translate($this->createLanguageService([
                'error.1' => '%2$s statt %1$s. %3$s',
                'error.2' => '100 % falsch',
                'type.text' => 'Text',
            ]))
        );
    }

    #[Test]
    public function englishIsUsedWithoutLabel(): void
    {
        self::assertSame('1 file', (new Phrase('%s file', 'a', [1]))->translate($this->createLanguageService([])));
    }

    /**
     * The English texts are in the code and in the label file, so that the log does not depend on any language.
     */
    #[Test]
    public function everyMessageHasItsLabel(): void
    {
        $labels = [];

        foreach (simplexml_load_file(self::FILE)->file->body->children() as $unit) {
            $labels[(string)$unit['id']] = (string)preg_replace('/%\d\$s/', '%s', (string)$unit->source);
        }

        // Only used in JavaScript
        unset($labels['error.request']);

        $phrases = $this->findPhrases();
        ksort($phrases);
        ksort($labels);

        self::assertGreaterThan(50, count($phrases));
        self::assertSame($phrases, $labels);
    }

    /**
     * @return array<string, string> Key => text
     */
    private function findPhrases(): array
    {
        $phrases = [];
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator('Classes', \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            preg_match_all(
                '/new (?:Phrase|LocalizedException|FieldException|InvalidDataException|InvalidResponseException'
                    . '|ConnectionException|AccessDeniedException|ItemNotFoundException)'
                    . '\(\s*\'((?:[^\'\\\\]|\\\\.)*)\',\s*(?:(\d{10})|\'([\w.]+)\')/',
                (string)file_get_contents((string)$file),
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $phrases[$match[3] ?? 'error.' . $match[2]] = $match[1];
            }
        }

        return $phrases;
    }

    /**
     * @param array<string, string> $labels
     */
    private function createLanguageService(array $labels): LanguageService
    {
        $languageService = self::createStub(LanguageService::class);
        $languageService->method('sL')->willReturnCallback(
            static fn(string $label): string => $labels[substr($label, (int)strrpos($label, ':') + 1)] ?? ''
        );

        return $languageService;
    }
}
