<?php

class PushSubscriptionController extends BaseController
{
    /**
     * POST /api/push/subscribe
     * Save a push subscription for the current user
     */
    public function subscribe()
    {
        AuthMiddleware::check();

        $data = json_decode(file_get_contents('php://input'), true);

        if (empty($data['endpoint']) || empty($data['keys']['p256dh']) || empty($data['keys']['auth'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid subscription data']);
            return;
        }

        $userId = $this->userId();
        $endpoint = $data['endpoint'];
        $p256dh = $data['keys']['p256dh'];
        $auth = $data['keys']['auth'];

        try {
            $db = Database::getConnection();
            // Upsert: insert or update on duplicate endpoint
            $stmt = $db->prepare("
                INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    p256dh  = VALUES(p256dh),
                    auth    = VALUES(auth)
            ");
            $stmt->execute([$userId, $endpoint, $p256dh, $auth]);

            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Subscription saved']);
        } catch (Exception $e) {
            error_log('[PushSubscription] Error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to save subscription']);
        }
    }

    /**
     * POST /api/push/unsubscribe
     * Remove a push subscription
     */
    public function unsubscribe()
    {
        AuthMiddleware::check();

        $data = json_decode(file_get_contents('php://input'), true);
        $endpoint = $data['endpoint'] ?? '';

        if (empty($endpoint)) {
            http_response_code(400);
            echo json_encode(['error' => 'No endpoint provided']);
            return;
        }

        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("DELETE FROM push_subscriptions WHERE endpoint = ? AND user_id = ?");
            $stmt->execute([$endpoint, $this->userId()]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to remove subscription']);
        }
    }
}
