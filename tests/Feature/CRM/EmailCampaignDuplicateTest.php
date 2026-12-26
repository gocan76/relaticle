<?php

declare(strict_types=1);

use App\Actions\EmailCampaign\DuplicateEmailCampaign;
use App\Enums\EmailCampaignRecipientStatus;
use App\Enums\EmailCampaignStatus;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Filament\Facades\Filament;

beforeEach(function (): void {
    $this->user = User::factory()->withTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->actingAs($this->user);
    Filament::setTenant($this->team);
});

it('duplicates a campaign as an independent draft', function (): void {
    $company = Company::factory()->create(['team_id' => $this->team->getKey()]);

    $campaign = EmailCampaign::factory()->create([
        'team_id' => $this->team->getKey(),
        'status' => EmailCampaignStatus::Sent,
        'name' => 'Original campaign',
        'subject' => 'Hello',
        'body' => '<p>Body</p>',
        'from_email' => 'sender@acme.test',
        'scheduled_at' => now()->addDay(),
        'sent_at' => now(),
    ]);

    EmailCampaignRecipient::factory()->create([
        'team_id' => $this->team->getKey(),
        'campaign_id' => $campaign->getKey(),
        'company_id' => $company->getKey(),
        'recipient_email' => 'recipient@acme.test',
        'status' => EmailCampaignRecipientStatus::Sent,
        'sent_at' => now(),
    ]);

    $duplicate = resolve(DuplicateEmailCampaign::class)->execute($this->user, $campaign);

    expect($duplicate->getKey())->not->toBe($campaign->getKey())
        ->and($duplicate->status)->toBe(EmailCampaignStatus::Draft)
        ->and($duplicate->name)->toBe('Original campaign')
        ->and($duplicate->subject)->toBe('Hello')
        ->and($duplicate->from_email)->toBe('sender@acme.test')
        ->and($duplicate->scheduled_at)->toBeNull()
        ->and($duplicate->sent_at)->toBeNull();

    expect($duplicate->recipients)->toHaveCount(1);

    $recipient = $duplicate->recipients->first();

    expect($recipient->recipient_email)->toBe('recipient@acme.test')
        ->and($recipient->status)->toBe(EmailCampaignRecipientStatus::Pending)
        ->and($recipient->selected)->toBeTrue()
        ->and($recipient->sent_at)->toBeNull();
});
