<div align="center">

<!-- Actual Website Hero Screenshot & GIF Header -->
<a href="https://youtube.com/@Auroraxyt">
  <img src="assets/images/website_hero.png" alt="SANJANA AURORA // Tactical FPS Website Live Screenshot" width="100%" />
</a>

<br/><br/>

[![PHP Version](https://img.shields.io/badge/PHP-7.4%20%7C%208.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Valorant Theme](https://img.shields.io/badge/Theme-Valorant%20%2F%20CS2%20Tactical-FF4655?style=for-the-badge&logo=valorant&logoColor=white)](https://playvalorant.com)
[![YouTube Live](https://img.shields.io/badge/YouTube-Live%20Sync-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://youtube.com/@Auroraxyt)
[![Twitch Ready](https://img.shields.io/badge/Twitch-Stream%20HUD-9146FF?style=for-the-badge&logo=twitch&logoColor=white)](https://twitch.tv)
[![PHPMailer](https://img.shields.io/badge/PHPMailer-SMTP%20Socket-00F0FF?style=for-the-badge&logo=gmail&logoColor=white)](https://github.com/PHPMailer/PHPMailer)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

<br/>

</div>

---

## 📖 Table of Contents

- [🖼️ Actual Website Screenshots & Live Previews](#️-actual-website-screenshots--live-previews)
- [✨ Feature Highlights & Visual Badges](#-feature-highlights--visual-badges)
- [🎨 Design Aesthetics & Color Palette](#-design-aesthetics--color-palette)
- [🛠️ System Architecture & Data Flow](#-system-architecture--data-flow)
- [📁 Project Directory Structure](#-project-directory-structure)
- [🚀 Quick Start & Installation](#-quick-start--installation)
  - [Option A: PHP Built-in Server (CLI)](#option-a-php-built-in-server-cli--recommended)
  - [Option B: XAMPP Apache Server](#option-b-xampp-apache-server)
- [⚙️ Admin Control Panel & Configuration](#-admin-control-panel--configuration)
- [✉️ Contact Form & SMTP Mail Setup](#️-contact-form--smtp-mail-setup)
- [🤝 Contributing & License](#-contributing--license)

---

## 🖼️ Actual Website Screenshots & Live Previews

<div align="center">

### ⚡ 1. Hero Section Live Website Snapshot

<img src="assets/images/banner.svg" alt="Actual Hero Section Website Snapshot" width="95%" />

<br/><br/>

### 🎬 2. Animated Valorant Jett Hero GIF

<img src="assets/images/hero_section.gif" alt="Actual Animated Hero Section GIF Demo" width="95%" />

<br/><br/>

### 🥷 3. Streamer Profile & Agent Dossier Snapshot

<img src="assets/images/website_dossier.png" alt="Streamer Profile & Agent Dossier Live Snapshot" width="95%" />

<br/><br/>

### 🎯 4. Stream Highlights & YouTube Clips Grid Snapshot

<img src="assets/images/hud_preview.svg" alt="Tactical HUD Dashboard & Video Clips Live Snapshot" width="95%" />

*Fig 1, 2, 3 & 4: Actual High-Resolution Screenshots captured directly from the live running website at http://localhost:8000.*

</div>

---

## ✨ Feature Highlights & Visual Badges

<div align="center">

| Visual Feature Badge | Core Capability | PHP & JS Architecture |
| :---: | :--- | :--- |
| ![Live Sync Badge](https://img.shields.io/badge/🔴_Live_Status-Auto_Cached-ff4655?style=flat-square) | **Automated YouTube & Stream Sync** | Queries channel statistics (subscribers, view counts, live status) with background JSON file caching (`yt_stats_cache.json`). |
| ![HUD UI Badge](https://img.shields.io/badge/🎯_Tactical_HUD-Polygonal_Clip-00f0ff?style=flat-square) | **Valorant / CS2 Gaming Design System** | Custom CSS clip-paths, dark slate theme (`#0f1923`), scanline overlays, mouse-following particle canvas grid. |
| ![Modal Badge](https://img.shields.io/badge/🎥_Modal_Player-YouTube_Lightbox-FF0000?style=flat-square) | **YouTube Clip Lightbox Modal** | Embedded iframe modal lightbox popup allowing viewers to watch stream clips without leaving the site. |
| ![Admin Badge](https://img.shields.io/badge/⚙️_Admin_Dashboard-Live_Controls-777BB4?style=flat-square) | **Web Control Dashboard (`admin.php`)** | Secure web panel to update YouTube clip links, sensitivity settings, and override stream status on the fly. |
| ![PHPMailer Badge](https://img.shields.io/badge/✉️_Party_Lobby-PHPMailer_Socket-9146FF?style=flat-square) | **Party Lobby Contact Form** | Asynchronous contact form socket powered by standalone PHPMailer with fallback to native `mail()`. |

</div>

---

## 🎨 Design Aesthetics & Color Palette

```
+-------------------------------------------------------------------+
|  PRIMARY SLATE:      #0F1923  |  Dark Steel Background             |
|  PANEL ACCENT:       #1F2326  |  Tactical Frame Grey              |
|  TACTICAL RED:       #FF4655  |  Valorant Neon Glow & CTA Buttons  |
|  CYBER CYAN:         #00F0FF  |  HUD Indicators & Particle Lines  |
|  TEXT PRIMARY:       #ECE8E1  |  Off-White High-Contrast Typography|
+-------------------------------------------------------------------+
```

---

## 🛠️ System Architecture & Data Flow

```mermaid
flowchart TD
    A[🌐 Visitor / Browser] -->|Requests Portfolio| B[📄 index.php Main Portal]
    B -->|Renders Layout| C[🎨 header.php / footer.php]
    B -->|Reads Cache| D[(📁 yt_stats_cache.json)]
    
    subgraph YouTube Real-Time Sync Engine
        D -->|If Cache Expired > 1hr| E[🔄 get_youtube_data Helper]
        E -->|Scrapes Live Channel Data| F[📺 YouTube @Auroraxyt]
        F -->|Returns Stats & Live Status| E
        E -->|Updates JSON Cache| D
    end

    subgraph Lightbox & Dynamic UI
        A -->|Clicks Highlights Clip| G[🎬 YouTube Modal Player]
        A -->|Interacts with Canvas| H[✨ Cyber Particles System]
    end

    subgraph Contact Socket
        A -->|Submits Party Form| I[✉️ send-mail.php]
        I -->|Dispatches via PHPMailer / SMTP| J[📩 Recipient Inbox]
    end

    subgraph Admin Controls
        K[🛡️ admin.php Control Panel] -->|Updates Videos & Stats| L[📁 yt_videos_cache.json]
        K -->|Writes Credentials & Settings| M[📁 admin_config.json]
        L -->|Feeds Data| B
    end
```

---

## 📁 Project Directory Structure

```
Auroraxyt/
├── 📄 index.php                 # Main gamer portfolio portal & live HUD UI
├── 📄 admin.php                 # Admin panel for content & video management
├── 📄 send-mail.php             # PHPMailer form validation & transport handler
├── 📄 config.php                # Global site settings & SMTP config
├── 📄 update_valorant_stats.php # Valorant stats update helper module
├── 📄 youtube_links.txt         # Video links fallback configuration
├── 📄 README.md                 # Complete project documentation (this file)
├── 📄 .gitignore                # Git exclusion rules
├── 📄 .htaccess                 # Apache server rewrite & header directives
│
├── 📂 assets/
│   ├── 📂 css/
│   │   └── style.css            # Esports design system, HUD styling & responsive rules
│   ├── 📂 js/
│   │   └── main.js              # Canvas particle system, modal handlers & observers
│   ├── 📂 images/
│   │   ├── banner.svg           # Actual live website hero section SVG snapshot
│   │   ├── hud_preview.svg      # Actual live website clips section SVG snapshot
│   │   ├── website_hero.png     # High-resolution website Hero screenshot
│   │   ├── website_dossier.png  # High-resolution Agent Dossier screenshot
│   │   ├── website_clips.png    # High-resolution Stream Highlights screenshot
│   │   ├── website_lobby.png    # High-resolution Party Lobby screenshot
│   │   └── hero_section.gif     # Actual animated Valorant Jett hero section GIF
│   ├── 📄 admin_config.json     # Encrypted/hashed admin credentials store
│   ├── 📄 valorant_stats.json   # Agent loadouts, sensitivity & game stats data
│   ├── 📄 yt_stats_cache.json   # YouTube channel subscriber & live status cache
│   └── 📄 yt_videos_cache.json  # Cached video metadata & YouTube clip IDs
│
└── 📂 includes/
    ├── 📄 header.php            # HTML head, FontAwesome, fonts & top navbar
    ├── 📄 helpers.php           # JSON helper functions & security utilities
    ├── 📄 footer.php            # Tactical footer, HUD clock widget & scripts
    └── 📂 PHPMailer/            # Lightweight standalone mailer engine
        ├── Exception.php        # PHPMailer exception handler
        ├── PHPMailer.php        # Core mail engine
        └── SMTP.php             # SMTP network socket client
```

---

## 🚀 Quick Start & Installation

### Prerequisites
- **PHP** version **7.4** or **8.x** installed.
- Modern web browser.

---

### Option A: PHP Built-in Server (CLI) — *Recommended*

No web server installation (like Apache or Nginx) is needed! PHP has a built-in lightweight server.

1. **Clone or download** this repository:
   ```bash
   git clone https://github.com/MuthairSyed/Aurora_Portfolio.git
   cd Aurora_Portfolio
   ```

2. **Launch PHP's built-in web server**:
   ```bash
   php -S localhost:8000
   ```
   *(Or using XAMPP PHP binary: `C:\xampp\php\php.exe -S localhost:8000`)*

3. **Open your browser** and visit:
   👉 `http://localhost:8000`

---

### Option B: XAMPP Apache Server

If you use **XAMPP**:

1. Start **XAMPP Control Panel** and click **Start** for **Apache**.
2. Copy the project folder into your `htdocs` directory:
   ```
   C:\xampp\htdocs\Aurora_Portfolio
   ```
3. Visit the website in your browser:
   👉 `http://localhost/Aurora_Portfolio/`

---

## ⚙️ Admin Control Panel & Configuration

The portfolio features a built-in admin dashboard to manage content without touching raw code.

* **Admin Portal URL**: `http://localhost:8000/admin.php`
* **Features**:
  - Update YouTube video clip links.
  - Modify Valorant agent loadout & sensitivity settings.
  - Force refresh YouTube subscriber & view counters.
  - Toggle live stream status indicator (`LIVE 🔴` / `OFFLINE`).

---

## ✉️ Contact Form & SMTP Mail Setup

The **Party Lobby Queue** contact form allows viewers and sponsors to send direct messages.

### Standard PHP `mail()` Mode
By default, `send-mail.php` uses PHP's built-in `mail()` function.

### SMTP / Gmail Configuration
For reliable delivery via SMTP (e.g. Gmail SMTP), update `config.php`:

```php
// config.php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password'); // Gmail App Password
define('RECIPIENT_EMAIL', 'aurora.glows007@gmail.com');
```

---

## 🤝 Contributing & License

Contributions, bug fixes, and feature requests are welcome!

1. Fork the Project repository.
2. Create your Feature Branch (`git checkout -b feature/TacticalFeature`).
3. Commit your Changes (`git commit -m 'Add new Tactical HUD widget'`).
4. Push to the Branch (`git push origin feature/TacticalFeature`).
5. Open a Pull Request.

Distributed under the **MIT License**. See `LICENSE` for more information.

---

<div align="center">

**Designed with ❤️ for Sanjana "Aurora" | Powered by PHP, JavaScript & HTML5**

</div>
