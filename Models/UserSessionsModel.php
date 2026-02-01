<?php

namespace App\Models;

use CodeIgniter\Model;

class UserSessionsModel extends Model
{
    protected $table = 'user_sessions';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'os',
        'computer_name',
        'login_time',
        'last_activity',
        'logout_time',
        'is_active',
        'is_locked',
        'kicked_by_info'
    ];

    protected $useTimestamps = false;
    protected $returnType = 'array';

    /**
     * Create new session record
     * Returns info about conflicting sessions (but doesn't kick them yet)
     */
    public function createSession($data)
    {
        // Get previous active sessions for this user (DON'T kick yet)
        $previousSessions = $this->where('user_id', $data['user_id'])
            ->where('is_active', 'Y')
            ->findAll();

        // Prepare info about new session
        $newSessionInfo = [
            'ip_address' => $data['ip_address'],
            'device_type' => $data['device_type'] ?? 'Desktop',
            'browser' => $data['browser'] ?? 'Unknown',
            'os' => $data['os'] ?? 'Unknown',
            'computer_name' => $data['computer_name'] ?? 'Unknown',
            'login_time' => date('Y-m-d H:i:s')
        ];

        // Store conflicting session info (with session_id for later operations)
        $conflictingSessions = [];
        foreach ($previousSessions as $session) {
            $conflictingSessions[] = [
                'session_id' => $session['session_id'],
                'ip_address' => $session['ip_address'],
                'device_type' => $session['device_type'],
                'browser' => $session['browser'],
                'os' => $session['os'],
                'computer_name' => $session['computer_name'] ?? 'Unknown',
                'login_time' => $session['login_time'],
                'last_activity' => $session['last_activity']
            ];
        }

        // DON'T deactivate old sessions yet - let user choose first
        // Old sessions remain active until user confirms takeover

        // Insert new session
        $inserted = $this->insert([
            'user_id' => $data['user_id'],
            'session_id' => $data['session_id'],
            'ip_address' => $data['ip_address'],
            'user_agent' => $data['user_agent'],
            'device_type' => $data['device_type'] ?? 'Desktop',
            'browser' => $data['browser'] ?? 'Unknown',
            'os' => $data['os'] ?? 'Unknown',
            'computer_name' => $data['computer_name'] ?? 'Unknown',
            'login_time' => date('Y-m-d H:i:s'),
            'last_activity' => date('Y-m-d H:i:s'),
            'is_active' => 'Y',
            'is_locked' => 'N' // Explicitly set to unlocked
        ]);

        // Return info about conflicting sessions (not kicked yet)
        return [
            'success' => $inserted,
            'conflicting_sessions' => $conflictingSessions,
            'new_session_info' => $newSessionInfo
        ];
    }

    /**
     * Update last activity timestamp (heartbeat)
     */
    public function updateActivity($sessionId)
    {
        return $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->set('last_activity', date('Y-m-d H:i:s'))
            ->update();
    }

    /**
     * Get session by session_id
     */
    public function getBySessionId($sessionId)
    {
        return $this->where('session_id', $sessionId)->first();
    }

    /**
     * Check if session is active and not kicked
     */
    public function isSessionActive($sessionId)
    {
        $session = $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->first();

        return !empty($session);
    }

    /**
     * Lock session (server-side lock)
     */
    public function lockSession($sessionId)
    {
        return $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->set('is_locked', 'Y')
            ->update();
    }

    /**
     * Unlock session (after password verification)
     */
    public function unlockSession($sessionId)
    {
        return $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->set('is_locked', 'N')
            ->update();
    }

    /**
     * Check if session is locked
     */
    public function isSessionLocked($sessionId)
    {
        $session = $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->first();

        return !empty($session) && $session['is_locked'] === 'Y';
    }

    /**
     * Kick session (admin action)
     */
    public function kickSession($sessionId, $reason = 'Kicked by administrator')
    {
        return $this->where('session_id', $sessionId)
            ->set('is_active', 'N')
            ->set('logout_time', date('Y-m-d H:i:s'))
            ->update();
    }

    /**
     * Get all active sessions with user details
     */
    public function getActiveSessions()
    {
        return $this->select('user_sessions.*, users.full_name, users.email, users.username, departments.dept_name')
            ->join('users', 'users.id = user_sessions.user_id', 'left')
            ->join('departments', 'departments.id = users.department_id', 'left')
            ->where('user_sessions.is_active', 'Y')
            ->orderBy('user_sessions.last_activity', 'DESC')
            ->findAll();
    }

    /**
     * Get active sessions for specific user
     */
    public function getUserSessions($userId)
    {
        return $this->where('user_id', $userId)
            ->where('is_active', 'Y')
            ->orderBy('last_activity', 'DESC')
            ->findAll();
    }

    /**
     * Logout session
     */
    public function logoutSession($sessionId)
    {
        return $this->where('session_id', $sessionId)
            ->where('is_active', 'Y')
            ->set('is_active', 'N')
            ->set('logout_time', date('Y-m-d H:i:s'))
            ->update();
    }

    /**
     * Cleanup inactive sessions (older than X hours)
     */
    public function cleanupInactiveSessions($hoursInactive = 24)
    {
        $cutoffTime = date('Y-m-d H:i:s', strtotime("-{$hoursInactive} hours"));
        
        return $this->where('last_activity <', $cutoffTime)
            ->where('is_active', 'Y')
            ->set('is_active', 'N')
            ->set('logout_time', date('Y-m-d H:i:s'))
            ->update();
    }

    /**
     * Get session statistics
     */
    public function getSessionStats()
    {
        $db = \Config\Database::connect();
        
        $activeSessions = $this->where('is_active', 'Y')->countAllResults();
        
        $totalSessionsToday = $db->query(
            "SELECT COUNT(*) as total FROM user_sessions 
             WHERE DATE(login_time) = CURDATE()"
        )->getRow()->total;
        
        $uniqueUsersToday = $db->query(
            "SELECT COUNT(DISTINCT user_id) as total FROM user_sessions 
             WHERE DATE(login_time) = CURDATE()"
        )->getRow()->total;
        
        return [
            'active_sessions' => $activeSessions,
            'total_sessions_today' => $totalSessionsToday,
            'unique_users_today' => $uniqueUsersToday
        ];
    }

    /**
     * Get public IP address (improved detection)
     */
    public static function getPublicIP()
    {
        // Try various headers for public IP
        $headers = [
            'HTTP_CLIENT_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ipList = explode(',', $_SERVER[$header]);
                foreach ($ipList as $ip) {
                    $ip = trim($ip);
                    // Validate IP and skip private ranges
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return $ip;
                    }
                }
            }
        }

        // Fallback to REMOTE_ADDR even if private
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Kick old session when user confirms takeover
     */
    public function kickOldSession($sessionId, $kickedByInfo)
    {
        try {
            return $this->where('session_id', $sessionId)
                ->set('is_active', 'N')
                ->set('is_locked', 'N')
                ->set('logout_time', date('Y-m-d H:i:s'))
                ->set('kicked_by_info', json_encode($kickedByInfo))
                ->update();
        } catch (\Exception $e) {
            log_message('error', 'Failed to kick old session: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * End current new session (user cancelled login)
     */
    public function endCurrentSession($sessionId)
    {
        try {
            return $this->where('session_id', $sessionId)
                ->set('is_active', 'N')
                ->set('logout_time', date('Y-m-d H:i:s'))
                ->update();
        } catch (\Exception $e) {
            log_message('error', 'Failed to end current session: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Restore a session (deprecated - not needed with new flow)
     */
    public function restoreSession($sessionId)
    {
        try {
            return $this->where('session_id', $sessionId)
                ->set('is_active', 'Y')
                ->set('is_locked', 'N')
                ->set('kicked_by_info', null)
                ->set('logout_time', null)
                ->set('last_activity', date('Y-m-d H:i:s'))
                ->update();
        } catch (\Exception $e) {
            log_message('error', 'Failed to restore session: ' . $e->getMessage());
            return false;
        }
    }
}
