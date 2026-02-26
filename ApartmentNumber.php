<?php

declare(strict_types=1);

namespace App\ApartmentCatalog\Domain\ValueObject;

use App\ApartmentCatalog\Domain\Errors\DomainError;
use App\ApartmentCatalog\Domain\Errors\DomainErrorCode;
use App\ApartmentCatalog\Domain\Errors\DomainResult;
use App\ApartmentCatalog\Domain\NumericUtilsService;
use App\ApartmentCatalog\Domain\StringUtilsService;
use InvalidArgumentException;

final class ApartmentNumber
{
    public const DIGITS_MIN_VALUE = 1;
    public const DIGITS_MAX_VALUE = 1000;

    private function __construct(
        private readonly ?int $digits,
        private readonly ?string $letter,
    ) {
        if ($this->digits !== null) {
            NumericUtilsService::assertArgumentInRange($this->digits, self::DIGITS_MIN_VALUE, self::DIGITS_MAX_VALUE, 'Apartment number digits');
        }

        if (!($this->letter === null || StringUtilsService::isSingleLetter($this->letter))) {
            throw new InvalidArgumentException('Apartment number letter invalid');
        }

        assert($this->digits !== null || $this->letter !== null);
    }

    /** @return DomainResult<ApartmentNumber> */
    public static function make(?int $digits, ?string $letter): DomainResult
    {
        if ($digits === null && $letter === null) {
            return DomainResult::makeError(DomainError::makeFromCodeAlone(DomainErrorCode::SpecifiedApartmentNumberHasNoDigitsNorLetter));
        }

        return DomainResult::makeValue(new self($digits, $letter));
    }

    public function getDigits(): ?int
    {
        return $this->digits;
    }

    public function getLetter(): ?string
    {
        return $this->letter;
    }

    public function equals(self $other): bool
    {
        return
            $this->digits === $other->digits
            && $this->letter === $other->letter;
    }
}
