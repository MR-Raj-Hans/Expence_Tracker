<?php
// api/budgets.php
header('Content-Type: application/json');
require_once '../config/db.php';

$userId = 1;
$method = $_SERVER['REQUEST_METHOD'];
$currentMonthStr = date('Y-m');

try {
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT c.id as category_id, c.name, COALESCE(b.amount, 0) as amount 
            FROM categories c
            LEFT JOIN budgets b ON c.id = b.category_id AND b.user_id = ? AND b.budget_month = ?
        ");
        $stmt->execute([$userId, $currentMonthStr]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $categoryId = isset($input['category_id']) ? (int)$input['category_id'] : 0;
        $amount = isset($input['amount']) ? (float)$input['amount'] : 0;
        
        if (!$categoryId || $amount <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid category or budget amount']);
            exit;
        }

        // Upsert logic for current month budget
        $stmt = $pdo->prepare("SELECT id FROM budgets WHERE user_id = ? AND category_id = ? AND budget_month = ?");
        $stmt->execute([$userId, $categoryId, $currentMonthStr]);
        $existing = $stmt->fetchColumn();

        if ($existing) {
            $stmt = $pdo->prepare("UPDATE budgets SET amount = ? WHERE id = ?");
            $stmt->execute([$amount, $existing]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category_id, amount, budget_month) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $categoryId, $amount, $currentMonthStr]);
        }

        echo json_encode(['success' => true]);
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
