<?php

class UserRepository
{
    private $pdo;

    public function __construct()
    {
        // database/db.php creates $pdo
        require dirname(__DIR__) . '/database/db.php';
        $this->pdo = $pdo;
    }

    // Find account using email
    public function findByEmail($email)
    {
        $stmt = $this->pdo->prepare(
            'SELECT user_id AS id, fullname, email, phone,
                    password_hash AS password, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $stmt->execute(['email' => strtolower(trim($email))]);

        return $stmt->fetch() ?: null;
    }

    // Register a customer account
    public function createCustomer($fullname, $email, $phone, $password)
    {
        $email = strtolower(trim($email));

        if ($this->findByEmail($email)) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (fullname, email, phone, password_hash, role)
             VALUES (:fullname, :email, :phone, :password_hash, :role)'
        );

        return $stmt->execute([
            'fullname'      => $fullname,
            'email'         => $email,
            'phone'         => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'customer'
        ]);
    }

    // Verify password
    public function verifyPassword($user, $password)
    {
        return $user && password_verify($password, $user['password']);
    }
}
