<?php
/**
 * Génère et applique les vrais hashes bcrypt après l'import des seeds.
 * Usage : php database/fix_passwords.php
 */
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';

$pdo = Database::getInstance();

$passwords = [
    'admin@rdvmedical.cm'        => 'Admin@1234',
    'marie.djiofack@rdvmedical.cm' => 'Medecin@1234',
    'eric.ngono@rdvmedical.cm'     => 'Medecin@1234',
    'sophie.fotso@rdvmedical.cm'   => 'Medecin@1234',
    'achille.mbarga@rdvmedical.cm' => 'Medecin@1234',
    'grace.tchoumi@rdvmedical.cm'  => 'Medecin@1234',
];
// patients share the same password
$patients = $pdo->query("SELECT email FROM users WHERE role='patient'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($patients as $email) {
    $passwords[$email] = 'Patient@1234';
}

$stmt = $pdo->prepare("UPDATE users SET password=? WHERE email=?");
foreach ($passwords as $email => $plain) {
    $hash = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt->execute([$hash, $email]);
    echo "Updated: $email\n";
}
echo "Done.\n";
