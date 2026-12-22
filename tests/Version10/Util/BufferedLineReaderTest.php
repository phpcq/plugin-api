<?php

declare(strict_types=1);

namespace Phpcq\PluginApi\Test\Version10\Util;

use Phpcq\PluginApi\Version10\Util\BufferedLineReader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @SuppressWarnings(PHPMD.TooManyPublicMethods) */
#[CoversClass(BufferedLineReader::class)]
final class BufferedLineReaderTest extends TestCase
{
    public function testStaticMethodCreateReturnsEmptyInstance(): void
    {
        $buffer = BufferedLineReader::create();
        $this->assertInstanceOf(BufferedLineReader::class, $buffer);
        $this->assertSame(0, $buffer->getLength());
    }

    public function testStaticMethodCreateFromStringReturnsInstance(): void
    {
        $buffer = BufferedLineReader::createFromString('abc');
        $this->assertSame(3, $buffer->getLength());
    }

    public static function getDataProvider(): array
    {
        return [
            'should return empty string for empty buffer' => [
                'expected'  => '',
                'data'      => '',
                'cursorPos' => 0,
            ],
            'should return entire buffered string for non empty buffer' => [
                'expected'  => 'abc',
                'data'      => 'abc',
                'cursorPos' => 0,
            ],
            'should return entire buffered string non empty, partial read buffer' => [
                'expected'  => 'abc',
                'data'      => 'abc',
                'cursorPos' => 2,
            ],
        ];
    }

    #[DataProvider('getDataProvider')]
    public function testGetData(?string $expected, ?string $data, int $cursorPos): void
    {
        $buffer = $this->buildBuffer($data, $cursorPos);

        $this->assertSame($expected, $buffer->getData());
    }

    public static function pushProvider(): array
    {
        return [
            'should keep empty buffer untouched for empty string' => [
                'expected'   => '',
                'bufferData' => '',
                'cursorPos'  => 0,
                'data'       => ''
            ],
            'should keep non empty buffer untouched for empty string' => [
                'expected'   => 'abc',
                'bufferData' => 'abc',
                'cursorPos'  => 0,
                'data'       => ''
            ],
            'should add string to empty buffer' => [
                'expected'   => 'abc',
                'bufferData' => '',
                'cursorPos'  => 0,
                'data'       => 'abc'
            ],
            'should add string to non empty buffer' => [
                'expected'   => 'abcdef',
                'bufferData' => 'abc',
                'cursorPos'  => 0,
                'data'       => 'def'
            ],
        ];
    }

    #[DataProvider('pushProvider')]
    public function testCanPushDataIntoBuffer(string $expected, string $bufferData, int $cursorPos, string $data): void
    {
        $buffer = $this->buildBuffer($bufferData, $cursorPos);
        $buffer->push($data);
        $this->assertSame($expected, $buffer->getData());
        $this->assertSame($cursorPos, $buffer->getCursorPos());
        $this->assertSame(strlen($expected), $buffer->getLength());
    }

    public static function getLengthProvider(): array
    {
        return [
            'should return zero for empty buffer' => [
                'expected'  => 0,
                'data'      => '',
                'cursorPos' => 0,
            ],
            'should return length of entire buffered string for non empty buffer' => [
                'expected'  => 3,
                'data'      => 'abc',
                'cursorPos' => 0,
            ],
            'should return length of entire buffered string for non empty, partial read buffer' => [
                'expected'  => 3,
                'data'      => 'abc',
                'cursorPos' => 2,
            ],
        ];
    }

    #[DataProvider('getLengthProvider')]
    public function testGetLength(?int $expected, ?string $data, int $cursorPos): void
    {
        $buffer = $this->buildBuffer($data, $cursorPos);

        $this->assertSame($expected, $buffer->getLength());
    }

    public function testIsEmpty(): void
    {
        $this->assertTrue($this->buildBuffer(null, 0)->isEmpty());
        $this->assertFalse($this->buildBuffer('abc', 0)->isEmpty());
        $this->assertFalse($this->buildBuffer('abc', 1)->isEmpty());
    }

