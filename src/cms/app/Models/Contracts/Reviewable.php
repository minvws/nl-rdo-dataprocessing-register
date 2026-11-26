<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use App\ValueObjects\CalendarDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface Reviewable
{
    public function getReviewAt(): ?CalendarDate;

    public function setReviewAt(?CalendarDate $reviewAt): void;

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    public function whereReviewExpired(Builder $query): void;

    /**
     * @template TModel of Model
     *
     * @param Builder<TModel> $query
     */
    public function whereReviewNotExpired(Builder $query): void;
}
