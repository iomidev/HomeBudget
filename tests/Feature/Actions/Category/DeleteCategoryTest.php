<?php

use App\Actions\Category\DeleteCategory;
use App\Models\Category;

it('deletes the category', function () {
    $category = Category::factory()->create();

    app(DeleteCategory::class)->handle($category);

    $this->assertModelMissing($category);
});
