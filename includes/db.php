<?php
$host = 'localhost';
$db   = 'bibliotheque';
$user = 'root';
$pass = ''; // Par défaut sur XAMPP, le mot de passe est vide
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => true,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // En production, ne pas afficher l'erreur brute
     die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>