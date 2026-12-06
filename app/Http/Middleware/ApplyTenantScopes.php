<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRecipient;
use App\Models\Installer;
use App\Models\Note;
use App\Models\Opportunity;
use App\Models\People;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Scopes\TeamScope;
use App\Models\Supplier;
use App\Models\Task;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final readonly class ApplyTenantScopes
{
    public function handle(Request $request, Closure $next): mixed
    {
        $tenantId = Filament::getTenant()->getKey();

        User::addGlobalScope(
            filament()->getTenancyScopeName(),
            fn (Builder $query) => $query
                ->whereHas('teams', fn (Builder $query) => $query->where('teams.id', $tenantId))
                ->orWhereHas('ownedTeams', fn (Builder $query) => $query->where('teams.id', $tenantId))
        );

        Company::addGlobalScope(new TeamScope);
        People::addGlobalScope(new TeamScope);
        Opportunity::addGlobalScope(new TeamScope);
        Task::addGlobalScope(new TeamScope);
        Note::addGlobalScope(new TeamScope);
        Installer::addGlobalScope(new TeamScope);
        Supplier::addGlobalScope(new TeamScope);
        Product::addGlobalScope(new TeamScope);
        EmailCampaign::addGlobalScope(new TeamScope);
        EmailCampaignRecipient::addGlobalScope(new TeamScope);
        Quotation::addGlobalScope(new TeamScope);

        return $next($request);
    }
}
