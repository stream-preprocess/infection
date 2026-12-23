<?php

declare(strict_types=1);

namespace Infection\Process;

use RuntimeException;
use function file_get_contents;
use function is_file;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Experimental parent-owned proof for one test-framework process.
 *
 * @internal
 */
final class MutantApplicationReceipt
{
    private bool $verified = false;

    private function __construct(private readonly string $path)
    {
    }

    public static function create(): self
    {
        $path = tempnam(sys_get_temp_dir(), 'infection-mutant-receipt-');
        if ($path === false) {
            throw new RuntimeException('Cannot create mutant application receipt.');
        }

        return new self($path);
    }

    public function path(): string
    {
        return $this->path;
    }

    public function verify(): void
    {
        if ($this->verified) {
            return;
        }
        $result = is_file($this->path) ? file_get_contents($this->path) : false;
        if ($result === 'unverified:opcache-preload') {
            throw new RuntimeException('Mutant application was not verified: OPcache preload is configured; mutation results are invalid.');
        }
        if ($result !== 'applied') {
            throw new RuntimeException('Mutant application was not verified; mutation results are invalid.');
        }
        $this->verified = true;
    }

    public function __destruct()
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
    }
}
