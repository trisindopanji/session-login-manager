# Changelog

All notable changes to Session & Login Manager will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [Unreleased]

### Planned Features
- Two-factor authentication integration
- Geolocation tracking
- Session analytics dashboard improvements
- Export formats (PDF, CSV) enhancement
- Mobile app integration
- Advanced security rules

---

## [1.0.0] - 2026-02-01

### 🎉 Initial Release

Advanced session and login management system for CodeIgniter 4 with real-time monitoring.

### Added

#### Session Management
- Real-time session monitoring with heartbeat polling (every 3 seconds)
- Comprehensive device tracking:
  - IP address (IPv4/IPv6 support)
  - Browser name and version
  - Operating system
  - Device type (Desktop/Mobile/Tablet)
  - Computer/hostname
- Server-side lockscreen feature
- Auto-lock after 10 minutes of inactivity
- Password-based unlock mechanism
- Session conflict detection
- Multi-device login support with takeover option
- Kick session functionality from admin dashboard
- Device information exchange on session takeover

#### Login Logging
- Comprehensive login attempt logging:
  - Success logins
  - Failed login attempts
  - Blocked logins
- Device information in logs
- IP address tracking
- User agent parsing
- Failure reason tracking

#### Dashboard & Analytics
- Real-time dashboard with statistics:
  - Active sessions count
  - Locked sessions count
  - Today's login count
  - Average session duration
- Login history filtering by date, status, and user
- Excel export functionality
- Beautiful UI with Tabler.io and FontAwesome
- AJAX-based auto-refresh (every 2 seconds)

#### Security Features
- Email alerts for failed login attempts (after 3 failures)
- Session fixation protection
- IP address tracking for security auditing
- Secure password handling for unlock
- Session timeout management

### Database

- `user_sessions` table for active session tracking
- `login_logs` table for comprehensive login history
- Foreign key constraints to `users` table
- Indexes for performance optimization
- Views for reporting and statistics
- Stored procedures for cleanup
- Triggers for automatic updates

### Assets

- session-manager.js for session heartbeat and management
- Complete UI components
- Responsive design

### Documentation

- Complete installation guide
- Configuration examples
- API reference
- Troubleshooting guide
- Security best practices

---

## Version History

| Version | Date | Description |
|---------|------|-------------|
| 1.0.0 | 2026-02-01 | Initial release |

---

<div align="center">

**[Back to Top](#changelog)**

Made with ﷽ by Panji R. Trisindo

</div>
