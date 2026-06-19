<?php

use App\Application\Events\DTOs\EventListingFilter;
use App\Application\Events\Queries\EventListingQuery;
use App\Domain\Events\Enums\EventStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

describe('EventListingQuery', function () {
    it('applies status filter', function () {
        $query = new EventListingQuery;
        $filter = new EventListingFilter(status: EventStatus::Published);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')->once()->with('status', 'published')->andReturnSelf();

        $result = $query->apply($builder, $filter);
        expect($result)->toBe($builder);
    });

    it('applies from date filter', function () {
        $from = CarbonImmutable::parse('2024-01-01');
        $filter = new EventListingFilter(from: $from);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')->once()->with('created_time', '>=', $from->timestamp)->andReturnSelf();

        (new EventListingQuery)->apply($builder, $filter);
    });

    it('applies to date filter', function () {
        $to = CarbonImmutable::parse('2024-12-31');
        $filter = new EventListingFilter(to: $to);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')->once()->with('created_time', '<=', $to->timestamp)->andReturnSelf();

        (new EventListingQuery)->apply($builder, $filter);
    });

    it('applies location filter', function () {
        $filter = new EventListingFilter(location: 'London');

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')->once()->with('location_label', 'London')->andReturnSelf();

        (new EventListingQuery)->apply($builder, $filter);
    });

    it('skips empty location filter', function () {
        $filter = new EventListingFilter(location: '');

        $builder = Mockery::mock(Builder::class);
        $builder->shouldNotReceive('where');

        (new EventListingQuery)->apply($builder, $filter);
    });

    it('applies no clauses when filter is empty', function () {
        $filter = new EventListingFilter;

        $builder = Mockery::mock(Builder::class);
        $builder->shouldNotReceive('where');

        (new EventListingQuery)->apply($builder, $filter);
    });
});
