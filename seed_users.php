<?php
require_once "config/database.php";

$users = [
    [
        'full_name' => 'Admin Shop',
        'email' => 'admin@gmail.com',
        'password' => '123456',
        'phone' => '0900000001',
        'role' => 'admin'
    ],
    [
        'full_name' => 'Nguyen Van A',
        'email' => 'user@gmail.com',
        'password' => '123456',
        'phone' => '0900000002',
        'role' => 'customer'
    ]
];

foreach ($users as $user) {
    $email = $user['email'];

    $checkSql = "SELECT id FROM users WHERE email = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $email);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);

        $insertSql = "INSERT INTO users (full_name, email, password, phone, role, status)
                      VALUES (?, ?, ?, ?, ?, 1)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param(
            "sssss",
            $user['full_name'],
            $user['email'],
            $hashedPassword,
            $user['phone'],
            $user['role']
        );
        $insertStmt->execute();

        echo "Đã thêm: " . $user['email'] . "<br>";
    } else {
        echo "Đã tồn tại: " . $user['email'] . "<br>";
    }
}

echo "<br>Seed users xong. Có thể xóa file seed_users.php.";
?>