<?php

namespace App\DTOs;

class PlaceDTO
{
    public function __construct(
        public int $id,
        public float $x,
        public float $y,
        public float $width,
        public float $height,
        public bool $is_available,
    ) {}

    public static function fromProvider(array $data): self
    {
        return new self(
            (int)($data['id'] ?? 0),
            (float)($data['x'] ?? $data['left'] ?? 0),
            (float)($data['y'] ?? $data['top'] ?? 0),
            (float)($data['width'] ?? $data['w'] ?? 0),
            (float)($data['height'] ?? $data['h'] ?? 0),
            (bool)($data['is_available'] ?? $data['available'] ?? ($data['isAvailable'] ?? false))
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'x' => $this->x,
            'y' => $this->y,
            'width' => $this->width,
            'height' => $this->height,
            'is_available' => $this->is_available,
        ];
    }
}

