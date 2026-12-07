<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

class Search
{
    public static function pattern(?string $needle): string
    {
        return '%'.addcslashes(trim((string) $needle), '\\%_').'%';
    }

    public static function anyField(Builder $query, array $fields, ?string $needle): Builder
    {
        $pattern = self::pattern($needle);

        return $query->where(function ($q) use ($fields, $pattern) {
            foreach ($fields as $field) {
                $q->orWhereLike($field, $pattern, caseSensitive: false);
            }
        });
    }
}
