<?php
/**
 * Custom Session Management
 * Uses complete session ID strings (not just integers)
 * Format: MCS-{timestamp}-{random_hex}-{hash}
 */

class SessionManager {
    private static $instance = null;
    private $pdo;
    private $sessionId;
    private $sessionData = [];
    private $userId = null;
    
    const SESSION_LIFETIME = 86400; // 24 hours
    const ID_PREFIX = 'MCS';
    
    private function __construct() {
        $this->pdo = getDB();
        $this->initialize();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Generate a complete session ID string
     * Format: MCS-{timestamp}-{random_hex}-{hash}
     * Example: MCS-1678901234-a3f5b2c8d9e1f4-7d8e9f0a1b2c3d4e5f6a7b8c9d0e1f2a
     */
    private function generateSessionId() {
        $timestamp = time();
        $randomHex = bin2hex(random_bytes(8)); // 16 characters
        $hash = hash('sha256', uniqid($timestamp . $randomHex, true) . $_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']);
        $hashPart = substr($hash, 0, 32); // First 32 characters of hash
        
        return self::ID_PREFIX . '-' . $timestamp . '-' . $randomHex . '-' . $hashPart;
    }
    
    /**
     * Initialize session
     */
    private function initialize() {
        // Check for existing session cookie
        if (isset($_COOKIE['mcs_session'])) {
            $this->sessionId = $_COOKIE['mcs_session'];
            $this->loadSession();
        } else {
            // Create new session
            $this->sessionId = $this->generateSessionId();
            $this->saveSession();
            $this->setCookie();
        }
        
        // Clean up old sessions
        $this->cleanup();
    }
    
    /**
     * Load session data from database
     */
    private function loadSession() {
        $stmt = $this->pdo->prepare("SELECT * FROM sessions WHERE id = ? AND datetime(last_activity) > datetime('now', '-" . self::SESSION_LIFETIME . " seconds')");
        $stmt->execute([$this->sessionId]);
        $session = $stmt->fetch();
        
        if ($session) {
            $this->sessionData = json_decode($session['payload'], true) ?: [];
            $this->userId = $session['user_id'];
            
            // Update last activity
            $stmt = $this->pdo->prepare("UPDATE sessions SET last_activity = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$this->sessionId]);
        } else {
            // Invalid or expired session, create new one
            $this->sessionId = $this->generateSessionId();
            $this->saveSession();
            $this->setCookie();
        }
    }
    
    /**
     * Save session data to database
     */
    private function saveSession() {
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $payload = json_encode($this->sessionData);
        
        $stmt = $this->pdo->prepare("
            INSERT OR REPLACE INTO sessions (id, user_id, ip_address, user_agent, payload, last_activity)
            VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([$this->sessionId, $this->userId, $ipAddress, $userAgent, $payload]);
    }
    
    /**
     * Set session cookie
     */
    private function setCookie() {
        setcookie(
            'mcs_session',
            $this->sessionId,
            time() + self::SESSION_LIFETIME,
            '/',
            '',
            false,
            true // httponly
        );
    }
    
    /**
     * Clean up expired sessions
     */
    private function cleanup() {
        $this->pdo->exec("DELETE FROM sessions WHERE datetime(last_activity) < datetime('now', '-" . self::SESSION_LIFETIME . " seconds')");
    }
    
    /**
     * Get session ID
     */
    public function getId() {
        return $this->sessionId;
    }
    
    /**
     * Set session data
     */
    public function set($key, $value) {
        $this->sessionData[$key] = $value;
        $this->saveSession();
    }
    
    /**
     * Get session data
     */
    public function get($key, $default = null) {
        return $this->sessionData[$key] ?? $default;
    }
    
    /**
     * Check if session key exists
     */
    public function has($key) {
        return isset($this->sessionData[$key]);
    }
    
    /**
     * Remove session data
     */
    public function remove($key) {
        unset($this->sessionData[$key]);
        $this->saveSession();
    }
    
    /**
     * Get all session data
     */
    public function all() {
        return $this->sessionData;
    }
    
    /**
     * Set user ID for authenticated sessions
     */
    public function setUserId($userId) {
        $this->userId = $userId;
        $this->saveSession();
    }
    
    /**
     * Get user ID
     */
    public function getUserId() {
        return $this->userId;
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerate() {
        // Delete old session
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->execute([$this->sessionId]);
        
        // Create new session
        $this->sessionId = $this->generateSessionId();
        $this->saveSession();
        $this->setCookie();
        
        return $this->sessionId;
    }
    
    /**
     * Destroy session
     */
    public function destroy() {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->execute([$this->sessionId]);
        
        setcookie('mcs_session', '', time() - 3600, '/');
        
        $this->sessionId = $this->generateSessionId();
        $this->sessionData = [];
        $this->userId = null;
        $this->saveSession();
        $this->setCookie();
    }
}

/**
 * Helper functions (prefixed with mcs_ to avoid conflicts with PHP built-in functions)
 */
function mcs_session() {
    return SessionManager::getInstance();
}

function mcs_session_set($key, $value) {
    return mcs_session()->set($key, $value);
}

function mcs_session_get($key, $default = null) {
    return mcs_session()->get($key, $default);
}

function mcs_session_has($key) {
    return mcs_session()->has($key);
}

function mcs_session_remove($key) {
    return mcs_session()->remove($key);
}

function mcs_session_destroy() {
    return mcs_session()->destroy();
}

function mcs_session_regenerate() {
    return mcs_session()->regenerate();
}

function mcs_session_id() {
    return mcs_session()->getId();
}
