<?php

namespace App\Enums;

enum UserRole: string
{
    /** Full permission across the whole platform, including deleting any household. */
    case Admin = 'admin';

    /** Owns their household and may delete it. */
    case Owner = 'owner';

    /** Belongs to a household without owning it. */
    case Member = 'member';
}
