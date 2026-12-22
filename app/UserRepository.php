<?php
// File: UserRepository.php
// Author: Sharifah Nur Farahin Binti Wan Bujang (106292)
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDbConnection();
    }

    public function findByEmail(string $email) : ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *FROM users WHERE email = :email LIMIT 1"
        );

        $stmt->execute([
            ':email' => strtolower(trim($email))
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function findById(int $userId) : ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE user_id = :id LIMIT 1"
        );

        $stmt->execute([':id' => $userId]);
        $user = $stmt -> fetch(PDO::FETCH_ASSOC);
        
        return $user ?: null;
    }

    public function register(array $data) : bool 
    {
        $sql = "INSERT INTO users (full_name, email, contact_number, delivery_address, postcode, city, state, password, role, account_status)
        VALUES (:name, :email, :contact, :address, :postcode, :city, :state, :password, 'member',1)";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':name' => trim($data['full_name']),
            ':email' => strtolower(trim($data['email'])),
            ':contact' => trim($data['contact_number']),
            ':address' => trim($data['delivery_address']),
            ':postcode' => trim($data['postcode']),
            ':city' => trim($data['city']),
            ':state' => $data['state'],
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT)
        ]);
    }

    public function updateProfile(int $userId, array $data) : bool 
    {
        $sql = "UPDATE users SET full_name = :name, contact_number = :contact, delivery_address = :address, postcode = :postcode, city = :city, state = :state
        WHERE user_id = :id AND role = 'member'";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':name' => trim($data['full_name']),
            ':contact' => trim($data['contact_number']),
            ':address' => trim($data['delivery_address']),
            ':postcode' => trim($data['postcode']),
            ':city' => trim($data['city']),
            ':state' => $data['state'],
            ':id' => $userId
        ]);
    }
}