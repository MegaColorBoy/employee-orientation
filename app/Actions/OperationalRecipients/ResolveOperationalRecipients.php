<?php

namespace App\Actions\OperationalRecipients;

use App\Models\OperationalRecipient;
use Illuminate\Database\Eloquent\Collection;

class ResolveOperationalRecipients
{
    /** @return Collection<int, OperationalRecipient> */
    public function handle(): Collection
    {
        return OperationalRecipient::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'email']);
    }
}
