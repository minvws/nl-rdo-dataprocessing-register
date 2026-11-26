<?php

declare(strict_types=1);

use App\Filament\Resources\SnapshotResource;

it('has a model label', function (): void {
    expect(SnapshotResource::getModelLabel())
        ->toBe(__('snapshot.model_singular'));
});
