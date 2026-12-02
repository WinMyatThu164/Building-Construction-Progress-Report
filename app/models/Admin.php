<?php
declare(strict_types=1);

class Admin
{
    public function __construct(
        private PDO $db
    ) {}

    // အသုံးပြုသူအမည်ဖြင့် Admin ရှာဖွေခြင်း
    public function findByUsername(string $username): ?array
    {
        $sql = "
            SELECT id, username, email, password,
                   full_name, is_active
            FROM admins
            WHERE username = :username
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'username' => $username
        ]);

        $admin = $stmt->fetch();

        return $admin ?: null;
    }

    // နောက်ဆုံးဝင်ရောက်ချိန် မှတ်တမ်းတင်ခြင်း
    public function updateLastLogin(int $adminId): void
    {
        $sql = "
            UPDATE admins
            SET last_login_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id' => $adminId
        ]);
    }
}
