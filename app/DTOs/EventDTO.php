<?php

namespace App\DTOs;

class EventDTO
{
    public function __construct(
        public int $id,
        public int $showId,
        public string $date,
    ) {}

    public static function fromProvider(array $data): self
    {
        return new self(
            (int)($data['id'] ?? 0),
            (int)($data['showId'] ?? $data['show_id'] ?? 0),
            (string)($data['date'] ?? $data['datetime'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'showId' => $this->showId,
            'date' => $this->date,
        ];
    }
}

