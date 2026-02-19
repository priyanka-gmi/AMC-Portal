<?php

declare(strict_types=1);

class AIAgentService
{
    public function scoreClientRisk(array $clientData): array
    {
        return [
            'status' => 'stub',
            'score' => null,
            'message' => 'AI scoring service placeholder for future extension.',
            'input' => $clientData,
        ];
    }
}
