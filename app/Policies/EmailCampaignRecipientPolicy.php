<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EmailCampaignRecipient;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

final readonly class EmailCampaignRecipientPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasVerifiedEmail() && $user->currentTeam !== null;
    }

    public function view(User $user, EmailCampaignRecipient $recipient): bool
    {
        return $user->belongsToTeamId($recipient->team_id);
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail() && $user->currentTeam !== null;
    }

    public function update(User $user, EmailCampaignRecipient $recipient): bool
    {
        return $user->belongsToTeamId($recipient->team_id);
    }

    public function delete(User $user, EmailCampaignRecipient $recipient): bool
    {
        return $user->belongsToTeamId($recipient->team_id);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasVerifiedEmail() && $user->currentTeam !== null;
    }
}
