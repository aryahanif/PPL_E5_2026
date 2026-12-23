<?php

namespace App\Contracts;

use App\Data\Project;

/** Projects and their members from D-1 (PRD §9). */
interface ProjectDirectory
{
    public function find(string $projectId): ?Project;

    /** Active projects the account is a member of. @return list<Project> */
    public function activeForAccount(string $accountId): array;

    /** Projects the account is a member of that are not active (yet) in D-1. @return list<Project> */
    public function inactiveForAccount(string $accountId): array;
}
