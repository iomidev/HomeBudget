<?php

namespace App\Actions\Category;

use App\Models\Category;
use Illuminate\Support\Facades\DB;

final class ArchiveCategory
{
    /**
     * Archive the category; for a main category, its subcategories too.
     *
     * Archived categories keep their history but are no longer offered for
     * new entries. Categories already archived keep their original date.
     *
     * @throws \Throwable
     */
    public function handle(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            $archivedAt = now();

            $category->children()->whereNull('archived_at')->update(['archived_at' => $archivedAt]);

            if ($category->archived_at === null) {
                $category->archived_at = $archivedAt;
                $category->save();
            }
        });
    }
}
