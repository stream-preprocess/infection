<?php

declare(strict_types=1);

namespace Infection\Tests\Process;

use Infection\Process\MutantApplicationReceipt;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use function file_put_contents;
use function is_file;
use function unlink;

#[CoversClass(MutantApplicationReceipt::class)]
final class MutantApplicationReceiptTest extends TestCase
{
    public function test_receipts_are_unique_and_cleaned_up(): void
    {
        $first = MutantApplicationReceipt::create();
        $second = MutantApplicationReceipt::create();
        $path = $first->path();
        self::assertNotSame($path, $second->path());
        self::assertFileExists($path);
        unset($first);
        self::assertFileDoesNotExist($path);
    }

    public function test_valid_receipt_can_be_verified_more_than_once(): void
    {
        $receipt = MutantApplicationReceipt::create();
        file_put_contents($receipt->path(), 'applied');
        $receipt->verify();
        unlink($receipt->path());
        $receipt->verify();
        self::assertFalse(is_file($receipt->path()));
    }

    public function test_absent_receipt_is_rejected(): void
    {
        $receipt = MutantApplicationReceipt::create();
        unlink($receipt->path());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mutant application was not verified');
        $receipt->verify();
    }

    public function test_preload_receipt_reports_specific_reason(): void
    {
        $receipt = MutantApplicationReceipt::create();
        file_put_contents($receipt->path(), 'unverified:opcache-preload');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mutant application was not verified: OPcache preload is configured; mutation results are invalid.');
        $receipt->verify();
    }

    public function test_partial_preload_receipt_is_rejected_without_preload_diagnosis(): void
    {
        $receipt = MutantApplicationReceipt::create();
        file_put_contents($receipt->path(), 'unverified:opcache');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mutant application was not verified; mutation results are invalid.');
        $receipt->verify();
    }

    public function test_invalid_receipt_is_rejected(): void
    {
        $receipt = MutantApplicationReceipt::create();
        file_put_contents($receipt->path(), 'invalid');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Mutant application was not verified');
        $receipt->verify();
    }
}
