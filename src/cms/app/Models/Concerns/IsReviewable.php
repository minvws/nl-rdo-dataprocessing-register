<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Casts\CalendarDateCast;
use App\ValueObjects\CalendarDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Webmozart\Assert\Assert;

/**
 * @property CalendarDate|null $review_at
 */
trait IsReviewable
{
    final public function initializeIsReviewable(): void
    {
        $this->mergeCasts(['review_at' => CalendarDateCast::class]);
        $this->mergeFillable(['review_at']);
    }

    final public function getReviewAt(): ?CalendarDate
    {
        $reviewAt = $this->getAttribute('review_at');
        Assert::nullOrIsInstanceOf($reviewAt, CalendarDate::class);

        return $reviewAt;
    }

    final public function setReviewAt(?CalendarDate $reviewAt): void
    {
        $this->setAttribute('review_at', $reviewAt);
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    final public function whereReviewExpired(Builder $query): void
    {
        $query->whereDate($this->qualifyColumn('review_at'), '<', CalendarDate::instance(CarbonImmutable::now())->format('Y-m-d'));
    }

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    final public function whereReviewNotExpired(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNull($this->qualifyColumn('review_at'))
                ->orWhereNot(function (Builder $query): void {
                    $this->whereReviewExpired($query);
                });
        });
    }
}
