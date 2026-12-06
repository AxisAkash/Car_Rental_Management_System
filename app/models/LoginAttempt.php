<?php
/**
 * Failed login attempts, used to slow down password guessing.
 * Limit: MAX_ATTEMPTS failures per email + IP address within WINDOW_MINUTES.
 */
class LoginAttempt extends Model
{
    public const MAX_ATTEMPTS = 5;
    public const WINDOW_MINUTES = 15;

    public function tooMany(string $email, string $ip): bool
    {
        return $this->recentCount($email, $ip) >= self::MAX_ATTEMPTS;
    }

    public function recentCount(string $email, string $ip): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at > ?');
        $stmt->execute([$email, $ip, $this->windowStart()]);
        return (int) $stmt->fetchColumn();
    }

    /** Minutes until the oldest attempt in the window expires (at least 1). */
    public function minutesUntilUnlocked(string $email, string $ip): int
    {
        $stmt = $this->db->prepare('SELECT MIN(attempted_at) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at > ?');
        $stmt->execute([$email, $ip, $this->windowStart()]);
        $oldest = $stmt->fetchColumn();
        if (!$oldest) {
            return 0;
        }
        $unlockAt = strtotime($oldest) + self::WINDOW_MINUTES * 60;
        return max(1, (int) ceil(($unlockAt - time()) / 60));
    }

    public function record(string $email, string $ip): void
    {
        $stmt = $this->db->prepare('INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, ?)');
        $stmt->execute([$email, $ip, date('Y-m-d H:i:s')]);

        // Housekeeping: drop rows older than a day so the table stays small.
        $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
            ->execute([date('Y-m-d H:i:s', time() - 86400)]);
    }

    public function clear(string $email, string $ip): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?')->execute([$email, $ip]);
    }

    private function windowStart(): string
    {
        return date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
    }
}
