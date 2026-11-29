<?php

namespace StillCode\ArPhpLaravel;

trait SearchAr
{
    public function scopeSearchAr(mixed $query, string $search, string $field, string $mode = 'OR'): mixed
    {
        return Macroables::setSearchWheres($query, $search, $field, $mode);
    }
}
