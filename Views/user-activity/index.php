<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-wrapper">
    <!-- Page header -->
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">
                        System
                    </div>
                    <h2 class="page-title">
                        User Activity & Session Management
                    </h2>
                </div>
                <!-- Page title actions -->
                <div class="col-auto ms-auto d-print-none">
                    <div class="btn-list">
                        <span class="badge bg-success text-white" id="activeSessionsBadge" style="font-size: 1rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-circle"></i> <?= count($activeSessions) ?> Active
                        </span>
                        <?php if (isset($statistics['locked_sessions']) && $statistics['locked_sessions'] > 0): ?>
                        <span class="badge bg-warning text-white" style="font-size: 1rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-lock"></i> <?= $statistics['locked_sessions'] ?> Locked
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">
            <!-- Statistics Cards -->
            <div class="row row-cards mb-3">
                <div class="col-sm-6 col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="subheader">Active Sessions</div>
                                <div class="ms-auto">
                                    <span class="status-indicator status-green status-indicator-animated">
                                        <span class="status-indicator-circle"></span>
                                        <span class="status-indicator-circle"></span>
                                        <span class="status-indicator-circle"></span>
                                    </span>
                                </div>
                            </div>
                            <div class="h1 mb-0 text-success"><?= $statistics['active_sessions'] ?? 0 ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="subheader">Locked Sessions</div>
                                <div class="ms-auto">
                                    <span class="badge bg-warning text-white">Locked</span>
                                </div>
                            </div>
                            <div class="h1 mb-0 text-warning"><?= $statistics['locked_sessions'] ?? 0 ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="subheader">Today's Logins</div>
                                <div class="ms-auto">
                                    <span class="badge bg-blue text-white">Today</span>
                                </div>
                            </div>
                            <div class="h1 mb-0 text-blue"><?= $statistics['today_count'] ?? 0 ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="subheader">Avg Duration</div>
                            </div>
                            <div class="h1 mb-0 text-primary"><?= $statistics['avg_session_duration'] ?? '0s' ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Card with Tabs -->
            <div class="row row-cards">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                                <li class="nav-item">
                                    <a href="#tab-sessions" class="nav-link active" data-bs-toggle="tab">
                                        <i class="fas fa-users me-2"></i>
                                        Active Sessions
                                        <span class="badge bg-success ms-2 text-white"><?= count($activeSessions) ?></span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#tab-history" class="nav-link" data-bs-toggle="tab">
                                        <i class="fas fa-history me-2"></i>
                                        Login History
                                        <span class="badge bg-blue ms-2 text-white"><?= $loginHistory['total'] ?? 0 ?></span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#tab-stats" class="nav-link" data-bs-toggle="tab">
                                        <i class="fas fa-chart-bar me-2"></i>
                                        Statistics
                                    </a>
                                </li>
                            </ul>
                            <div class="card-actions">
                                <button class="btn btn-sm btn-primary" id="refreshSessionsBtn">
                                    <i class="fas fa-sync-alt"></i> Refresh
                                </button>
                                <small class="text-muted ms-2">Auto: <span id="countdown">5</span>s</small>
                            </div>
                        </div>

                        <div class="tab-content">
                            <!-- Tab 1: Active Sessions -->
                            <div class="tab-pane active show" id="tab-sessions">
                                <div class="table-responsive">
                                    <table class="table card-table table-vcenter text-nowrap">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>User</th>
                                                <th>IP Address</th>
                                                <th>Device</th>
                                                <th>Login Time</th>
                                                <th>Last Activity</th>
                                                <th>Duration</th>
                                                <th>Status</th>
                                                <th class="text-center">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sessionsTableBody">
                                            <?php if (empty($activeSessions)): ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-muted">No active sessions</td>
                                            </tr>
                                            <?php else: ?>
                                            <?php foreach ($activeSessions as $index => $session): ?>
                                            <tr class="<?= $session['is_current'] ? 'table-active' : '' ?>">
                                                <td><?= $index + 1 ?></td>
                                                <td>
                                                    <div class="d-flex py-1 align-items-center">
                                                        <span class="avatar me-2" style="background-image: url(<?= base_url('assets/img/avatars/default.png') ?>)"></span>
                                                        <div class="flex-fill">
                                                            <div class="font-weight-medium"><?= esc($session['full_name']) ?></div>
                                                            <div class="text-muted"><small><?= esc($session['username']) ?></small></div>
                                                        </div>
                                                        <?php if ($session['is_current']): ?>
                                                        <span class="badge bg-primary ms-2 text-white">You</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td><code><?= esc($session['ip_address'] === '::1' ? '127.0.0.1' : $session['ip_address']) ?></code></td>
                                                <td>
                                                    <i class="fas fa-<?= $session['device_type'] === 'Mobile' ? 'mobile-alt' : 'desktop' ?> text-muted me-1"></i>
                                                    <?= esc($session['browser']) ?><br>
                                                    <small class="text-muted"><?= esc($session['os']) ?></small>
                                                </td>
                                                <td>
                                                    <small><?= date('d M Y', strtotime($session['login_time'])) ?><br>
                                                    <?= date('H:i:s', strtotime($session['login_time'])) ?></small>
                                                </td>
                                                <td><small><?= date('H:i:s', strtotime($session['last_activity'])) ?></small></td>
                                                <td><span class="badge bg-secondary text-white"><?= $session['duration_formatted'] ?></span></td>
                                                <td>
                                                    <?php if ($session['is_locked'] === 'Y'): ?>
                                                    <span class="badge bg-warning text-white">
                                                        <i class="fas fa-lock"></i> Locked
                                                    </span>
                                                    <?php elseif ($session['is_idle']): ?>
                                                    <span class="badge bg-orange text-white">
                                                        <i class="fas fa-clock"></i> Idle
                                                    </span>
                                                    <?php else: ?>
                                                    <span class="badge bg-success text-white">
                                                        <i class="fas fa-circle"></i> Active
                                                    </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if (!$session['is_current']): ?>
                                                    <button class="btn btn-sm btn-danger kick-session-btn" 
                                                            data-session-id="<?= $session['session_id'] ?>"
                                                            data-user-name="<?= esc($session['full_name']) ?>">
                                                        <i class="fas fa-sign-out-alt"></i> Kick
                                                    </button>
                                                    <?php else: ?>
                                                    <span class="text-muted">Current</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tab 2: Login History -->
                            <div class="tab-pane" id="tab-history">
                                <div class="table-responsive">
                                    <table class="table card-table table-vcenter text-nowrap">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>User</th>
                                                <th>Department</th>
                                                <th>Status</th>
                                                <th>IP Address</th>
                                                <th>Device</th>
                                                <th>Login Date</th>
                                                <th>Logout Date</th>
                                                <th>Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($loginHistory['logs'])): ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-muted">No login history</td>
                                            </tr>
                                            <?php else: ?>
                                            <?php foreach ($loginHistory['logs'] as $index => $log): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td>
                                                    <div>
                                                        <div class="font-weight-medium"><?= esc($log['full_name'] ?? $log['username']) ?></div>
                                                        <div class="text-muted"><small><?= esc($log['username']) ?></small></div>
                                                    </div>
                                                </td>
                                                <td><small><?= esc($log['dept_name'] ?? '-') ?></small></td>
                                                <td>
                                                    <?php
                                                    $statusClass = [
                                                        'SUCCESS' => 'success',
                                                        'FAILED' => 'danger',
                                                        'BLOCKED' => 'warning'
                                                    ][$log['login_status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?= $statusClass ?> text-white">
                                                        <?= $log['login_status'] ?>
                                                    </span>
                                                </td>
                                                <td><code><?= esc($log['ip_address'] === '::1' ? '127.0.0.1' : $log['ip_address']) ?></code></td>
                                                <td>
                                                    <?php
                                                    $deviceInfo = json_decode($log['device_info'], true);
                                                    if ($deviceInfo):
                                                    ?>
                                                    <small>
                                                        <i class="fas fa-<?= ($deviceInfo['device_type'] ?? 'Desktop') === 'Mobile' ? 'mobile-alt' : 'desktop' ?> text-muted"></i>
                                                        <?= esc($deviceInfo['browser'] ?? 'Unknown') ?><br>
                                                        <span class="text-muted"><?= esc($deviceInfo['platform'] ?? 'Unknown') ?></span>
                                                    </small>
                                                    <?php else: ?>
                                                    <small class="text-muted">-</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><small><?= date('d M Y H:i:s', strtotime($log['login_date'])) ?></small></td>
                                                <td>
                                                    <?php if ($log['logout_date']): ?>
                                                    <small><?= date('d M Y H:i:s', strtotime($log['logout_date'])) ?></small>
                                                    <?php else: ?>
                                                    <span class="badge bg-success text-white">Active</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge bg-secondary text-white"><?= $log['session_duration'] ?></span></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <!-- Pagination -->
                                <?php if ($loginHistory['pager']): ?>
                                <div class="card-footer d-flex align-items-center">
                                    <?= $loginHistory['pager']->links() ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Tab 3: Statistics -->
                            <div class="tab-pane" id="tab-stats">
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Most Active Users -->
                                        <div class="col-lg-6">
                                            <h3 class="card-title">
                                                <i class="fas fa-trophy text-yellow me-2"></i>
                                                Most Active Users (Last 7 Days)
                                            </h3>
                                            <div class="table-responsive">
                                                <table class="table table-sm card-table">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>User</th>
                                                            <th>Logins</th>
                                                            <th>Active</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($statistics['most_active_users'])): ?>
                                                        <?php foreach ($statistics['most_active_users'] as $index => $user): ?>
                                                        <tr>
                                                            <td><?= $index + 1 ?></td>
                                                            <td>
                                                                <strong><?= esc($user['full_name']) ?></strong><br>
                                                                <small class="text-muted"><?= esc($user['username']) ?></small>
                                                            </td>
                                                            <td><span class="badge bg-blue text-white"><?= $user['login_count'] ?></span></td>
                                                            <td><span class="badge bg-success text-white"><?= $user['active_sessions'] ?></span></td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                        <?php else: ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted">No data available</td>
                                                        </tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Peak Hours -->
                                        <div class="col-lg-6">
                                            <h3 class="card-title">
                                                <i class="fas fa-chart-line text-blue me-2"></i>
                                                Peak Login Hours (Last 7 Days)
                                            </h3>
                                            <div class="table-responsive">
                                                <table class="table table-sm card-table">
                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Hour</th>
                                                            <th>Count</th>
                                                            <th>Activity</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($statistics['peak_hours'])): ?>
                                                        <?php foreach ($statistics['peak_hours'] as $index => $hour): ?>
                                                        <tr>
                                                            <td><?= $index + 1 ?></td>
                                                            <td><strong><?= str_pad($hour['hour'], 2, '0', STR_PAD_LEFT) ?>:00</strong></td>
                                                            <td><span class="badge bg-primary text-white"><?= $hour['login_count'] ?></span></td>
                                                            <td>
                                                                <div class="progress" style="height: 20px;">
                                                                    <?php
                                                                    $maxCount = $statistics['peak_hours'][0]['login_count'];
                                                                    $percentage = ($hour['login_count'] / $maxCount) * 100;
                                                                    ?>
                                                                    <div class="progress-bar bg-primary" 
                                                                         role="progressbar" 
                                                                         style="width: <?= $percentage ?>%"
                                                                         aria-valuenow="<?= $percentage ?>" 
                                                                         aria-valuemin="0" 
                                                                         aria-valuemax="100">
                                                                        <?= round($percentage) ?>%
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <?php endforeach; ?>
                                                        <?php else: ?>
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted">No data available</td>
                                                        </tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-refresh active sessions
