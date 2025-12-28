<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration (copied from config.php)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'e_arsip');
define('DB_USER', 'root');
define('DB_PASS', '');

echo "<h1>Database Debug</h1>";

try {
    // Attempt connection
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''))"
        ]
    );
    echo "<p style='color:green'>Database connection successful.</p>";

    // Test Categories Query (Exact query from CategoryController)
    echo "<h2>Testing Categories Query</h2>";
    $sql = "SELECT c.*, COUNT(d.id) as document_count 
            FROM categories c 
            LEFT JOIN documents d ON c.id = d.category_id 
            GROUP BY c.id 
            ORDER BY c.name";

    $stmt = $pdo->query($sql);
    $categories = $stmt->fetchAll();

    echo "<pre>";
    print_r($categories);
    echo "</pre>";

    if (empty($categories)) {
        echo "<p style='color:orange'>Query returned 0 categories. The table might be empty.</p>";

        // Check raw table
        echo "<h3>Checking Raw 'categories' Table</h3>";
        $stmtRaw = $pdo->query("SELECT * FROM categories");
        $rawCats = $stmtRaw->fetchAll();
        echo "<pre>";
        print_r($rawCats);
        echo "</pre>";
    }

} catch (PDOException $e) {
    echo "<p style='color:red'>Database Error: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p style='color:red'>General Error: " . $e->getMessage() . "</p>";
}
