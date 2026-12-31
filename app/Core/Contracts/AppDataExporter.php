<?php

namespace App\Core\Contracts;

use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface AppDataExporter
{
    public function key(): string;

    public function label(): string;

    public function description(): string;

    public function download(?User $user = null): StreamedResponse;
}
