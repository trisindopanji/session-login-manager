<?php

namespace App\Controllers;

use App\Models\UserSessionsModel;
use App\Models\LoginLogsModel;
use App\Models\UserModel;

/**
 * UserActivity Controller
 * Combined Session Management + Login Logs Dashboard
 */
class UserActivity extends BaseController
{
    protected $userSessionsModel;
    protected $loginLogsModel;
    protected $userModel;

    public function __construct()
    {
        $this->userSessionsModel = new UserSessionsModel();
        $this->loginLogsModel = new LoginLogsModel();
        $this->userModel = new UserModel();
    }

    /**
     * Main dashboard with 3 tabs: Active Sessions, Login History, Statistics
     */
    public function index()
    {
        // Check if user is admin
        $userRoleId = session()->get('role_id');
        if ($userRoleId != 1) {
            return redirect()->to('/dashboard')->with('error', 'Access denied. Admin only.');
        }

        $data = [
            'title' => 'User Activity & Session Management',
            'activeSessions' => $this->getActiveSessionsData(),
            'loginHistory' => $this->getLoginHistoryData(),
            'statistics' => $this->getStatisticsData(),
        ];

        return view('user-activity/index', $data);
    }

    /**
     * Get active sessions data for Tab 1
     */
    private function getActiveSessionsData()
    {
        $currentSessionId = session()->get('session_id');
        
        $sessions = $this->userSessionsModel
            ->select('user_sessions.*, users.username, users.full_name, users.email')
            ->join('users', 'users.id = user_sessions.user_id', 'left')
            ->where('user_sessions.is_active', 'Y')
            ->orderBy('user_sessions.last_activity', 'DESC')
            ->findAll();

        // Calculate duration and idle time
        foreach ($sessions as &$session) {
            $loginTime = strtotime($session['login_time']);
            $lastActivity = strtotime($session['last_activity']);
            $now = time();

            // Duration since login
            $duration = $now - $loginTime;
            $session['duration_formatted'] = $this->formatDuration($duration);

            // Idle time since last activity
            $idle = $now - $lastActivity;
            $session['idle_formatted'] = $this->formatDuration($idle);
            $session['is_idle'] = $idle > 300; // 5 minutes

            // Check if current session
            $session['is_current'] = ($session['session_id'] === $currentSessionId);
        }

        return $sessions;
    }

    /**
     * Get login history data for Tab 2
     */
    private function getLoginHistoryData()
    {
        $perPage = 25; // Default per page

        $logs = $this->loginLogsModel
            ->select('login_logs.*, users.full_name, users.email, departments.dept_name')
            ->join('users', 'users.id = login_logs.user_id', 'left')
            ->join('departments', 'departments.id = users.department_id', 'left')
            ->orderBy('login_logs.login_date', 'DESC')
            ->paginate($perPage);

        // Calculate session duration for each log
        foreach ($logs as &$log) {
            if ($log['login_date'] && $log['logout_date']) {
                $duration = strtotime($log['logout_date']) - strtotime($log['login_date']);
                $log['session_duration'] = $this->formatDuration($duration);
            } else {
                $log['session_duration'] = 'Active';
            }
        }

        return [
            'logs' => $logs,
            'pager' => $this->loginLogsModel->pager,
            'total' => $this->loginLogsModel->countAllResults(false),
        ];
    }

    /**
     * Get statistics data for Tab 3
     */
    private function getStatisticsData()
    {
        // Get login stats from LoginLogsModel
        $loginStats = $this->loginLogsModel->getLoginStats();

        // Get session stats
        $sessionStats = $this->getSessionStats();

        // Merge stats
        return array_merge($loginStats, $sessionStats);
    }

