<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\OwnerInvitation;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TapLoopNotification;
use Illuminate\Support\Str;

class OwnerInvitationService
{
    public function isEmailDeliveryConfigured(): bool
    {
        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['log', 'array', ''], true)) {
            return false;
        }

        if ($mailer === 'smtp') {
            $host = strtolower(trim((string) config('mail.mailers.smtp.host', '')));
            if ($host === '' || str_contains($host, 'example.com') || str_contains($host, 'mailpit') || $host === 'localhost' || $host === '127.0.0.1') {
                return false;
            }
        }

        return true;
    }

    /**
     * Issue a secure, expiring one-time invitation for a Business Owner to set their own password.
     *
     * @return array{invitation: OwnerInvitation, plain_token: string, url: string, email_sent: bool}
     */
    public function issue(Tenant $tenant, User $owner, ?User $actor = null, int $ttlHours = 72): array
    {
        OwnerInvitation::where('tenant_id', $tenant->id)
            ->where('user_id', $owner->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $plainToken = Str::random(48);
        $url = route('owner_invite.show', ['token' => $plainToken]);
        $emailReady = $this->isEmailDeliveryConfigured();
        $emailSent = false;

        $invitation = OwnerInvitation::create([
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
            'invited_by_user_id' => $actor?->id,
            'email' => $owner->email,
            'token_hash' => hash('sha256', $plainToken),
            'sent_via' => $emailReady ? 'email' : 'manual_link',
            'expires_at' => now()->addHours($ttlHours),
        ]);

        try {
            $owner->notify(new TapLoopNotification(
                category: 'owner_invitation',
                title: "Activate your TapLoop workspace — {$tenant->name}",
                message: 'Your business workspace is ready. Set your personal password using this expiring activation link.',
                actionUrl: $url,
                actionLabel: 'Activate Business Account',
                sendEmail: $emailReady,
            ));
            $emailSent = $emailReady;
        } catch (\Throwable) {
            $invitation->update(['sent_via' => 'manual_link']);
            $emailSent = false;
        }

        AuditLog::record(
            action: 'owner_invitation.issued',
            description: "Issued activation invitation for {$owner->email} ({$tenant->name}) via {$invitation->sent_via}",
            tenantId: $tenant->id,
            userId: $actor?->id,
            entityType: OwnerInvitation::class,
            entityId: $invitation->id,
            metadata: [
                'email' => $owner->email,
                'sent_via' => $invitation->sent_via,
                'expires_at' => $invitation->expires_at?->toIso8601String(),
            ],
        );

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
            'url' => $url,
            'email_sent' => $emailSent,
        ];
    }

    public function revokePendingForTenant(Tenant $tenant, ?User $actor = null): int
    {
        $count = OwnerInvitation::where('tenant_id', $tenant->id)
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        if ($count > 0) {
            AuditLog::record(
                action: 'owner_invitation.revoked',
                description: "Revoked {$count} pending owner invitation(s) for {$tenant->name}",
                tenantId: $tenant->id,
                userId: $actor?->id,
                entityType: Tenant::class,
                entityId: $tenant->id,
            );
        }

        return $count;
    }
}
