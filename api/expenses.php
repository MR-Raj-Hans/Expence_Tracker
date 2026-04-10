<?php
// api/expenses.php
header('Content-Type: application/json');
require_once '../config/db.php';

$userId = 1; // MVP single tenant

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Get generic lists
        $stmt = $pdo->prepare("
            SELECT e.id, c.name as category, c.color, e.amount, e.expense_date, e.note 
            FROM expenses e 
            JOIN categories c ON e.category_id = c.id 
            WHERE e.user_id = ? 
            ORDER BY e.expense_date DESC, e.id DESC
            LIMIT 50
        ");
        $stmt->execute([$userId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        
    } elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $categoryId = isset($input['category_id']) ? (int)$input['category_id'] : 0;
        $amount = isset($input['amount']) ? (float)$input['amount'] : 0;
        $date = isset($input['expense_date']) ? $input['expense_date'] : date('Y-m-d');
        $note = isset($input['note']) ? $input['note'] : '';

        if (!$categoryId || $amount <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid category or amount.']);
            exit;
        }

        // Budget check
        $monthStr = substr($date, 0, 7); // YYYY-MM
        
        $stmt = $pdo->prepare("SELECT amount FROM budgets WHERE user_id = ? AND category_id = ? AND budget_month = ?");
        $stmt->execute([$userId, $categoryId, $monthStr]);
        $budgetLimit = $stmt->fetchColumn();

        if ($budgetLimit) {
            $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE user_id = ? AND category_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ?");
            $stmt->execute([$userId, $categoryId, $monthStr]);
            $currentSpend = $stmt->fetchColumn() ?: 0;
            
            if (($currentSpend + $amount) > $budgetLimit) {
                http_response_code(400);
                echo json_encode(['error' => 'Blocked: This expense exceeds your 100% budget limit for this category.']);
                exit;
            }
            
            $warning = null;
            if (($currentSpend + $amount) >= ($budgetLimit * 0.8)) {
                $warning = 'Warning: This expense puts you over 80% of your budget for this category.';
            }
        }

        // Insert expense
        $stmt = $pdo->prepare("INSERT INTO expenses (user_id, category_id, amount, expense_date, note) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $categoryId, $amount, $date, $note]);
        
        $response = ['success' => true, 'id' => $pdo->lastInsertId()];
        if (isset($warning)) {
            $response['warning'] = $warning;
        }
        echo json_encode($response);
        
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true);
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid ID']);
        }
    }

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
