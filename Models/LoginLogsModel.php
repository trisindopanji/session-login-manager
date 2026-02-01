<?php

namespace App\Models;

use CodeIgniter\Model;

class LoginLogsModel extends Model
{
    protected $table = 'login_logs';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'username',
        'login_status',
        'ip_address',
        'user_agent',
        'device_info',
        'login_date',
        'logout_date',
        'session_id',
        'failure_reason'
    ];

    protected $useTimestamps = false;
    protected $returnType = 'array';

    /**
     * Get login logs with user information
     */
    public function getLogsWithUser($limit = null, $offset = 0)
    {
        $builder = $this->select('login_logs.*, users.full_name, users.email, departments.dept_name')
            ->join('users', 'users.id = login_logs.user_id', 'left')
            ->join('departments', 'departments.id = users.department_id', 'left')
            ->orderBy('login_logs.login_date', 'DESC');

        if ($limit) {
            $builder->limit($limit, $offset);
        }

        return $builder->findAll();
    }

    /**
     * Get active sessions (logged in users)
     */
    public function getActiveSessions()
    {
        return $this->select('login_logs.*, users.full_name, users.email')
            ->join('users', 'users.id = login_logs.user_id', 'left')
            ->where('login_logs.login_status', 'SUCCESS')
            ->where('login_logs.logout_date IS NULL')
            ->orderBy('login_logs.login_date', 'DESC')
            ->findAll();
    }

    /**
     * Get login statistics
     */
    public function getLoginStats($startDate = null, $endDate = null)
    {
        $builder = $this->select('
                COUNT(*) as total_logins,
                SUM(CASE WHEN login_status = "SUCCESS" THEN 1 ELSE 0 END) as successful_logins,
                SUM(CASE WHEN login_status = "FAILED" THEN 1 ELSE 0 END) as failed_logins,
                SUM(CASE WHEN login_status = "BLOCKED" THEN 1 ELSE 0 END) as blocked_logins,
                COUNT(DISTINCT user_id) as unique_users
            ');

        if ($startDate) {
            $builder->where('login_date >=', $startDate);
        }
        if ($endDate) {
            $builder->where('login_date <=', $endDate);
        }

        return $builder->first();
    }

    /**
     * Record logout
     */
    public function recordLogout($sessionId)
    {
        return $this->where('session_id', $sessionId)
            ->where('logout_date IS NULL')
            ->set('logout_date', date('Y-m-d H:i:s'))
            ->update();
    }
}