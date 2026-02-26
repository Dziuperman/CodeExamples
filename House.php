<?php

declare(strict_types=1);

namespace App\ApartmentCatalog\Domain\Entity;

use App\ApartmentCatalog\Domain\Errors\DomainError;
use App\ApartmentCatalog\Domain\Errors\DomainErrorCode;
use App\ApartmentCatalog\Domain\Errors\DomainErrorDetails;
use App\ApartmentCatalog\Domain\Errors\DomainResult;
use App\ApartmentCatalog\Domain\ValueObject\ApartmentGeometry;
use App\ApartmentCatalog\Domain\ValueObject\ApartmentNumber;
use App\ApartmentCatalog\Domain\ValueObject\ApartmentStatus;
use App\ApartmentCatalog\Domain\ValueObject\EntityIds\AdvantageCategoryId;
use App\ApartmentCatalog\Domain\ValueObject\EntityIds\HouseId;
use App\ApartmentCatalog\Domain\ValueObject\EntityIds\ProjectId;
use App\ApartmentCatalog\Domain\ValueObject\Floor;
use App\ApartmentCatalog\Domain\ValueObject\HouseFloorsLayout;
use App\ApartmentCatalog\Domain\ValueObject\HouseStatus;
use App\ApartmentCatalog\Domain\ValueObject\Money;
use App\ApartmentCatalog\Domain\ValueObject\ShortNonBlankText;
use ArrayAccess;
use ArrayObject;

class House
{
    /** @var ArrayAccess<int, Apartment> */
    protected ArrayAccess $apartments;
    protected HouseFloorsLayout $floorsLayout;

    public function __construct(
        protected readonly HouseId $id,
        protected readonly ProjectId $projectId,
        protected ShortNonBlankText $number,
        protected ShortNonBlankText $address,
        protected HouseStatus $status,
        HouseFloorsLayout $floorsLayout,
    ) {
        // TODO : here might be some invariants connecting House status with Apartment status, but they're currently not well understood
        $this->apartments = new ArrayObject();
        $this->setFloorsLayout($floorsLayout);
    }

    public function setFloorsLayout(HouseFloorsLayout $newLayout): ?DomainError
    {
        /** @var Apartment $apartment */
        foreach ($this->apartments as $apartment) {
            if (!$newLayout->contains($apartment->getFloor())) {
                return new DomainError(
                    DomainErrorCode::CanNotRemoveSomeFloorBecauseItHasSomeApartment,
                    (new DomainErrorDetails())
                        ->setFloor($apartment->getFloor())
                        ->setApartmentNumber($apartment->getApartmentNumber()),
                );
            }
        }

        $this->floorsLayout = $newLayout;
        return null;
    }

    public function getId(): HouseId
    {
        return $this->id;
    }

    public function getProjectId(): ProjectId
    {
        return $this->projectId;
    }

    public function setAddress(ShortNonBlankText $address): void
    {
        $this->address = $address;
    }

    public function setNumber(ShortNonBlankText $number): void
    {
        $this->number = $number;
    }

    public function setStatus(HouseStatus $status): void
    {
        $this->status = $status;
    }

    public function apartmentDefined(ApartmentNumber $number): bool
    {
        return $this->getApartmentIdxByApartmentNumber($number) !== null;
    }

    public function defineApartment(Apartment $apartment): ?DomainError
    {
        if ($this->apartmentDefined($apartment->getApartmentNumber())) {
            return DomainError::makeFromCodeAlone(DomainErrorCode::SpecifiedApartmentAlreadyExists);
        }

        if (!$this->floorsLayout->contains($apartment->getFloor())) {
            return DomainError::makeFromCodeAlone(DomainErrorCode::HouseHasNoSpecifiedFloor);
        }

        $this->apartments[] = $apartment->copyWithOwnedSubEntities();
        return null;
    }

    public function undefineApartment(ApartmentNumber $apartmentNumber): void
    {
        $idx = $this->getApartmentIdxByApartmentNumber($apartmentNumber);
        if ($idx === null) {
            return;
        }

        unset($this->apartments[$idx]);
    }

    public function setApartmentFloor(ApartmentNumber $apartmentNumber, Floor $floor): ?DomainError
    {
        if (!$this->floorsLayout->contains($floor)) {
            return DomainError::makeFromCodeAlone(DomainErrorCode::HouseHasNoSpecifiedFloor);
        }

        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->setFloor($floor);
        return null;
    }

    /** @return DomainResult<Floor> */
    public function getApartmentFloor(ApartmentNumber $apartmentNumber): DomainResult
    {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        return DomainResult::makeValue($apartmentResult->getValue()->getFloor());
    }

    public function addApartmentAdvantageCategory(
        ApartmentNumber $apartmentNumber,
        AdvantageCategoryId $advantageCategory,
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->addAdvantageCategory($advantageCategory);
        return null;
    }

    public function removeApartmentAdvantageCategory(
        ApartmentNumber $apartmentNumber,
        AdvantageCategoryId $advantageCategory,
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->removeAdvantageCategory($advantageCategory);
        return null;
    }

    public function setApartmentPrice(
        ApartmentNumber $apartmentNumber,
        Money $price
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->setPrice($price);
        return null;
    }

    public function setApartmentStatus(
        ApartmentNumber $apartmentNumber,
        ApartmentStatus $status
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->setStatus($status);
        return null;
    }

    public function setApartmentName(
        ApartmentNumber $apartmentNumber,
        ?ShortNonBlankText $name
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->setApartmentName($name);
        return null;
    }

    public function setApartmentGeometry(
        ApartmentNumber $apartmentNumber,
        ApartmentGeometry $geometry
    ): ?DomainError {
        $apartmentResult = $this->getApartmentByApartmentNumberRequired($apartmentNumber);
        if ($apartmentResult->isFailure()) {
            return $apartmentResult->getError();
        }

        $apartmentResult->getValue()->setGeometry($geometry);
        return null;
    }

    protected function getApartmentIdxByApartmentNumber(ApartmentNumber $apartmentNumber): ?int
    {
        foreach ($this->apartments as $idx => $apartment) {
            if ($apartmentNumber->equals($apartment->getApartmentNumber())) {
                return $idx;
            }
        }
        return null;
    }

    /** @return DomainResult<Apartment, DomainError> */
    private function getApartmentByApartmentNumberRequired(ApartmentNumber $apartmentNumber): DomainResult
    {
        $apartmentIdx = $this->getApartmentIdxByApartmentNumber($apartmentNumber);
        if ($apartmentIdx === null) {
            return DomainResult::makeError(DomainError::makeFromCodeAlone(DomainErrorCode::SpecifiedApartmentNotFound));
        }

        return DomainResult::makeValue($this->apartments[$apartmentIdx]);
    }
}