    public function testCanSetCursorPosition(): void
    {
        $buffer = $this->buildBuffer('abcdef', 0);

        $this->assertSame(0, $buffer->getCursorPos(), 'Should be 0 initially');
        $this->assertSame(6, $buffer->getRemainingBytes(), 'Should be 6 initially');
        $this->assertFalse($buffer->isEOF());
        $buffer->setCursorPos(1);
        $this->assertSame(1, $buffer->getCursorPos(), 'Should be 1 after setting it');
        $this->assertSame(5, $buffer->getRemainingBytes(), 'Should be 5 after setting it');
        $this->assertFalse($buffer->isEOF());
        $buffer->setCursorPos(0);
        $this->assertSame(0, $buffer->getCursorPos(), 'Should be back to 0');
        $this->assertSame(6, $buffer->getRemainingBytes(), 'Should be back to 6');
        $this->assertFalse($buffer->isEOF());
        $buffer->setCursorPos(10);
        $this->assertSame(6, $buffer->getCursorPos(), 'Should be clamped to 6 when exceeding');
        $this->assertSame(0, $buffer->getRemainingBytes(), 'Should be clamped to 0 when exceeding');
        $this->assertTrue($buffer->isEOF());
        $buffer->setCursorPos(-10);
        $this->assertSame(0, $buffer->getCursorPos(), 'Should be clamped to 0 when too low');
        $this->assertSame(6, $buffer->getRemainingBytes(), 'Should be clamped to 6 when too low');
        $this->assertFalse($buffer->isEOF());
    }

    public function testCanMoveCursorRelative(): void
    {
        $buffer = $this->buildBuffer('abcdef', 0);
        $buffer->move(1);
        $this->assertSame(1, $buffer->getCursorPos(), 'Should be 1 after moving one byte');
        $buffer->move(0);
        $this->assertSame(1, $buffer->getCursorPos(), 'Should be still at 1');
        $buffer->move(10);
        $this->assertSame(6, $buffer->getCursorPos(), 'Should be clamped to 6 when exceeding');
        $buffer->move(-10);
        $this->assertSame(0, $buffer->getCursorPos(), 'Should be clamped to 0 when too low');
    }

    public static function locateProvider(): array
    {
        return [
            'should return null for empty buffer' => [
                'expected'  => null,
                'data'      => '',
                'cursorPos' => 0,
                'search'    => "\n"
            ],
            'should return null if not found in non empty buffer' => [
                'expected'  => null,
                'data'      => 'abc',
                'cursorPos' => 0,
                'search'    => "\n"
            ],
            'should return null if search string is longer than remaining contents' => [
                'expected'  => null,
                'data'      => 'abc',
                'cursorPos' => 0,
                'search'    => "too-long-to-search"
            ],
            'should return correct delta when found in non empty buffer' => [
                'expected'  => 3,
                'data'      => "abc\n",
                'cursorPos' => 0,
                'search'    => "\n"
            ],
            'should return correct delta if found in partial read buffer' => [
                'expected'  => 1,
                'data'      => "abc\n",
                'cursorPos' => 2,
                'search'    => "\n"
            ],
        ];
    }

    #[DataProvider('locateProvider')]
    public function testMethodLocateReturnsCorrectResults(
        ?int $expected,
        ?string $data,
        int $cursorPos,
        string $search
    ): void {
        $buffer = $this->buildBuffer($data, $cursorPos);

        $this->assertSame($expected, $buffer->locate($search));
        $this->assertSame($cursorPos, $buffer->getCursorPos(), 'Locate should not move cursor');
    }

