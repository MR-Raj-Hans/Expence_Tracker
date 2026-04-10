<?php
// api/dashboard.php
header('Content-Type: application/json');
require_once '../config/db.php';

$userId = 1; // MVP single tenant
$currentMonthStr = date('Y-m');
$daysInMonth = date('t');
$currentDay = date('j');

try {
    $response = [];

    // 1. Get Monthly Total
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ?");
    $stmt->execute([$userId, $currentMonthStr]);
    $totalSpend = $stmt->fetchColumn() ?: 0;
    
    $response['monthly_total'] = (float)$totalSpend;
    
    // Extrapolate for month
    // If it's the 1st of the month, prevent divide by zero
    $divDay = $currentDay > 1 ? $currentDay : 1;
    $dailyAverage = $totalSpend / $divDay;
    $projectedTotal = $dailyAverage * $daysInMonth;
    $response['projected_total'] = round($projectedTotal, 2);

    // 2. Category Breakdown (for donut chart)
    $stmt = $pdo->prepare("
        SELECT c.name, c.color, SUM(e.amount) as total 
        FROM expenses e 
        JOIN categories c ON e.category_id = c.id 
        WHERE e.user_id = ? AND DATE_FORMAT(e.expense_date, '%Y-%m') = ? 
        GROUP BY c.id
    ");
    $stmt->execute([$userId, $currentMonthStr]);
    $response['category_breakdown'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Spending Trends (Line Chart)
    $stmt = $pdo->prepare("
        SELECT expense_date as date, SUM(amount) as total 
        FROM expenses 
        WHERE user_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ? 
        GROUP BY expense_date 
        ORDER BY expense_date ASC
    ");
    $stmt->execute([$userId, $currentMonthStr]);
    $response['spending_trend'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 4. Budgets vs Actuals
    $stmt = $pdo->prepare("
        SELECT c.id as category_id, c.name, c.color, b.amount as budget_limit, COALESCE(SUM(e.amount), 0) as current_spend
        FROM budgets b
        JOIN categories c ON b.category_id = c.id
        LEFT JOIN expenses e ON e.category_id = c.id AND e.user_id = b.user_id AND DATE_FORMAT(e.expense_date, '%Y-%m') = ?
        WHERE b.user_id = ? AND b.budget_month = ?
        GROUP BY c.id, b.amount
    ");
    $stmt->execute([$currentMonthStr, $userId, $currentMonthStr]);
    $response['budgets'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Prepare Categories list for drops
    $stmt = $pdo->query("SELECT id, name FROM categories");
    $response['categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($response);

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
