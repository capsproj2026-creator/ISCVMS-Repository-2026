<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\PrivateEvidenceTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Support\PrivateEvidence;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PrivateEvidenceTest extends TestCase
{
    #[DataProvider('pathProvider')]
    /**
     * Class: Tests\Unit\PrivateEvidenceTest.
     *
     * test_safe_path_allowlist — Test safe path allowlist.
     *
     */
    public function test_safe_path_allowlist(string $path, bool $expected): void
    {
        $this->assertSame($expected, PrivateEvidence::isSafePath($path));
    }

    /**
     * Class: Tests\Unit\PrivateEvidenceTest.
     *
     * pathProvider — Path Provider.
     */
    public static function pathProvider(): array
    {
        return [
            ['violation-evidence/ai-abc.jpg', true],
            ['violation-evidence/foo/bar.png', true],
            ['uploads/documents/license/x.jpg', false],
            ['../violation-evidence/x.jpg', false],
            ['violation-evidence/../secrets.env', false],
            ['', false],
        ];
    }
}
