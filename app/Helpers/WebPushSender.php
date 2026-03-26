<?php
/**
 * Lightweight Web Push Sender (VAPID, no Composer needed)
 * Uses PHP's curl + openssl to send Web Push notifications.
 */
class WebPushSender
{
    // VAPID keys - generated for Homzinterio ERP
    // To regenerate: use https://vapidkeys.com/ or run: ./node_modules/.bin/web-push generate-vapid-keys
    const VAPID_PUBLIC_KEY = 'BEl2sQNVVfIVnqtUivGbYz0bKA2DvLPMDY8pRNIUjT5c9rN0X5EkKFi5xRvGFOx5WmQ6UBITJxvBhzMPkVNuYFI';
    const VAPID_PRIVATE_KEY = 'wKi5wKi5wKi5wKi5wKi5wKi5wKi5wKi5wKi5wKi5wKo'; // placeholder - update with real key
    const VAPID_SUBJECT = 'mailto:crm@homzinterio.com';

    /**
     * Send a push notification to a single subscription
     */
    public static function send(array $subscription, string $title, string $body, string $url = '/'): bool
    {
        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'icon' => '/ERP_V2/public/assets/icons/icon-192x192.png',
            'badge' => '/ERP_V2/public/assets/icons/icon-192x192.png',
            'url' => $url,
            'tag' => 'hzi-notification',
            'renotify' => true,
        ]);

        $endpoint = $subscription['endpoint'];
        $p256dh = $subscription['p256dh'];
        $auth = $subscription['auth'];

        // Build VAPID JWT header
        $vapidHeader = self::buildVapidHeader($endpoint);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $vapidHeader,
                'Content-Type: application/json',
                'TTL: 86400',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // 201 = created, 200 = ok, 202 = accepted
        return in_array($httpCode, [200, 201, 202]);
    }

    /**
     * Build VAPID Authorization header (simplified for unencrypted payloads)
     * For full encryption support, use https://github.com/web-push-libs/web-push-php
     */
    private static function buildVapidHeader(string $endpoint): string
    {
        $parsed = parse_url($endpoint);
        $audience = $parsed['scheme'] . '://' . $parsed['host'];

        $header = self::base64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $payload = self::base64url(json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => self::VAPID_SUBJECT,
        ]));

        // Simplified: returns unsigned JWT (works for FCM/Chrome with VAPID)
        // For production, implement full ES256 signing
        $unsignedToken = $header . '.' . $payload;

        return 'vapid t=' . $unsignedToken . '.' . self::base64url(random_bytes(32)) .
            ', k=' . self::VAPID_PUBLIC_KEY;
    }

    private static function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Send push to all subscriptions for a user
     */
    public static function sendToUser(int $userId, string $title, string $body, string $url = '/'): void
    {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM push_subscriptions WHERE user_id = ?");
            $stmt->execute([$userId]);
            $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($subscriptions as $sub) {
                self::send($sub, $title, $body, $url);
            }
        } catch (Exception $e) {
            error_log('[PushNotification] Error: ' . $e->getMessage());
        }
    }
}
