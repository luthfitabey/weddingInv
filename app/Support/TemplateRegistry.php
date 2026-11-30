<?php

namespace App\Support;

use InvalidArgumentException;

class TemplateRegistry
{
    public function all(): array
    {
        return config('invitation_templates', []);
    }

    public function get(string $registryKey): array
    {
        $registry = $this->all();

        if (! array_key_exists($registryKey, $registry)) {
            throw new InvalidArgumentException("Template registry key tidak terdaftar: {$registryKey}");
        }

        $definition = $registry[$registryKey];
        if (! view()->exists($definition['view'])) {
            throw new InvalidArgumentException("View template tidak ditemukan: {$definition['view']}");
        }

        return $definition;
    }

    public function isRegistered(string $registryKey): bool
    {
        return array_key_exists($registryKey, $this->all());
    }

    public function view(string $registryKey): string
    {
        return $this->get($registryKey)['view'];
    }
}
