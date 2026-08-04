<?php
/**
 * auth_helper.php
 * ---------------
 * Shared helpers for the ID-pool signup/login system:
 *   - Password policy validation
 *   - Rate limiting (per IP / per identifier)
 *   - Password hashing & verification wrappers
 *
 * Requires a $con (mysqli) connection to be available.
 */

if (!function_exists('validate_password_policy')) {
    /**
     * Validate a password against the policy.
     * Policy: min 8 chars, at least one letter and one number.
     */
    function validate_password_policy($password)
    {
        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (!preg_match('/[A-Za-z]/', $password)) {
            return 'Password must contain at least one letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one number.';
        }
        return null; // valid
    }
}

if (!function_exists('hash_password')) {
    /**
     * Hash a password using PHP's password_hash() (bcrypt).
     */
    function hash_password($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

if (!function_exists('verify_password')) {
    /**
     * Verify a password. Supports both bcrypt (password_hash) and
     * legacy SHA-1 hashes (auto-migrates to bcrypt on success).
     *
     * @param string $plain     The plaintext password entered.
     * @param string $hashed    The stored hash (password_hash or sha1).
     * @param string|null $username  If provided and legacy SHA-1 matched,
     *                               the member's hash is upgraded to bcrypt.
     * @return bool
     */
    function verify_password($plain, $hashed, $username = null)
    {
        // Modern bcrypt hash
        if (password_verify($plain, $hashed)) {
            return true;
        }

        // Legacy SHA-1 hash (e.g. sha1($plain) stored as char(40))
        if (strlen($hashed) === 40 && hash_equals($hashed, sha1($plain))) {
            // Upgrade to bcrypt on successful login
            if ($username !== null) {
                global $con;
                $newHash = password_hash($plain, PASSWORD_DEFAULT);
                $stmt = $con->prepare("UPDATE member SET password = ? WHERE username = ?");
                $stmt->bind_param("ss", $newHash, $username);
                $stmt->execute();
            }
            return true;
        }

        return false;
    }
}

if (!function_exists('rate_limit_check')) {
    /**
     * Simple rate limiter using a table `auth_attempts`.
     * Allows up to $maxAttempts per $windowSeconds; otherwise blocks.
     *
     * Rate limiting is tracked per-identifier (username). This is
     * important so that one user's failed attempts do not block all
     * other users on the same shared IP (e.g. a school/library network).
     *
     * @param mysqli $con        Database connection.
     * @param string $identifier Unique per user (e.g. username/ID).
     * @param int    $maxAttempts
     * @param int    $windowSeconds
     * @return bool|string  true if allowed, or an error message if blocked.
     */
    function rate_limit_check($con, $identifier, $maxAttempts = 10, $windowSeconds = 300)
    {
        // Ensure the table exists
        $con->query("CREATE TABLE IF NOT EXISTS auth_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            identifier VARCHAR(120) NOT NULL,
            attempt_time DATETIME NOT NULL,
            INDEX idx_identifier (identifier)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");

        // Purge old attempts for this identifier
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
        $stmt = $con->prepare("DELETE FROM auth_attempts WHERE identifier = ? AND attempt_time < ?");
        $stmt->bind_param("ss", $identifier, $cutoff);
        $stmt->execute();

        // Count recent attempts
        $stmt = $con->prepare("SELECT COUNT(*) AS c FROM auth_attempts WHERE identifier = ? AND attempt_time >= ?");
        $stmt->bind_param("ss", $identifier, $cutoff);
        $stmt->execute();
        $count = (int)$stmt->get_result()->fetch_assoc()['c'];

        if ($count >= $maxAttempts) {
            return "Too many failed attempts. Please try again in a few minutes.";
        }

        return true;
    }
}

if (!function_exists('rate_limit_record')) {
    /**
     * Record a failed attempt for the given identifier.
     */
    function rate_limit_record($con, $identifier)
    {
        $stmt = $con->prepare("INSERT INTO auth_attempts (identifier, attempt_time) VALUES (?, NOW())");
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
    }
}

if (!function_exists('rate_limit_clear')) {
    /**
     * Clear recorded attempts for an identifier after a successful login.
     */
    function rate_limit_clear($con, $identifier)
    {
        $stmt = $con->prepare("DELETE FROM auth_attempts WHERE identifier = ?");
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
    }
}

if (!function_exists('client_ip')) {
    /**
     * Get the client IP address (best-effort).
     */
    function client_ip()
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
}
