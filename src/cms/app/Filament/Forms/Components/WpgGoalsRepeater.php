<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Facades\Authentication;
use App\Filament\Forms\Components\Repeater\ConfirmRepeaterItemDelete;
use App\Filament\TenantScoped;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Webmozart\Assert\Assert;

use function __;
use function array_map;
use function sprintf;

class WpgGoalsRepeater extends Repeater
{
    public static function make(?string $name = null): static
    {
        return parent::make($name ?? 'wpgGoals')
            ->label(__('wpg_goal.model_plural'))
            ->relationship(modifyQueryUsing: TenantScoped::getAsClosure())
            ->schema(self::getWpgGoalSchema())
            ->defaultItems(0)
            ->collapsible()
            ->orderColumn()
            ->reorderableWithButtons()
            ->itemLabel(static function (array $state): ?string {
                Assert::keyExists($state, 'description');
                Assert::nullOrString($state['description']);

                return $state['description'];
            })
            ->addActionLabel(__('wpg_goal.add_action_label'))
            ->deleteAction(ConfirmRepeaterItemDelete::configure(...));
    }

    /**
     * @return array<Component>
     */
    private static function getWpgGoalSchema(): array
    {
        return [
            Textarea::make('description')
                ->label(__('wpg_goal.description'))
                ->required()
                ->columnSpanFull(),
            ...self::getArticleToggles(),
            Textarea::make('explanation')
                ->label(__('wpg_goal.explanation'))
                ->columnSpanFull()
                ->required(),
            Hidden::make('organisation_id')
                ->default(Authentication::organisation()->id->toString()),
        ];
    }

    /**
     * @return array<Toggle>
     */
    private static function getArticleToggles(): array
    {
        $fields = [
            'article_2',
            'article_5',
            'article_8',
            'article_9',
            'article_10_1a',
            'article_10_1b',
            'article_10_1c',
            'article_12',
            'article_13_1',
            'article_13_2',
            'article_13_3',
        ];

        return array_map(static function (string $name) use ($fields) {
            return Toggle::make($name)
                ->label(__(sprintf('wpg_goal.%s', $name)))
                ->accepted(static function (Get $get) use ($fields): bool {
                    foreach ($fields as $field) {
                        if ($get($field) === true) {
                            return false;
                        }
                    }

                    return true;
                })
                ->validationMessages([
                    'accepted' => __('wpg_goal.article_required_message'),
                ])
                ->live();
        }, $fields);
    }
}
