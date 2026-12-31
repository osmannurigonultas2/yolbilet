<?php

declare(strict_types=1);

namespace App\Repository\Json;

use App\Repository\UserRepositoryInterface;

final class JsonUserRepository implements UserRepositoryInterface
{
    public function __construct(private JsonStore $store)
    {
    }
    public function findByEmail(string $email): ?array
    {
        foreach ($this->store->read()['users'] ?? [] as $user) {
            if (strcasecmp($user['email'], $email) === 0) {
                return $user;
            }
        } return null;
    }
    public function create(string $name, string $email, string $passwordHash): int
    {
        return $this->store->update(static function (array &$d) use ($name, $email, $passwordHash): int {
            $id = count($d['users'] ?? []) + 1;
            $d['users'][] = ['id' => $id,'name' => $name,'email' => $email,'password_hash' => $passwordHash,'role' => 'passenger'];
            return $id;
        });
    }
}