    /**
     * Get session-specific statistics
     */
    private function getSessionStats()
    {
        $db = \Config\Database::connect();

        // Active sessions count
        $activeSessions = $this->userSessionsModel
            ->where('is_active', 'Y')
            ->countAllResults();

        // Locked sessions count
        $lockedSessions = $this->userSessionsModel
            ->where('is_active', 'Y')
            ->where('is_locked', 'Y')
            ->countAllResults();

        // Average session duration (completed sessions in last 30 days)
        $avgDurationQuery = $db->query("
            SELECT AVG(TIMESTAMPDIFF(SECOND, login_time, logout_time)) as avg_duration
            FROM user_sessions
            WHERE logout_time IS NOT NULL
            AND login_time >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $avgDurationResult = $avgDurationQuery->getRow();
        $avgDuration = $avgDurationResult ? (int)$avgDurationResult->avg_duration : 0;

        // Most active users (last 7 days)
        $mostActiveUsers = $db->query("
            SELECT 
                u.username,
                u.full_name,
                COUNT(*) as login_count,
                SUM(CASE WHEN us.is_active = 'Y' THEN 1 ELSE 0 END) as active_sessions
            FROM user_sessions us
            JOIN users u ON us.user_id = u.id
            WHERE us.login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY us.user_id, u.username, u.full_name
            ORDER BY login_count DESC
            LIMIT 5
        ")->getResultArray();

        // Peak hours (last 7 days)
        $peakHours = $db->query("
            SELECT 
                HOUR(login_time) as hour,
                COUNT(*) as login_count
            FROM user_sessions
            WHERE login_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY HOUR(login_time)
            ORDER BY login_count DESC
            LIMIT 5
        ")->getResultArray();

        return [
            'active_sessions' => $activeSessions,
            'locked_sessions' => $lockedSessions,
            'avg_session_duration' => $this->formatDuration($avgDuration),
            'avg_session_duration_seconds' => $avgDuration,
            'most_active_users' => $mostActiveUsers,
            'peak_hours' => $peakHours,
        ];
    }

    /**
     * API: Get active sessions (for AJAX refresh in Tab 1)
     */
    public function getActiveSessions()
    {
        $sessions = $this->getActiveSessionsData();
        return $this->response->setJSON([
            'status' => true,
            'data' => $sessions,
        ]);
    }

    /**
     * API: Kick session
     */
    public function kickSession($sessionId = null)
    {
        // Check if user is admin
        $userRoleId = session()->get('role_id');
        if ($userRoleId != 1) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Access denied. Admin only.',
            ]);
        }

        if (!$sessionId) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Session ID is required',
            ]);
        }

        try {
            // Get session info
            $sessionInfo = $this->userSessionsModel
                ->select('user_sessions.*, users.username, users.full_name')
                ->join('users', 'users.id = user_sessions.user_id', 'left')
                ->where('user_sessions.session_id', $sessionId)
                ->first();

            if (!$sessionInfo) {
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Session not found',
                ]);
            }

            // Don't allow kicking own session
            $currentSessionId = session()->get('session_id');
            if ($sessionId === $currentSessionId) {
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Cannot kick your own session',
                ]);
            }

            // Kick the session
            $kicked = $this->userSessionsModel->kickSession($sessionId);

            if ($kicked) {
                // Log the action
                log_message('info', "Admin kicked session: {$sessionId} (User: {$sessionInfo['username']})");

                return $this->response->setJSON([
                    'status' => true,
                    'message' => "Session for {$sessionInfo['full_name']} has been terminated",
                ]);
            } else {
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Failed to kick session',
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', 'Kick session error: ' . $e->getMessage());
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * API: Get statistics (for AJAX refresh in Tab 3)
     */
    public function getStatistics()
    {
        $stats = $this->getStatisticsData();
        return $this->response->setJSON([
            'status' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Helper: Format duration in human-readable format
     */
    private function formatDuration($seconds)
    {
        if ($seconds < 60) {
            return $seconds . 's';
        } elseif ($seconds < 3600) {
            return floor($seconds / 60) . 'm ' . ($seconds % 60) . 's';
        } elseif ($seconds < 86400) {
            $hours = floor($seconds / 3600);
            $minutes = floor(($seconds % 3600) / 60);
            return $hours . 'h ' . $minutes . 'm';
        } else {
            $days = floor($seconds / 86400);
            $hours = floor(($seconds % 86400) / 3600);
            return $days . 'd ' . $hours . 'h';
        }
    }
}
