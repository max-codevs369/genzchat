<?php

namespace App\Livewire;

use App\Support\Search;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Livewire\Chat\Group\Members;

class GroupMembers extends Members
{
    protected function loadParticipants(): void
    {
        $searchable = $this->panel()->getSearchableAttributes();
        $this->participants = $this->participants ?? collect();

        $page = $this->conversation->participants()
            ->with('participantable')
            ->when(trim((string) $this->search) !== '', function ($query) use ($searchable) {
                $query->whereHas('participantable', function ($people) use ($searchable) {
                    $columns = Schema::getColumnListing($people->getModel()->getTable());
                    Search::anyField($people, array_values(array_intersect($searchable, $columns)) ?: ['name'], $this->search);
                });
            })
            ->orderByRaw('CASE role WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 ELSE 4 END', [
                ParticipantRole::OWNER->value,
                ParticipantRole::ADMIN->value,
                ParticipantRole::PARTICIPANT->value,
            ])
            ->latest('updated_at')
            ->paginate(10, ['*'], 'page', $this->page);

        $this->canLoadMore = $page->hasMorePages();
        $this->participants = $this->participants->merge($page->items())->unique('id');
    }
}
