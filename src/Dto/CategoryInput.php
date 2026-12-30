<?php

namespace App\Dto;

class CategoryInput
{
    public ?string $name;
    public ?string $description;

    public function wasSent(string $field): bool
    {
        return array_key_exists($field, get_object_vars($this));
    }
}
