<?php
// setup.php
require_once 'config/db.php';

$sql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    color VARCHAR(20) DEFAULT '#000000'
);

CREATE TABLE IF NOT EXISTS budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    budget_month VARCHAR(7) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    expense_date DATE NOT NULL,
    note VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ai_insights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    insights TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
";

try {
    $pdo->exec($sql);
    
    // Check if user exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert dummy user
        $pdo->exec("INSERT INTO users (name, email) VALUES ('Demo User', 'demo@example.com')");
        $userId = $pdo->lastInsertId();
        
        // Insert Categories
        $categories = [
            ['Food', '#FF6384'],
            ['Transport', '#36A2EB'],
            ['Shopping', '#FFCE56'],
            ['Bills', '#4BC0C0'],
            ['Entertainment', '#9966FF']
        ];
        
        $catIds = [];
        foreach ($categories as $cat) {
            $stmt = $pdo->prepare("INSERT INTO categories (name, color) VALUES (?, ?)");
            $stmt->execute($cat);
            $catIds[$cat[0]] = $pdo->lastInsertId();
        }
        
        // Insert Budgets for current month
        $currentMonth = date('Y-m');
        $budgets = [
            'Food' => 500.00,
            'Transport' => 200.00,
            'Shopping' => 300.00,
            'Bills' => 800.00,
            'Entertainment' => 150.00
        ];
        
        foreach ($budgets as $catName => $amount) {
            $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category_id, amount, budget_month) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $catIds[$catName], $amount, $currentMonth]);
        }
        
        // Insert random expenses for the last 30 days
        $startDate = strtotime('-30 days');
        $endDate = time();
        
        for ($i = 0; $i < 60; $i++) {
            $randomTime = rand($startDate, $endDate);
            $randomDate = date('Y-m-d', $randomTime);
            $catName = array_rand($budgets);
            // More bills on start of month, but random is fine for dummy
            $amount = rand(5, 50) + (rand(0, 99) / 100);
            
            $stmt = $pdo->prepare("INSERT INTO expenses (user_id, category_id, amount, expense_date, note) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $catIds[$catName], $amount, $randomDate, "Dummy expense #".($i+1)]);
        }
        
        echo "Database setup successfully with dummy data!";
    } else {
        echo "Database already setup. Refresh the dashboard to see data.";
    }
} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>
