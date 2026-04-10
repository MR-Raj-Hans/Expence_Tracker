<?php
// api/insights.php
header('Content-Type: application/json');
require_once '../config/db.php';

$userId = 1;

try {
    $action = isset($_GET['action']) ? $_GET['action'] : 'get';

    if ($action === 'generate') {
        if (empty(CLAUDE_API_KEY)) {
            http_response_code(400);
            echo json_encode(['error' => 'Claude API Key is not configured.']);
            exit;
        }

        // Fetch last 30 days of expenses
        $stmt = $pdo->prepare("
            SELECT e.expense_date, c.name as category, e.amount, e.note
            FROM expenses e
            JOIN categories c ON e.category_id = c.id
            WHERE e.user_id = ? AND e.expense_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY e.expense_date ASC
        ");
        $stmt->execute([$userId]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch budget limits
        $monthStr = date('Y-m');
        $stmt = $pdo->prepare("
            SELECT c.name as category, b.amount as limit_amount
            FROM budgets b JOIN categories c ON b.category_id = c.id
            WHERE b.user_id = ? AND b.budget_month = ?
        ");
        $stmt->execute([$userId, $monthStr]);
        $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $promptData = [
            'expenses_last_30_days' => $expenses,
            'current_month_budgets' => $budgets
        ];

        $jsonContext = json_encode($promptData);

        $systemPrompt = "You are an AI financial advisor analyzing user expense data. Provide 3-5 plain-English, crisp, and insightful observations based on the last 30 days of spending and their budget limits. Keep it highly readable and user-friendly. E.g., 'You spent 40% more on food this week than last week' or 'At this rate, you'll exceed your transport budget by Friday'. Output ONLY the bullet points, no conversational filler or markdown intro/outro. Just dash bullets, one per line.";

        $postData = [
            "model" => "claude-3-5-sonnet-20241022",
            "max_tokens" => 500,
            "system" => $systemPrompt,
            "messages" => [
                [
                    "role" => "user",
                    "content" => "Here is my JSON expense data:\n" . $jsonContext
                ]
            ]
        ];

        $ch = curl_init("https://api.anthropic.com/v1/messages");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "x-api-key: " . CLAUDE_API_KEY,
            "anthropic-version: 2023-06-01",
            "content-type: application/json"
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to reach Claude API.', 'details' => $response]);
            exit;
        }

        $responseData = json_decode($response, true);
        $insightText = $responseData['content'][0]['text'] ?? null;

        if ($insightText) {
            // Save to DB
            $stmt = $pdo->prepare("INSERT INTO ai_insights (user_id, insights) VALUES (?, ?)");
            $stmt->execute([$userId, trim($insightText)]);
            echo json_encode(['success' => true, 'insights' => trim($insightText), 'created_at' => date('Y-m-d H:i:s')]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Unexpected API response structure.']);
        }

    } else {
        // Action = get
        $stmt = $pdo->prepare("SELECT insights, created_at FROM ai_insights WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$userId]);
        $latest = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($latest) {
            // Check if it's over a day old maybe? Requirements just say cached and return.
            // We can return the latest.
            echo json_encode(['insights' => $latest['insights'], 'created_at' => $latest['created_at']]);
        } else {
            echo json_encode(['insights' => 'No insights yet. Click the refresh button to generate!', 'created_at' => null]);
        }
    }

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