let countdown = 5;
let countdownTimer;

function startAutoRefresh() {
    countdown = 5;
    updateCountdown();
    
    countdownTimer = setInterval(() => {
        countdown--;
        updateCountdown();
        
        if (countdown <= 0) {
            refreshActiveSessions();
            countdown = 5;
        }
    }, 1000);
}

function updateCountdown() {
    const countdownEl = document.getElementById('countdown');
    if (countdownEl) {
        countdownEl.textContent = countdown;
    }
}

function refreshActiveSessions() {
    const baseUrl = '<?= base_url() ?>';
    
    fetch(`${baseUrl}/user-activity/get-active-sessions`)
        .then(response => response.json())
        .then(data => {
            if (data.status) {
                updateSessionsTable(data.data);
                updateActiveSessionsBadge(data.data.length);
            }
        })
        .catch(error => console.error('Refresh error:', error));
}

function updateSessionsTable(sessions) {
    const tbody = document.getElementById('sessionsTableBody');
    if (!tbody) return;
    
    if (sessions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">No active sessions</td></tr>';
        return;
    }
    
    let html = '';
    sessions.forEach((session, index) => {
        const isCurrentClass = session.is_current ? 'table-active' : '';
        const lockedBadge = session.is_locked === 'Y' ? 
            '<span class="badge bg-warning text-white"><i class="fas fa-lock"></i> Locked</span>' :
            (session.is_idle ? 
                '<span class="badge bg-orange text-white"><i class="fas fa-clock"></i> Idle</span>' :
                '<span class="badge bg-success text-white"><i class="fas fa-circle"></i> Active</span>');
        
        html += `
            <tr class="${isCurrentClass}">
                <td>${index + 1}</td>
                <td>
                    <div class="d-flex py-1 align-items-center">
                        <span class="avatar me-2" style="background-image: url(<?= base_url('assets/img/avatars/default.png') ?>)"></span>
                        <div class="flex-fill">
                            <div class="font-weight-medium">${escapeHtml(session.full_name)}</div>
                            <div class="text-muted"><small>${escapeHtml(session.username)}</small></div>
                        </div>
                        ${session.is_current ? '<span class="badge bg-primary ms-2 text-white">You</span>' : ''}
                    </div>
                </td>
                <td><code>${escapeHtml(session.ip_address === '::1' ? '127.0.0.1' : session.ip_address)}</code></td>
                <td>
                    <i class="fas fa-${session.device_type === 'Mobile' ? 'mobile-alt' : 'desktop'} text-muted me-1"></i>
                    ${escapeHtml(session.browser)}<br>
                    <small class="text-muted">${escapeHtml(session.os)}</small>
                </td>
                <td>
                    <small>${formatDateTime(session.login_time)}</small>
                </td>
                <td>
                    <small>${formatTime(session.last_activity)}</small>
                </td>
                <td>
                    <span class="badge bg-secondary text-white">${escapeHtml(session.duration_formatted)}</span>
                </td>
                <td>${lockedBadge}</td>
                <td class="text-center">
                    ${!session.is_current ? 
                        `<button class="btn btn-sm btn-danger kick-session-btn text-white" 
                                data-session-id="${session.session_id}"
                                data-user-name="${escapeHtml(session.full_name)}">
                            <i class="fas fa-sign-out-alt"></i> Kick
                        </button>` :
                        '<span class="text-muted">Current</span>'}
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
    attachKickListeners();
}

function updateActiveSessionsBadge(count) {
    const badge = document.getElementById('activeSessionsBadge');
    if (badge) {
        badge.innerHTML = `<i class="fas fa-circle text-white"></i> ${count} Active`;
    }
}

function attachKickListeners() {
    document.querySelectorAll('.kick-session-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const sessionId = this.dataset.sessionId;
            const userName = this.dataset.userName;
            kickSession(sessionId, userName);
        });
    });
}

function kickSession(sessionId, userName) {
    Swal.fire({
        title: 'Kick Session?',
        html: `Are you sure you want to terminate session for:<br><strong>${userName}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, Kick!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            const baseUrl = '<?= base_url() ?>';
            
            fetch(`${baseUrl}/user-activity/kick-session/${sessionId}`, {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.status) {
                    Swal.fire('Success!', data.message, 'success');
                    refreshActiveSessions();
                } else {
                    Swal.fire('Error!', data.message, 'error');
                }
            })
            .catch(error => {
                Swal.fire('Error!', 'Failed to kick session', 'error');
            });
        }
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDateTime(datetime) {
    const date = new Date(datetime);
    const day = String(date.getDate()).padStart(2, '0');
    const month = date.toLocaleDateString('en-US', { month: 'short' });
    const year = date.getFullYear();
    const time = date.toLocaleTimeString('en-GB');
    return `${day} ${month} ${year}<br>${time}`;
}

function formatTime(datetime) {
    const date = new Date(datetime);
    return date.toLocaleTimeString('en-GB');
}

// Event listeners
document.getElementById('refreshSessionsBtn')?.addEventListener('click', () => {
    refreshActiveSessions();
    countdown = 5;
});

// Tab switch handler
document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('shown.bs.tab', function (e) {
        if (e.target.getAttribute('href') === '#tab-sessions') {
            startAutoRefresh();
        } else {
            clearInterval(countdownTimer);
        }
    });
});

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    startAutoRefresh();
    attachKickListeners();
});
</script>

<?= $this->endSection() ?>
