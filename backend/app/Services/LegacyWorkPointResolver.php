<?php

namespace App\Services;

use App\Models\Post;
use App\Models\WorkPoint;

class LegacyWorkPointResolver
{
    public function resolvePost(int|WorkPoint $workPoint): ?Post
    {
        $workPointId = $workPoint instanceof WorkPoint ? $workPoint->id : $workPoint;

        return Post::query()->where('legacy_work_point_id', $workPointId)->first();
    }
}
