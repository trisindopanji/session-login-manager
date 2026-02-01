# 🔐 Session & Login Manager for CodeIgniter 4

**[English](#english)** | **[Bahasa Indonesia](#bahasa-indonesia)**

---

## English

[![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.x-red.svg)](https://codeigniter.com/)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Advanced Session Management System with Real-time Monitoring, Device Tracking, and Auto-Lock Features**

A comprehensive session and login management system for CodeIgniter 4 that combines login logs and session monitoring into a single powerful dashboard. Perfect for applications requiring strict session control and security monitoring.

### 👤 Author

**Panji R. Trisindo**  
📧 Email: [panji.trisindo@gmail.com](mailto:panji.trisindo@gmail.com)  
🐙 GitHub: [@trisindopanji](https://github.com/trisindopanji)  
🌐 Portfolio: [github.com/trisindopanji](https://github.com/trisindopanji)  
☕ Ko-fi: [Support my work](https://ko-fi.com/trisindopanji)

[![Ko-fi](https://img.shields.io/badge/Ko--fi-Support%20Me-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/trisindopanji)

### 🔗 Related Projects

Check out my other CodeIgniter 4 modules:
- 🔔 [Desktop Notification System](https://github.com/trisindopanji/desktop-notification-system) - Browser push notifications with real-time polling
- 📧 [Email Notification System](https://github.com/trisindopanji/email-notification-system) - Email notification with HTML templates

---

## ✨ Features

### 🎯 Core Features

- **📊 Unified Dashboard** - Single view for active sessions, login history, and statistics
- **🔄 Real-time Session Monitoring** - Heartbeat polling every 3 seconds
- **💻 Device Information Tracking** - IP address, browser, OS, device type, computer name
- **🔒 Server-side Lockscreen** - Auto-lock after 10 minutes idle
- **🚨 Session Conflict Detection** - Detect and manage multiple logins
- **👥 Multi-device Support** - Allow or restrict concurrent sessions
- **📝 Comprehensive Logging** - Track all login attempts (success/failed/blocked)
- **⚡ Real-time Updates** - AJAX-based auto-refresh every 2 seconds
- **🎨 Beautiful UI** - Built with Tabler.io and FontAwesome icons

### 🛡️ Security Features

- **Kick Session** - Terminate sessions from dashboard
- **Session Takeover** - User choice on new login (Take Over / Logout)
- **Failed Login Alerts** - Email notification after 3 failed attempts
- **Device Info Exchange** - See who/where took over your session
- **Auto Lock** - Automatic lockscreen on idle
- **Password Unlock** - Unlock with user password

### 📈 Analytics & Statistics

- **Active Sessions Count** - Real-time active user count
- **Locked Sessions Count** - Monitored locked sessions
- **Today's Login Count** - Daily login statistics
- **Average Session Duration** - Track user engagement
- **Login History** - Filter by date, status, user
- **Export to Excel** - Download reports

---

## 📋 Requirements

- PHP 8.0 or higher
- CodeIgniter 4.x
- MySQL 5.7+ / MariaDB 10.2+
- Browser with JavaScript enabled
- Session library enabled in CI4

---

## 🚀 Installation

### Step 1: Database Setup

Run the SQL script to create required tables:

```sql
-- See database.sql file for complete schema
```

### Step 2: Copy Files

```bash
# Controllers
cp Controllers/UserActivity.php app/Controllers/
cp Controllers/SessionManager.php app/Controllers/

# Models
cp Models/UserSessionsModel.php app/Models/
cp Models/LoginLogsModel.php app/Models/

# Views
cp -r Views/user-activity app/Views/

# Assets
cp assets/session-manager.js public/assets/js/
```

### Step 3: Routes Configuration

Add to `app/Config/Routes.php`:

```php
// Session Management (API only - for heartbeat, lock/unlock)
$routes->post('/session/heartbeat', 'SessionManager::heartbeat');
$routes->post('/session/lock', 'SessionManager::lockScreen');
$routes->post('/session/unlock', 'SessionManager::unlockScreen');

// User Activity & Session Management (Combined Dashboard)
$routes->get('/user-activity', 'UserActivity::index');
$routes->get('/user-activity/get-active-sessions', 'UserActivity::getActiveSessions');
$routes->post('/user-activity/kick-session/(:any)', 'UserActivity::kickSession/$1');
$routes->get('/user-activity/get-statistics', 'UserActivity::getStatistics');
```

### Step 4: Load Session Manager JS

Add to your main layout (`app/Views/layouts/main.php`):

```html
<!-- Before closing </body> tag -->
<script src="<?= base_url('assets/js/session-manager.js?v=' . time()) ?>"></script>
```

### Step 5: Update Auth Controller

Integrate session creation in your login method:

```php
// After successful login
$userSessionsModel = new \App\Models\UserSessionsModel();

// Create session with device info
$sessionId = $userSessionsModel->createSession([
    'user_id' => $userId,
    'ip_address' => $this->getClientIP(),
    'browser' => $browser,
    'os' => $os,
    'device_type' => $deviceType,
    'computer_name' => $computerName
]);

// Store in CI4 session
session()->set('session_id', $sessionId);
```

---

## 📖 Usage

### Access Dashboard

Navigate to: `http://yourapp.com/user-activity`

**Admin only** - Requires `role_id = 1` (configurable in controller)

### Dashboard Tabs

#### 1️⃣ Active Sessions Tab

- View all active sessions in real-time
- See device information (Browser, OS, IP, Computer Name)
- Kick users from dashboard
- Shows current session with "You" badge
- Auto-refresh every 2 seconds

#### 2️⃣ Login History Tab

- Complete login logs (Success, Failed, Blocked)
- Filter by date range, user, status
- Export to Excel
- Shows device information and location

#### 3️⃣ Statistics Tab

- Active sessions count
- Locked sessions count
- Today's login count
- Average session duration
- Visual statistics cards

### Session Conflict Flow

When user logs in from new device:

1. **Alert Shown**: "Previous Session Detected"
   - Shows old device info (IP, Browser, Computer Name)
   - Shows last activity time
   
2. **User Choice**:
   - **Take Over**: Kick old session, continue with new
   - **Logout**: Cancel new login, keep old session active

3. **Old Device Alert**: "Session Terminated!"
   - Shows new device info that took over
   - Auto-logout after 5 seconds

### Auto-Lock System

- **Idle Detection**: 10 minutes of inactivity
- **Lock Screen**: Overlays entire application
- **Unlock**: Enter password to continue
- **Server-side**: Lock status synced via heartbeat

---

## ⚙️ Configuration

### Heartbeat Interval

Edit `session-manager.js`:

```javascript
heartbeatInterval: 3000, // 3 seconds (default)
```

### Idle Timeout

Edit `session-manager.js`:

```javascript
idleTimeout: 600000, // 10 minutes (default)
```

### Allow Concurrent Sessions

Edit `UserSessionsModel.php`:

```php
// In createSession() method
// Set to true to allow multiple sessions
$allowConcurrent = false; // Default: one session per user
```

### IPv6 to IPv4 Conversion

System automatically converts `::1` (IPv6 localhost) to `127.0.0.1` (IPv4)

```php
// In getClientIP() method
if ($ipAddress === '::1') {
    $ipAddress = '127.0.0.1';
}
```

---

## 🎨 UI Customization

### Tabler.io Theme

The UI is built with Tabler.io. Customize colors in your main layout:

```html
<link href="https://cdn.jsdelivr.net/npm/@tabler/core/dist/css/tabler.min.css" rel="stylesheet">
```

### Status Badges

Colors are customizable in views:

```php
// Active session
<span class="badge bg-success">Active</span>

// Locked session
<span class="badge bg-warning">Locked</span>

// Idle session
<span class="badge bg-orange">Idle</span>
```

---

## 🔧 API Endpoints

### Heartbeat

**POST** `/session/heartbeat`

Response:
```json
{
  "status": true,
  "message": "Session active",
  "kicked": false,
  "locked": false
}
```

### Lock Screen

**POST** `/session/lock`

### Unlock Screen

**POST** `/session/unlock`

Body:
```json
{
  "password": "user_password"
}
```

### Get Active Sessions

**GET** `/user-activity/get-active-sessions`

Response:
```json
{
  "success": true,
  "sessions": [...]
}
```

### Kick Session

**POST** `/user-activity/kick-session/{session_id}`

---

## 📊 Database Schema

### `user_sessions` Table

```sql
CREATE TABLE `user_sessions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `session_id` varchar(128) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `browser` varchar(255) DEFAULT NULL,
  `os` varchar(255) DEFAULT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `computer_name` varchar(255) DEFAULT NULL,
  `login_time` datetime NOT NULL,
  `last_activity` datetime NOT NULL,
  `logout_time` datetime DEFAULT NULL,
  `is_active` char(1) DEFAULT 'Y',
  `is_locked` char(1) DEFAULT 'N',
  `kicked_by_info` text,
  PRIMARY KEY (`id`),
  KEY `session_id` (`session_id`),
  KEY `user_id` (`user_id`),
  KEY `is_active` (`is_active`)
);
```

### `login_logs` Table

```sql
CREATE TABLE `login_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `login_status` enum('SUCCESS','FAILED','BLOCKED') NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `device_info` text,
  `login_time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `login_time` (`login_time`)
);
```

---

## 🤝 Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

---

## 📝 License

MIT License - feel free to use in your projects!

---

## 👨‍💻 Author

**Panji**

- GitHub: [@trisindopanji](https://github.com/trisindopanji)
- Email: your.email@example.com

---

## 🙏 Acknowledgments

- CodeIgniter 4 Framework
- Tabler.io UI Kit
- Font Awesome Icons
- SweetAlert2

---

## 📸 Screenshots

### Dashboard Overview
![Dashboard](screenshots/dashboard.png)

### Session Conflict Alert
![Conflict Alert](screenshots/conflict-alert.png)

### Lockscreen
![Lockscreen](screenshots/lockscreen.png)

---

## 🐛 Known Issues

None at the moment. Please report issues on GitHub.

---

## 📅 Changelog

### Version 1.0.0 (2026-01-31)
- Initial release
- Combined Login Logs and Session Manager
- Real-time monitoring
- Device tracking
- Auto-lock feature
- Session takeover with user choice

---

## 💡 Tips & Tricks

1. **Performance**: Adjust heartbeat interval based on server load
2. **Security**: Enable HTTPS for production
3. **Monitoring**: Check active sessions regularly
4. **Cleanup**: Run cleanup script daily to remove old sessions
5. **Customization**: Modify idle timeout based on your needs

---

## 📞 Contact & Support

**Author:** Panji R. Trisindo  
**Email:** panji.trisindo@gmail.com  
**GitHub:** [@trisindopanji](https://github.com/trisindopanji)

- **Issues**: [GitHub Issues](https://github.com/trisindopanji/session-login-manager/issues)
- **Discussions**: [GitHub Discussions](https://github.com/trisindopanji/session-login-manager/discussions)

---

## 📝 License

MIT License - see [LICENSE](LICENSE) file for details.

---

## 🌟 Star History

If this project helped you, please give it a ⭐!

[![Star History Chart](https://api.star-history.com/svg?repos=trisindopanji/session-login-manager&type=Date)](https://github.com/trisindopanji/session-login-manager)

---

<div align="center">

**Made with ﷽ by Panji R. Trisindo**

[⬆ Back to Top](#english)

</div>

---
---

## Bahasa Indonesia

[![CodeIgniter 4](https://img.shields.io/badge/CodeIgniter-4.x-red.svg)](https://codeigniter.com/)
[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

> **Sistem Manajemen Session Lanjutan dengan Real-time Monitoring, Device Tracking, dan Fitur Auto-Lock**

Sistem manajemen session dan login yang komprehensif untuk CodeIgniter 4 yang menggabungkan login logs dan session monitoring menjadi satu dashboard yang powerful. Sempurna untuk aplikasi yang membutuhkan kontrol session ketat dan monitoring keamanan.

### 👤 Pembuat

**Panji R. Trisindo**  
📧 Email: [panji.trisindo@gmail.com](mailto:panji.trisindo@gmail.com)  
🐙 GitHub: [@trisindopanji](https://github.com/trisindopanji)  
🌐 Portfolio: [github.com/trisindopanji](https://github.com/trisindopanji)  
☕ Ko-fi: [Dukung karya saya](https://ko-fi.com/trisindopanji)

[![Ko-fi](https://img.shields.io/badge/Ko--fi-Dukung%20Saya-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/trisindopanji)

### 🔗 Proyek Terkait

Lihat modul CodeIgniter 4 saya yang lain:
- 🔔 [Desktop Notification System](https://github.com/trisindopanji/desktop-notification-system) - Notifikasi browser push dengan polling real-time
- 📧 [Email Notification System](https://github.com/trisindopanji/email-notification-system) - Sistem notifikasi email dengan template HTML

## ✨ Fitur Utama

### 🔒 Session Management
- **Multi-device tracking**: Monitor session dari berbagai device
- **Auto-lock mechanism**: Lock otomatis saat inactivity
- **Heartbeat monitoring**: Polling setiap 3 detik untuk cek session
- **Force logout**: Admin bisa force logout user tertentu

### 📊Activity Logging
- **Login logs**: Catat setiap attempt login (success/failed)
- **IP tracking**: Monitor IP address untuk security
- **Device information**: User agent, browser, OS detection
- **Activity history**: Timeline lengkap aktivitas user

### 🛡️ Security Features
- **Session hijacking protection**: Token-based validation
- **Concurrent session control**: Batasi jumlah session aktif
- **Failed login detection**: Alert untuk multiple failed attempts
- **Auto-cleanup**: Hapus session lama otomatis

### 📱 User Interface
- **Activity dashboard**: Visualisasi aktivitas login
- **Session manager**: Kelola session aktif
- **Real-time status**: Update status session real-time
- **Lock/Unlock controls**: Manual lock/unlock session

---

## 📋 Daftar Isi
1. [Fitur](#fitur)
2. [Requirements](#requirements-1)
3. [Instalasi](#instalasi)
4. [Setup Database](#setup-database)
5. [Konfigurasi](#konfigurasi)
6. [Cara Penggunaan](#cara-penggunaan)
7. [Heartbeat System](#heartbeat-system)
8. [Referensi API](#referensi-api)
9. [Security Best Practices](#security-best-practices)
10. [Troubleshooting](#troubleshooting-1)
11. [Kontribusi](#kontribusi)
12. [Lisensi](#lisensi-1)

---

## 📦 Requirements

- **PHP**: >= 7.4
- **CodeIgniter**: 4.x
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Extensions**:
  - `php-session`
  - `php-json`
  - `php-mbstring`
- **Browser**: Browser modern dengan JavaScript enabled

---

## 🚀 Instalasi

### Langkah 1: Copy Files

```bash
# Copy controllers
cp Controllers/*.php aplikasi-ci4-anda/app/Controllers/

# Copy models
cp Models/*.php aplikasi-ci4-anda/app/Models/

# Copy views
cp -r Views/* aplikasi-ci4-anda/app/Views/

# Copy assets
cp assets/session-manager.js aplikasi-ci4-anda/public/assets/js/
```

### Langkah 2: Setup Database

Import `database.sql` ke database Anda:

```bash
mysql -u username -p nama_database < database.sql
```

Atau copy-paste SQL ke phpMyAdmin/MySQL client.

### Langkah 3: Konfigurasi Session

Edit `app/Config/App.php`:

```php
public $sessionDriver            = 'CodeIgniter\Session\Handlers\DatabaseHandler';
public $sessionCookieName        = 'ci_session';
public $sessionExpiration        = 7200; // 2 jam
public $sessionSavePath          = 'ci_sessions'; // Nama tabel
public $sessionMatchIP           = false;
public $sessionTimeToUpdate      = 300; // 5 menit
public $sessionRegenerateDestroy = false;
```

### Langkah 4: Konfigurasi Routes

Tambahkan ke `app/Config/Routes.php`:

```php
// Session Management
$routes->get('/session-manager', 'SessionManager::index');
$routes->post('/session/heartbeat', 'SessionManager::heartbeat');
$routes->post('/session/lock', 'SessionManager::lock');
$routes->post('/session/unlock', 'SessionManager::unlock');
$routes->post('/session/terminate/(:num)', 'SessionManager::terminate/$1');

// User Activity
$routes->get('/user-activity', 'UserActivity::index');
$routes->get('/user-activity/data', 'UserActivity::getData');
$routes->get('/user-activity/detail/(:num)', 'UserActivity::detail/$1');
```

### Langkah 5: Test Instalasi

```bash
# Start development server
php spark serve

# Buka browser
http://localhost:8080/user-activity
```

---

## 🐛 Troubleshooting

### Session Tidak Tersimpan

**Masalah**: Session data hilang setelah redirect

**Solusi**:
1. Pastikan tabel `ci_sessions` ada di database
2. Cek permission folder `writable/session/`
3. Verifikasi `sessionDriver` di `App.php`
4. Enable session debugging

### Heartbeat Tidak Berfungsi

**Masalah**: Heartbeat polling tidak jalan

**Solusi**:
1. Cek console browser untuk error JavaScript
2. Verifikasi route `/session/heartbeat` ada
3. Pastikan CSRF token valid
4. Test dengan curl

### Auto-Lock Terlalu Cepat

**Masalah**: Session lock sebelum timeout seharusnya

**Solusi**:
1. Increase `$lockTimeout`
2. Pastikan heartbeat interval < lock timeout
3. Cek timezone server vs database

---

## 🤝 Kontribusi

Kontribusi sangat diterima! Silakan baca [CONTRIBUTING.md](CONTRIBUTING.md) untuk detail.

1. Fork repository
2. Buat feature branch (`git checkout -b feature/FiturKeren`)
3. Commit perubahan (`git commit -m 'Tambah FiturKeren'`)
4. Push ke branch (`git push origin feature/FiturKeren`)
5. Buat Pull Request

---

## 📄 Lisensi

Project ini dilisensikan dengan MIT License - lihat file [LICENSE](LICENSE) untuk detail.

---

## 📞 Kontak & Dukungan

**Pembuat:** Panji R. Trisindo  
**Email:** panji.trisindo@gmail.com  
**GitHub:** [@trisindopanji](https://github.com/trisindopanji)

- **Issues**: [GitHub Issues](https://github.com/trisindopanji/session-login-manager/issues)
- **Discussions**: [GitHub Discussions](https://github.com/trisindopanji/session-login-manager/discussions)

---

## 🌟 Star History

Jika project ini membantu Anda, berikan ⭐ ya!

[![Star History Chart](https://api.star-history.com/svg?repos=trisindopanji/session-login-manager&type=Date)](https://github.com/trisindopanji/session-login-manager)

---

<div align="center">

**Dibuat dengan ❤️ oleh Panji R. Trisindo**

[⬆ Kembali ke Atas](#bahasa-indonesia)

</div>
