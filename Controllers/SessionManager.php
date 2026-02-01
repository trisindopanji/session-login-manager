<?php

namespace App\Controllers;

use App\Models\UserSessionsModel;
use App\Models\UserModel;

class SessionManager extends BaseController
{
    protected $userSessionsModel;
    protected $userModel;
    protected $session;

    public function __construct()
    {
        $this->userSessionsModel = new UserSessionsModel();
        $this->userModel = new UserModel();
        $this->session = session();
    }

    /**
     * Heartbeat - Update last_activity timestamp
     * Called every 2-5 seconds from frontend
     */
    public function heartbeat()
    {
        // Add debug logging
        log_message('debug', 'Heartbeat called from IP: ' . $this->request->getIPAddress());
        
        $sessionId = $this->session->get('session_id');
        
        if (!$sessionId) {
            log_message('error', 'Heartbeat: No session_id found in session data');
            return $this->response->setJSON([
                'status' => false,
                'message' => 'No session found',
                'action' => 'logout',
                'debug' => 'session_id not in session data'
            ]);
        }

        // Update last activity
        $updated = $this->userSessionsModel->updateActivity($sessionId);
        
        if (!$updated) {
            log_message('warning', 'Heartbeat: Failed to update activity for session: ' . $sessionId);
        }

        // Check if session is still active (not kicked)
        $sessionData = $this->userSessionsModel->getBySessionId($sessionId);
        
        if (!$sessionData) {
            log_message('warning', 'Heartbeat: Session data not found: ' . $sessionId);
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Session not found in database',
                'action' => 'kicked',
                'kicked' => true
            ]);
        }
        
        if ($sessionData['is_active'] === 'N') {
            log_message('info', 'Heartbeat: Session has been deactivated: ' . $sessionId);
            
            // Parse kicked_by_info if available
            $kickedByInfo = null;
            if (!empty($sessionData['kicked_by_info'])) {
                $kickedByInfo = json_decode($sessionData['kicked_by_info'], true);
            }
            
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Session has been terminated',
                'action' => 'kicked',
                'kicked' => true,
                'kicked_by' => $kickedByInfo
            ]);
        }

        // Check if session is locked (server-side lock)
        $isLocked = ($sessionData['is_locked'] === 'Y');

        return $this->response->setJSON([
            'status' => true,
            'message' => 'Session active',
            'last_activity' => $sessionData['last_activity'],
            'kicked' => false,
            'locked' => $isLocked
        ]);
    }

    /**
     * Check session status
     */
    public function checkSession()
    {
        $sessionId = $this->session->get('session_id');
        
        if (!$sessionId) {
            return $this->response->setJSON([
                'status' => false,
                'logged_in' => false,
                'message' => 'No session'
            ]);
        }

        $isActive = $this->userSessionsModel->isSessionActive($sessionId);

        return $this->response->setJSON([
            'status' => true,
            'logged_in' => $isActive,
            'session_id' => $sessionId,
            'kicked' => !$isActive
        ]);
    }

    /**
     * Kick session (Admin only)
     */
    public function kickSession($sessionId = null)
    {
        try {
            // Check if user is admin
            if ($this->session->get('role_id') != 1) {
                log_message('warning', 'Unauthorized kick attempt by user: ' . $this->session->get('user_id'));
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Unauthorized. Admin access required.'
                ])->setStatusCode(403);
            }

            if (!$sessionId) {
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Session ID required'
                ])->setStatusCode(400);
            }

            // Get session details before kicking
            $sessionData = $this->userSessionsModel->getBySessionId($sessionId);
            
            if (!$sessionData) {
                log_message('warning', 'Kick attempt on non-existent session: ' . $sessionId);
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Session not found'
                ])->setStatusCode(404);
            }

            // Don't allow kicking own session
            $currentSessionId = $this->session->get('session_id');
            if ($sessionId === $currentSessionId) {
                return $this->response->setJSON([
                    'status' => false,
                    'message' => 'Cannot kick your own session'
                ])->setStatusCode(400);
            }

            // Kick the session
            $result = $this->userSessionsModel->kickSession($sessionId, 'Kicked by administrator');

            // Log the action
            log_message('info', 'Session kicked: ' . $sessionId . ' by user: ' . $this->session->get('user_id'));

            return $this->response->setJSON([
                'status' => true,
                'message' => 'Session terminated successfully',
                'kicked_user' => $sessionData['user_id'],
                'result' => $result
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Kick session error: ' . $e->getMessage());
            return $this->response->setJSON([
                'status' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Get all active sessions (Admin only)
     */
    public function activeSessions()
    {
        // Check if user is admin
        if ($this->session->get('role_id') != 1) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(403);
        }

        $sessions = $this->userSessionsModel->getActiveSessions();
        $currentSessionId = $this->session->get('session_id');

        // Calculate duration for each session
        foreach ($sessions as &$session) {
            $loginTime = strtotime($session['login_time']);
            $now = time();
            $diff = $now - $loginTime;
            
            $hours = floor($diff / 3600);
            $minutes = floor(($diff % 3600) / 60);
            $session['duration'] = sprintf('%02d:%02d hours', $hours, $minutes);
            $session['duration_minutes'] = floor($diff / 60);
            
            // Mark if this is current session
            $session['is_current'] = ($session['session_id'] === $currentSessionId);
            
            // Calculate idle time
            $lastActivity = strtotime($session['last_activity']);
            $idleSeconds = $now - $lastActivity;
            $session['idle_minutes'] = floor($idleSeconds / 60);
            $session['idle_status'] = $idleSeconds > 300 ? 'idle' : 'active'; // 5 minutes threshold
        }

        return $this->response->setJSON([
            'status' => true,
            'data' => $sessions,
            'total' => count($sessions)
        ]);
    }

    /**
     * Lock screen - Set server-side lock status
     */
    public function lockScreen()
    {
        $sessionId = $this->session->get('session_id');
        $userId = $this->session->get('user_id');

        if (!$sessionId || !$userId) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Session not found'
            ])->setStatusCode(401);
        }

        // Lock the session in database
        $locked = $this->userSessionsModel->lockSession($sessionId);

        if ($locked) {
            log_message('info', "User {$userId} locked their session: {$sessionId}");
            return $this->response->setJSON([
                'status' => true,
                'message' => 'Screen locked successfully'
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Failed to lock screen'
            ])->setStatusCode(500);
        }
    }

    /**
     * Unlock screen - Verify password and unlock
     */
    public function unlockScreen()
    {
        // Get password from JSON or POST
        $json = $this->request->getJSON();
        $password = $json->password ?? $this->request->getPost('password');
        
        $userId = $this->session->get('user_id');
        $sessionId = $this->session->get('session_id');

        if (!$userId || !$sessionId) {
            return $this->response->setJSON([
                'status' => false,
                'success' => false,
                'message' => 'Session expired'
            ])->setStatusCode(401);
        }

        if (!$password) {
            return $this->response->setJSON([
                'status' => false,
                'success' => false,
                'message' => 'Password is required'
            ])->setStatusCode(400);
        }

        // Verify password
        $user = $this->userModel->find($userId);
        
        if (!$user || !password_verify($password, $user['password'])) {
            log_message('warning', "Failed unlock attempt for user {$userId}");
            return $this->response->setJSON([
                'status' => false,
                'success' => false,
                'message' => 'Invalid password'
            ])->setStatusCode(401);
        }

        // Unlock the session in database
        $unlocked = $this->userSessionsModel->unlockSession($sessionId);

        if ($unlocked) {
            log_message('info', "User {$userId} unlocked their session: {$sessionId}");
            return $this->response->setJSON([
                'status' => true,
                'success' => true,
                'message' => 'Screen unlocked successfully'
            ]);
        } else {
            return $this->response->setJSON([
                'status' => false,
                'success' => false,
                'message' => 'Failed to unlock screen'
            ])->setStatusCode(500);
        }
    }

    /**
     * Get session statistics
     */
    public function stats()
    {
        // Check if user is admin
        if ($this->session->get('role_id') != 1) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(403);
        }

        $stats = $this->userSessionsModel->getSessionStats();

        return $this->response->setJSON([
            'status' => true,
            'data' => $stats
        ]);
    }

    /**
     * Cleanup inactive sessions (cron job or manual trigger)
     */
    public function cleanup()
    {
        // Check if user is admin
        if ($this->session->get('role_id') != 1) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Unauthorized'
            ])->setStatusCode(403);
        }

        $hoursInactive = $this->request->getGet('hours') ?? 24;
        $affected = $this->userSessionsModel->cleanupInactiveSessions($hoursInactive);

        return $this->response->setJSON([
            'status' => true,
            'message' => 'Cleanup completed',
            'sessions_cleaned' => $affected
        ]);
    }

    /**
     * View active sessions page (Admin only)
     */
    public function index()
    {
        // Check if user is admin
        if ($this->session->get('role_id') != 1) {
            return redirect()->to('/dashboard')->with('error', 'Unauthorized access');
        }

        $sessions = $this->userSessionsModel->getActiveSessions();
        $stats = $this->userSessionsModel->getSessionStats();
        $currentSessionId = $this->session->get('session_id');

        // Calculate durations
        foreach ($sessions as &$session) {
            $loginTime = strtotime($session['login_time']);
            $now = time();
            $diff = $now - $loginTime;
            
            $hours = floor($diff / 3600);
            $minutes = floor(($diff % 3600) / 60);
            $session['duration'] = sprintf('%02d:%02d', $hours, $minutes);
            $session['is_current'] = ($session['session_id'] === $currentSessionId);
            
            // Idle time
            $lastActivity = strtotime($session['last_activity']);
            $idleSeconds = $now - $lastActivity;
            $session['idle_minutes'] = floor($idleSeconds / 60);
        }

        return view('session-manager/index', [
            'sessions' => $sessions,
            'stats' => $stats,
            'currentSessionId' => $currentSessionId
        ]);
    }
}
