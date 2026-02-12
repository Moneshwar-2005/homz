<?php

class Auth
{
    private static ?User $user = null;

    /**
     * Get the currently authenticated user.
     * @return User|null
     */
    public static function user(): ?User
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $id = self::id();
        if ($id) {
            // Assuming a find method exists in User model or similar
            // If User::find doesn't exist yet, we'll keep it as a placeholder or use current logic
            if (class_exists('User')) {
                self::$user = User::find($id);
            }
            return self::$user;
        }

        return null;
    }

    /**
     * Check if the user is authenticated.
     * @return bool
     */
    public static function check(): bool
    {
        return self::id() !== null;
    }

    /**
     * Get the ID of the currently authenticated user.
     * @return int|null
     */
    public static function id(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /**
     * Get user role
     */
    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    /**
     * Set user session
     */
    public static function login($userOrId, ?string $role = null): void
    {
        if (is_object($userOrId)) {
            $_SESSION['user_id'] = $userOrId->id;
            $_SESSION['user_role'] = $userOrId->role ?? $role;
            self::$user = $userOrId;
        } else {
            $_SESSION['user_id'] = $userOrId;
            $_SESSION['user_role'] = $role;
            self::$user = null; // Forces reload on next call
        }
    }

    /**
     * Clear session
     */
    public static function logout(): void
    {
        unset($_SESSION['user_id']);
        unset($_SESSION['user_role']);
        self::$user = null;
    }
}
