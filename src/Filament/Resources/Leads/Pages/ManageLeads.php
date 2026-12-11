<?php

declare(strict_types=1);

namespace PrismCms\Leads\Filament\Resources\Leads\Pages;

use Filament\Resources\Pages\ManageRecords;
use PrismCms\Leads\Filament\Resources\Leads\LeadResource;

class ManageLeads extends ManageRecords
{
    protected static string $resource = LeadResource::class;
}
