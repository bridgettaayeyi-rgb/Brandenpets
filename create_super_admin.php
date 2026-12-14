<?php

// Allow execution through the terminal only.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/core/core.php';

try {

    $db = Database::connect();
    $users = new UserClass();

    // Prevent duplicate super administrator setup.
    $result = $db->query(
        "SELECT id FROM users
         WHERE role = 'super_admin'
         LIMIT 1"
    );

    if ($result->num_rows > 0) {
        exit("A super administrator already exists.\n");
    }

    echo "=== brandenpets SUPER ADMIN SETUP ===\n\n";

    echo "Full name: ";
    $name = trim(fgets(STDIN));

    echo "Email: ";
    $email = strtolower(trim(fgets(STDIN)));

    echo "Phone number: ";
    $phone = trim(fgets(STDIN));

    if (
        strlen($name) < 2 ||
        strlen($name) > 150
    ) {
        exit("Invalid name.\n");
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 191
    ) {
        exit("Invalid email address.\n");
    }

    if (
        $phone !== '' &&
        !preg_match('/^\+?[0-9]{9,15}$/D', $phone)
    ) {
        exit("Invalid phone number.\n");
    }

    if ($users->emailExists($email)) {
        exit("Email address already exists.\n");
    }

    // Hide password input in the terminal.
    echo "Password: ";

    system('stty -echo');

    try {
        $password = rtrim(fgets(STDIN), "\r\n");

        echo "\nConfirm password: ";

        $confirmation = rtrim(fgets(STDIN), "\r\n");

    } finally {
        system('stty echo');
        echo "\n";
    }

    if (
        strlen($password) < 12 ||
        strlen($password) > 72
    ) {
        exit("Password must contain 12–72 bytes.\n");
    }

    if ($password !== $confirmation) {
        exit("Passwords do not match.\n");
    }

    $passwordHash = Security::hashPassword($password);

    unset($password, $confirmation);

    $adminId = $users->createStaff(
        $name,
        $email,
        $phone === '' ? null : $phone,
        $passwordHash,
        'super_admin'
    );

    if (!$adminId) {
        exit("Administrator creation failed.\n");
    }

    echo "\nSuper administrator created successfully.\n";
    echo "User ID: " . $adminId . "\n";
    echo "Email: " . $email . "\n";
    echo "Role: super_admin\n";
    echo "Status: active\n";

} catch (Throwable $e) {

    echo "\nERROR TYPE: " . get_class($e) . "\n";
    echo "ERROR MESSAGE: " . $e->getMessage() . "\n";
    echo "FILE: " . $e->getFile() . "\n";
    echo "LINE: " . $e->getLine() . "\n";

    exit(1);
}