<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Repository\UserRepositoryInterface;
use PDO;

final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }
    public function findByEmail(string $email): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }
    public function create(string $name, string $email, string $passwordHash): int
    {
        $s = $this->pdo->prepare("INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,'passenger')");
        $s->execute([$name,$email,$passwordHash]);
        return (int)$this->pdo->lastInsertId();
    }
}
