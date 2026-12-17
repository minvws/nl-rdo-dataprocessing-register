<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Models\Organisation;
use App\Models\User;
use App\Services\AuditLog\AuditLogEventFactory;
use App\Services\AuditLog\User\UserCreatedEvent;
use App\Services\AuditLog\User\UserRoleChangedEvent;
use MinVWS\AuditLogger\Events\Logging\AccountChangeLogEvent;
use MinVWS\AuditLogger\Loggers\LogEventInterface;

it('can create an logEvent from an event', function (): void {
    $user = User::factory()->create();

    $auditLogEventFactory = new AuditLogEventFactory();
    $logEvent = $auditLogEventFactory->fromApplicationEvent(new UserCreatedEvent($user));

    expect($logEvent)
        ->toBeInstanceOf(LogEventInterface::class);
});

it('logs the role, organisation, action and actor of a role change', function (): void {
    $user = User::factory()->create();
    $actor = User::factory()->create();
    $organisation = Organisation::factory()->create();

    $auditLogEventFactory = new AuditLogEventFactory();
    $logEvent = $auditLogEventFactory->fromApplicationEvent(
        new UserRoleChangedEvent($user, Role::MANDATE_HOLDER, $organisation, false, $actor),
    );

    expect($logEvent)
        ->toBeInstanceOf(AccountChangeLogEvent::class)
        ->and($logEvent->eventCode)
        ->toBe(AccountChangeLogEvent::EVENTCODE_ROLES)
        ->and($logEvent->target)
        ->toBe($user)
        ->and($logEvent->actor)
        ->toBe($actor)
        ->and($logEvent->data)
        ->toBe([
            'target_user_id' => $user->getAuditId(),
            'role' => Role::MANDATE_HOLDER->value,
            'organisation_id' => $organisation->id->toString(),
            'action' => 'revoked',
        ]);
});
