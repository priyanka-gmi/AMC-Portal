<?php

declare(strict_types=1);

class AsanaService
{
    public function syncTask(array $payload): array
    {
        return [
            'status' => 'stub',
            'message' => 'Asana integration is ready for future extension.',
            'payload' => $payload,
        ];
    }
}
