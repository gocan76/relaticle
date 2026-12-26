<?php

declare(strict_types=1);

use App\Actions\EmailCampaign\SendEmailCampaign;
use App\Enums\EmailCampaignRecipientStatus;
use App\Enums\EmailCampaignStatus;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Testing\Fakes\PendingBatchFake;

beforeEach(function (): void {
    $this->user = User::factory()->withTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->actingAs($this->user);
    Filament::setTenant($this->team);
});

it('resends a campaign and resets its recipients to pending', function (EmailCampaignStatus $status): void {
    Bus::fake();

    $company = Company::factory()->create(['team_id' => $this->team->getKey()]);

    $campaign = EmailCampaign::factory()->create([
        'team_id' => $this->team->getKey(),
        'status' => $status,
    ]);

    $recipient = EmailCampaignRecipient::factory()->create([
        'team_id' => $this->team->getKey(),
        'campaign_id' => $campaign->getKey(),
        'company_id' => $company->getKey(),
        'recipient_email' => 'recipient@acme.test',
        'status' => EmailCampaignRecipientStatus::Sent,
        'sent_at' => now(),
    ]);

    $result = resolve(SendEmailCampaign::class)->execute($this->user, $campaign);

    expect($result->status)->toBe(EmailCampaignStatus::Sending);

    $recipient->refresh();

    expect($recipient->status)->toBe(EmailCampaignRecipientStatus::Pending)
        ->and($recipient->sent_at)->toBeNull()
        ->and($recipient->error)->toBeNull();

    Bus::assertBatched(fn (PendingBatchFake $batch): bool => $batch->name === "email-campaign:{$campaign->getKey()}");
})->with([
    EmailCampaignStatus::Sent,
    EmailCampaignStatus::Sending,
]);

it('sends the email only to selected recipients', function (): void {
    Bus::fake();

    $company = Company::factory()->create(['team_id' => $this->team->getKey()]);

    $campaign = EmailCampaign::factory()->create([
        'team_id' => $this->team->getKey(),
        'status' => EmailCampaignStatus::Draft,
    ]);

    $selected = EmailCampaignRecipient::factory()->create([
        'team_id' => $this->team->getKey(),
        'campaign_id' => $campaign->getKey(),
        'company_id' => $company->getKey(),
        'recipient_email' => 'selected@acme.test',
        'status' => EmailCampaignRecipientStatus::Pending,
        'selected' => true,
    ]);

    EmailCampaignRecipient::factory()->create([
        'team_id' => $this->team->getKey(),
        'campaign_id' => $campaign->getKey(),
        'company_id' => $company->getKey(),
        'recipient_email' => 'deselected@acme.test',
        'status' => EmailCampaignRecipientStatus::Pending,
        'selected' => false,
    ]);

    resolve(SendEmailCampaign::class)->execute($this->user, $campaign);

    Bus::assertBatched(fn (PendingBatchFake $batch): bool => $batch->jobs->count() === 1
        && $batch->jobs->first()->recipientId === $selected->getKey());
});