    public static function fetchProvider(): array
    {
        return [
            'should return null when fetching from empty buffer' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 0,
                'data' => '',
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with incomplete line' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 0,
                'data' => 'abc',
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return line when fetching from buffer with complete line' => [
                'expectedResult' => 'abc',
                'expectedCursorAfter' => 4,
                'data' => 'abc' . "\n",
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with complete line but it has already been read' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 4,
                'data' => 'abc' . "\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return second line when fetching from buffer with already read complete line' => [
                'expectedResult' => 'def',
                'expectedCursorAfter' => 8,
                'data' => "abc\ndef\nghi\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return second line untrimmed' => [
                'expectedResult' => '    def    ',
                'expectedCursorAfter' => 16,
                'data' => "abc\n    def    \nghi\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return null when fetching from empty buffer (trim)' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 0,
                'data' => '',
                'cursorPos' => 0,
                'trimmed' => true,
            ],
            'should return null when fetching from buffer with incomplete line (trim)' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 0,
                'data' => 'abc',
                'cursorPos' => 0,
                'trimmed' => true,
            ],
            'should return line when fetching from buffer with complete line (trim)' => [
                'expectedResult' => 'abc',
                'expectedCursorAfter' => 4,
                'data' => 'abc' . "\n",
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with complete line but it has already been read (trim)' => [
                'expectedResult' => null,
                'expectedCursorAfter' => 4,
                'data' => 'abc' . "\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
            'should return second line when fetching from buffer with already read complete line (trim)' => [
                'expectedResult' => 'def',
                'expectedCursorAfter' => 8,
                'data' => "abc\ndef\nghi\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
            'should return second line trimmed' => [
                'expectedResult' => 'def',
                'expectedCursorAfter' => 16,
                'data' => "abc\n    def    \nghi\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
        ];
    }

    #[DataProvider('fetchProvider')]
    public function testFetch(
        ?string $expectedResult,
        int $expectedCursorAfter,
        string $data,
        int $cursorPos,
        bool $trimmed
    ): void {
        $buffer = $this->buildBuffer($data, $cursorPos);

        $this->assertSame($expectedResult, $buffer->fetch($trimmed));
        $this->assertSame($expectedCursorAfter, $buffer->getCursorPos());
    }

    public static function peekProvider(): array
    {
        return [
            'should return null when fetching from empty buffer' => [
                'expectedResult' => null,
                'data' => '',
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with incomplete line' => [
                'expectedResult' => null,
                'data' => 'abc',
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return line when fetching from buffer with complete line' => [
                'expectedResult' => 'abc',
                'data' => 'abc' . "\n",
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with complete line but it has already been read' => [
                'expectedResult' => null,
                'data' => 'abc' . "\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return second line when fetching from buffer with already read complete line' => [
                'expectedResult' => 'def',
                'data' => "abc\ndef\nghi\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return second line untrimmed' => [
                'expectedResult' => '    def    ',
                'data' => "abc\n    def    \nghi\n",
                'cursorPos' => 4,
                'trimmed' => false,
            ],
            'should return null when fetching from empty buffer (trim)' => [
                'expectedResult' => null,
                'data' => '',
                'cursorPos' => 0,
                'trimmed' => true,
            ],
            'should return null when fetching from buffer with incomplete line (trim)' => [
                'expectedResult' => null,
                'data' => 'abc',
                'cursorPos' => 0,
                'trimmed' => true,
            ],
            'should return line when fetching from buffer with complete line (trim)' => [
                'expectedResult' => 'abc',
                'data' => 'abc' . "\n",
                'cursorPos' => 0,
                'trimmed' => false,
            ],
            'should return null when fetching from buffer with complete line but it has already been read (trim)' => [
                'expectedResult' => null,
                'data' => 'abc' . "\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
            'should return second line when fetching from buffer with already read complete line (trim)' => [
                'expectedResult' => 'def',
                'data' => "abc\ndef\nghi\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
            'should return second line trimmed' => [
                'expectedResult' => 'def',
                'data' => "abc\n    def    \nghi\n",
                'cursorPos' => 4,
                'trimmed' => true,
            ],
        ];
    }

    #[DataProvider('peekProvider')]
    public function testPeek(
        ?string $expectedResult,
        string $data,
        int $cursorPos,
        bool $trimmed
    ): void {
        $buffer = $this->buildBuffer($data, $cursorPos);

        $this->assertSame($expectedResult, $buffer->peek($trimmed));
        $this->assertSame($cursorPos, $buffer->getCursorPos());
    }

    private function buildBuffer(?string $contents, int $cursorPos): BufferedLineReader
    {
        // This could be done better but reflection works best for the moment.
        if (null === $contents) {
            return BufferedLineReader::create();
        }

        $buffer = BufferedLineReader::createFromString($contents);
        $buffer->setCursorPos($cursorPos);

        return $buffer;
    }
}
