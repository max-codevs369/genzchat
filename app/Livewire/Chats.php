<?php

namespace App\Livewire;

use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Wirechat\Wirechat\Livewire\Chats\Chats as BaseChats;

class Chats extends BaseChats
{
    protected function applySearchConditions($query): Builder
    {
        $searchable = $this->panel()->getSearchableAttributes();
        $needle = $this->search;

        return $query->withDeleted()->where(function ($query) use ($searchable, $needle) {
            $query->whereHas('participants', function ($participants) use ($searchable, $needle) {
                $participants->whereHas('participantable', function ($people) use ($searchable, $needle) {
                    $columns = Schema::getColumnListing($people->getModel()->getTable());
                    Search::anyField($people, array_values(array_intersect($searchable, $columns)) ?: ['name'], $needle);
                });
            });

            $query->orWhereHas('group', fn ($group) => Search::anyField($group, ['name', 'description'], $needle));
        });
    }
}
