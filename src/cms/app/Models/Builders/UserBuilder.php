<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Enums\Authorization\Role;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<User>
 */
class UserBuilder extends Builder
{
    public function withOrganisation(Organisation $organisation): self
    {
        return $this->whereRelation('organisations', 'id', $organisation->id->toString());
    }

    public function invitableMandateHolders(Organisation $organisation, User $requestedBy): self
    {
        return $this->withOrganisation($organisation)
            ->whereNot('id', $requestedBy->id->toString())
            ->whereRelation('organisationRoles', static function (Builder $query) use ($organisation): void {
                $query->where([
                    'organisation_id' => $organisation->id->toString(),
                    'role' => Role::MANDATE_HOLDER,
                ]);
            });
    }

    public function withUnsignedSnapshotApprovals(): self
    {
        return $this->whereRelation('snapshotApprovals', static function (SnapshotApprovalBuilder $snapshotApprovalBuilder): void {
            $snapshotApprovalBuilder->unsigned();
        });
    }
}
