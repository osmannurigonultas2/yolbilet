<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\UserRepositoryInterface;
use DomainException;

final class AuthService
{
    public function __construct(private UserRepositoryInterface $users)
    {
    }

    public function authenticate(string $email, string $password): array
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            throw new DomainException('E-posta veya parola hatalı.');
        }

        return [
            'id' => (int)$user['id'],
            'name' => $user['full_name'] ?? $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    public function register(string $name, string $email, string $password): int
    {
        $name = trim($name);
        $cleanEmail = filter_var(mb_strtolower(trim($email)), FILTER_VALIDATE_EMAIL);
        if (mb_strlen($name) < 3 || !$cleanEmail || mb_strlen($password) < 8) {
            throw new DomainException('Ad soyad (en az 3 karakter), geçerli e-posta ve en az 8 karakterli parola girin.');
        }
        if ($this->users->findByEmail($cleanEmail)) {
            throw new DomainException('Bu e-posta adresi zaten kayıtlı.');
        }

        return $this->users->create($name, $cleanEmail, password_hash($password, PASSWORD_DEFAULT));
    }
}
