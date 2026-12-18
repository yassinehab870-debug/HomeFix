<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessRuleException;
use App\Core\Validator;
use App\Domain\RequestStatus;
use App\Events\EventDispatcher;
use App\Events\ReviewSubmitted;
use App\Models\Review;
use App\Models\User;
use App\Repositories\ReviewRepositoryInterface;
use App\Support\Text;

/** FR-2.4: one review per completed request, editable by its author; ratings recalculated. */
final class ReviewService
{
    public const NOT_COMPLETED = 'You can review a job only after it has been completed.';

    public function __construct(
        private ReviewRepositoryInterface $reviews,
        private RequestService $requests,
        private EventDispatcher $events
    ) {
    }

    /**
     * Create the review, or update it if the customer already left one.
     *
     * @param array<string, mixed> $input rating (1–5), comment (optional)
     * @return bool true when a new review was created
     */
    public function submit(User $customer, int $requestId, array $input): bool
    {
        $request = $this->requests->findOwned($customer, $requestId);
        if ($request->status() !== RequestStatus::COMPLETED || $request->assignedTechnicianId() === null) {
            throw new BusinessRuleException(self::NOT_COMPLETED);
        }

        self::validate($input);
        $rating = (int) $input['rating'];
        $comment = Text::nullable($input['comment'] ?? null);

        $existing = $this->reviews->findByRequest($requestId);
        if ($existing !== null) {
            $this->reviews->update((int) $existing->id(), $rating, $comment);
            return false;
        }

        $this->reviews->create(new Review(
            null,
            $requestId,
            (int) $customer->id(),
            $request->assignedTechnicianId(),
            $rating,
            $comment
        ));
        $this->events->dispatch(new ReviewSubmitted($request, $request->assignedTechnicianId(), $rating));
        return true;
    }

    /** @param array<string, mixed> $input */
    private static function validate(array $input): void
    {
        Validator::make($input, [
            'rating'  => 'required|integer|between:1,5',
            'comment' => 'nullable|max_length:1000',
        ], ['comment' => 'Comment'], [
            'rating.required' => 'Please select a rating.',
            'rating.integer'  => 'Please select a rating.',
            'rating.between'  => 'Please select a rating.',
        ])->throwIfFailed();
    }
}
