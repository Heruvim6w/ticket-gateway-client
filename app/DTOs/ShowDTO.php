<?php

namespace App\DTOs;

class ShowDTO
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}

    public static function fromProvider(array $data): self
    {
        return new self(
            (int)($data['id'] ?? 0),
            (string)($data['name'] ?? ($data['title'] ?? ''))
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}

