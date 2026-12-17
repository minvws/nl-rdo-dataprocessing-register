<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Models\Contracts\SnapshotSource;
use Filament\Actions\RestoreAction;
use Illuminate\Database\Eloquent\Model;
use Webmozart\Assert\Assert;

use function __;

class RestoreRecordAction extends RestoreAction
{
    public static function title(Model $record): string
    {
        if ($record instanceof SnapshotSource) {
            return $record->getDisplayName();
        }

        $name = $record->getAttribute('name');
        Assert::string($name);

        return $name;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->recordTitle(self::title(...))
            ->successNotificationTitle(
                fn (): string => __('general.restored_notification_title', ['name' => $this->getRecordTitle()]),
            );
    }
}
