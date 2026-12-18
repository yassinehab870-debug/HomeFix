<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\RequestStatus;
use App\Domain\Urgency;
use LogicException;

/**
 * Builder pattern (lecture 6) for a new ServiceRequest.
 *
 * ServiceRequest has a long constructor (lecture 8, "long parameter list"): most of its
 * parameters are filled later by the system (assigned technician, final price, dates).
 * A new request needs only some of them. The builder lets the caller run just the steps it
 * needs, in any order, and build() checks that the required parts are there.
 *
 *   $request = (new ServiceRequestBuilder())
 *       ->forCustomer(7)->inCategory(1)
 *       ->describedAs('Leaking tap', 'Water drips under the sink...')
 *       ->withUrgency('Today')
 *       ->at('Maadi, Cairo', 'Building 7, Floor 2')
 *       ->build();
 */
final class ServiceRequestBuilder
{
    private ?int $customerId = null;
    private ?int $categoryId = null;
    private ?string $title = null;
    private ?string $description = null;
    private string $urgency = Urgency::FLEXIBLE;
    private ?string $preferredTime = null;
    private ?float $budget = null;
    private ?string $district = null;
    private ?string $locationDetails = null;

    public function forCustomer(int $customerId): self
    {
        $this->customerId = $customerId;
        return $this;
    }

    public function inCategory(int $categoryId): self
    {
        $this->categoryId = $categoryId;
        return $this;
    }

    public function describedAs(string $title, string $description): self
    {
        $this->title = $title;
        $this->description = $description;
        return $this;
    }

    public function withUrgency(string $urgency): self
    {
        $this->urgency = $urgency;
        return $this;
    }

    public function preferredAt(?string $preferredTime): self
    {
        $this->preferredTime = $preferredTime;
        return $this;
    }

    public function withBudget(?float $budget): self
    {
        $this->budget = $budget;
        return $this;
    }

    public function at(?string $district, ?string $locationDetails): self
    {
        $this->district = $district;
        $this->locationDetails = $locationDetails;
        return $this;
    }

    /** Returns the product: a new request with status pending and no id yet. */
    public function build(): ServiceRequest
    {
        if ($this->customerId === null || $this->categoryId === null || $this->title === null || $this->description === null) {
            throw new LogicException('A service request needs a customer, a category, a title and a description.');
        }

        return new ServiceRequest(
            null,
            $this->customerId,
            $this->categoryId,
            $this->title,
            $this->description,
            $this->urgency,
            RequestStatus::PENDING,
            $this->preferredTime,
            $this->budget,
            $this->district,
            $this->locationDetails
        );
    }
}
