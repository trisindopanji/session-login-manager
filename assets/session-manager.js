/**
 * Session Management System
 * - Heartbeat polling (update last_activity every 3 seconds)
 * - Detect kicked sessions
 * - Desktop notifications
 * - Auto-lockscreen after idle
 */

(function() {
    'use strict';

    const SessionManager = {
        heartbeatInterval: 3000, // 3 seconds
        idleTimeout: 600000, // 10 minutes in milliseconds
        heartbeatTimer: null,
        idleTimer: null,
        lastActivity: Date.now(),
        isLocked: false,
        notificationPermission: false,

        init() {
            // Request notification permission
            this.requestNotificationPermission();

            // Start heartbeat
            this.startHeartbeat();

            // Monitor user activity for idle detection
            this.monitorActivity();

            // Setup lockscreen modal
            this.setupLockscreen();

            console.log('Session Manager initialized');
        },

        /**
         * Request browser notification permission
         */
        requestNotificationPermission() {
            if ('Notification' in window) {
                if (Notification.permission === 'granted') {
                    this.notificationPermission = true;
                } else if (Notification.permission !== 'denied') {
                    Notification.requestPermission().then(permission => {
                        this.notificationPermission = (permission === 'granted');
                    });
                }
            }
        },

        /**
         * Start heartbeat polling
         */
        startHeartbeat() {
            this.heartbeatTimer = setInterval(() => {
                this.sendHeartbeat();
            }, this.heartbeatInterval);

            // Send initial heartbeat
            this.sendHeartbeat();
        },

        /**
         * Send heartbeat to server
         */
        async sendHeartbeat() {
            try {
                const baseUrl = window.APP_BASE_URL || window.location.origin;
                const response = await fetch(`${baseUrl}/session/heartbeat`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                // Check if session was kicked
                if (!data.status || data.kicked) {
                    // Session was kicked or expired - pass kicked_by info
                    this.handleSessionKicked(data.message, data.kicked_by);
                    return;
                }

                // Check if session is locked (server-side lock)
                if (data.locked === true) {
                    // Show lockscreen if not already showing
                    if (!this.isLocked) {
                        console.log('[SessionManager] Session locked on server, showing lockscreen');
                        this.lockScreen();
                    }
                } else {
                    // Session is not locked, ensure lockscreen is hidden
                    if (this.isLocked) {
                        console.log('[SessionManager] Session unlocked on server, hiding lockscreen');
                        this.hideLockScreen();
                    }
                }
            } catch (error) {
                console.error('Heartbeat error:', error);
            }
        },

        /**
         * Handle session kicked event
         */
        handleSessionKicked(message, kickedByInfo) {
            // Stop heartbeat
            clearInterval(this.heartbeatTimer);

            // Show notification
            this.showNotification('Session Terminated', message || 'Your session has been terminated');

            // Build detailed message if we have info about who kicked us
            let detailHtml = '<strong>' + (message || 'Your session has been terminated') + '</strong><br><br>';
            
            if (kickedByInfo) {
                // Convert IPv6 localhost to IPv4
                let ipAddress = kickedByInfo.ip_address;
                if (ipAddress === '::1') {
                    ipAddress = '127.0.0.1';
                }
                
                detailHtml += '<div class="text-start" style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 10px;">';
                detailHtml += '<strong>New login detected from:</strong><br>';
                detailHtml += '<i class="fas fa-' + (kickedByInfo.device_type === 'Mobile' ? 'mobile-alt' : 'desktop') + '"></i> ';
                detailHtml += kickedByInfo.device_type + ' - ' + kickedByInfo.browser + '<br>';
                detailHtml += '<i class="fas fa-globe"></i> IP: <code>' + ipAddress + '</code><br>';
                detailHtml += '<i class="fas fa-laptop"></i> Computer: ' + kickedByInfo.computer_name + '<br>';
                detailHtml += '<i class="fas fa-clock"></i> Time: ' + new Date(kickedByInfo.login_time).toLocaleString();
                detailHtml += '</div><br>';
            }
            
            detailHtml += 'You will be logged out automatically.';

            // Show SweetAlert instead of plain alert
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Session Terminated!',
                    html: detailHtml,
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonText: 'Logout Now',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    // Redirect to login
                    const baseUrl = window.APP_BASE_URL || window.location.origin;
                    window.location.href = `${baseUrl}/auth/logout`;
                });
            } else {
                // Fallback to alert if SweetAlert not loaded
                alert('⚠️ Your session has been terminated. You will be logged out.');
                
                // Redirect to login
                const baseUrl = window.APP_BASE_URL || window.location.origin;
                setTimeout(() => {
                    window.location.href = `${baseUrl}/auth/logout`;
                }, 2000);
            }
        },

        /**
         * Show desktop notification
         */
        showNotification(title, body) {
            if (this.notificationPermission && Notification.permission === 'granted') {
                const notification = new Notification(title, {
                    body: body,
                    icon: '/assets/img/logo.png',
                    badge: '/assets/img/logo.png',
                    requireInteraction: true
                });

                notification.onclick = function() {
                    window.focus();
                    notification.close();
                };
            }
        },

        /**
         * Monitor user activity for idle detection
         */
        monitorActivity() {
            const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];

            events.forEach(event => {
                document.addEventListener(event, () => {
                    this.updateActivity();
                }, true);
            });

            // Check idle status every minute
            setInterval(() => {
                this.checkIdleStatus();
            }, 60000); // 1 minute
        },

        /**
         * Update last activity timestamp
         */
        updateActivity() {
            this.lastActivity = Date.now();

            // If locked, don't do anything (user must unlock manually)
            if (this.isLocked) {
                return;
            }

            // Reset idle timer
            if (this.idleTimer) {
                clearTimeout(this.idleTimer);
            }

            // Set new idle timer
            this.idleTimer = setTimeout(() => {
                this.lockScreen();
            }, this.idleTimeout);
        },

        /**
         * Check if user is idle
         */
        checkIdleStatus() {
            const now = Date.now();
            const idleTime = now - this.lastActivity;

            if (idleTime >= this.idleTimeout && !this.isLocked) {
                this.lockScreen();
            }
        },

        /**
         * Lock screen (server-side)
         */
        async lockScreen() {
            this.isLocked = true;
            
            // Call API to lock session in database
            try {
                const baseUrl = window.APP_BASE_URL || window.location.origin;
                const response = await fetch(`${baseUrl}/session/lock`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();
                if (data.status) {
                    console.log('[SessionManager] Session locked on server');
                }
            } catch (error) {
                console.error('[SessionManager] Failed to lock session on server:', error);
            }

            // Show lockscreen modal
            const lockModal = document.getElementById('lockscreenModal');
            if (lockModal) {
                const modal = new bootstrap.Modal(lockModal, {
                    backdrop: 'static',
                    keyboard: false
                });
                modal.show();

                // Focus password input
                setTimeout(() => {
                    document.getElementById('lockscreen-password')?.focus();
                }, 500);
            }

            console.log('[SessionManager] Screen locked');
        },

        /**
         * Hide lockscreen (called when unlocked on server)
         */
        hideLockScreen() {
            this.isLocked = false;
            
            const lockModal = document.getElementById('lockscreenModal');
            if (lockModal) {
                const modalInstance = bootstrap.Modal.getInstance(lockModal);
                if (modalInstance) {
                    modalInstance.hide();
                }
            }

            // Reset activity tracking
            this.updateActivity();
            
            console.log('[SessionManager] Screen unlocked');
        },

        /**
         * Setup lockscreen modal events
         */
        setupLockscreen() {
            const unlockForm = document.getElementById('unlock-form');
            if (unlockForm) {
                unlockForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.unlockScreen();
                });
            }
        },

        /**
         * Unlock screen with password verification
         */
        async unlockScreen() {
            const passwordInput = document.getElementById('lockscreen-password');
            const password = passwordInput?.value;
            const errorDiv = document.getElementById('unlock-error');
            const submitBtn = document.getElementById('unlock-btn');

            if (!password) {
                errorDiv.textContent = 'Please enter your password';
                errorDiv.classList.remove('d-none');
                return;
            }

            // Disable button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Verifying...';

            try {
                const baseUrl = window.APP_BASE_URL || window.location.origin;
                const response = await fetch(`${baseUrl}/session/unlock`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ password: password })
                });

                const data = await response.json();

                if (data.status) {
                    // Unlock successful
                    this.isLocked = false;
                    this.updateActivity(); // Reset idle timer

                    // Hide modal
                    const lockModal = bootstrap.Modal.getInstance(document.getElementById('lockscreenModal'));
                    lockModal.hide();

                    // Clear password
                    passwordInput.value = '';
                    errorDiv.classList.add('d-none');

                    console.log('Screen unlocked successfully');
                } else {
                    // Wrong password
                    errorDiv.textContent = data.message || 'Invalid password';
                    errorDiv.classList.remove('d-none');
                    passwordInput.value = '';
                    passwordInput.focus();
                }
            } catch (error) {
                console.error('Unlock error:', error);
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('d-none');
            } finally {
                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-unlock me-2"></i>Unlock';
            }
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            SessionManager.init();
        });
    } else {
        SessionManager.init();
    }

    // Export to window for debugging
    window.SessionManager = SessionManager;

    // Add manual lock trigger
    window.lockScreen = function() {
        SessionManager.lockScreen();
    };
})();
