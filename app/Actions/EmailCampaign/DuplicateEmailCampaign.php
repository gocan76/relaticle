<?php

declare(strict_types=1);

namespace App\Actions\EmailCampaign;

use App\Enums\EmailCampaignRecipientStatus;
use App\Enums\EmailCampaignStatus;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class DuplicateEmailCampaign
{
    /**
     * Create a standalone copy of the given campaign as a draft, with its
     * recipients re-snapshotted as pending and all selected.
     */
    public function execute(User $user, EmailCampaign $campaign): EmailCampaign
    {
        abort_unless($user->can('create', EmailCampaign::class), 403);
        abort_unless($user->can('view', $campaign), 403);

        return DB::transaction(function () use ($campaign): EmailCampaign {
            $duplicate = EmailCampaign::query()->create([
                'team_id' => $campaign->team_id,
                'name' => $campaign->name,
                'subject' => $campaign->subject,
                'body' => $campaign->body,
                'attachment_path' => $campaign->attachment_path,
                'from_email' => $campaign->from_email,
                'filter_criteria' => $campaign->filter_criteria,
                'status' => EmailCampaignStatus::Draft,
                'scheduled_at' => null,
                'sent_at' => null,
            ]);

            $duplicate->recipients()->createMany(
                $campaign->recipients->map(
                    static fn (EmailCampaignRecipient $recipient): array => [
                        'team_id' => $campaign->team_id,
                        'company_id' => $recipient->company_id,
                        'recipient_email' => $recipient->recipient_email,
                        'recipient_name' => $recipient->recipient_name,
                        'status' => EmailCampaignRecipientStatus::Pending->value,
                        'selected' => true,
                        'sent_at' => null,
                        'error' => null,
                    ],
                )->all(),
            );

            return $duplicate;
        });
    }
}
