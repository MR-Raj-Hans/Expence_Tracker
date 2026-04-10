# TrackMate (Smart Expense Tracker)

TrackMate is a modern, Single-Page Application (SPA) designed to help you manage your personal finances with intelligence. It features dynamic budget tracking, automated transaction monitoring, and AI-powered observations powered by the Claude API to give you insights into your spending habits.

## 📸 Screenshots

### 1. Dashboard UI
![TrackMate Dashboard](docs/dashboard_ui.png)
*Modern dark-themed dashboard with real-time analytics and AI Insights.*

### 2. Database Management (phpMyAdmin)
![Database Structure](docs/database_structure.png)
*Relational database structure managing budgets, expenses, and categories.*

### 3. Local Server Setup (XAMPP)
![XAMPP Setup](docs/xampp_setup.png)
*Configured local environment running Apache and MySQL on custom ports (3307).*

*(Note: Screenshots are stored in the `docs/` folder.)*

---

## ✨ Features

- **Dynamic Dashboard**: Beautiful glassmorphism UI leveraging Chart.js to map out category distributions (Donut charts) and spending trends over time (Line charts).
- **Budget Health System**: Set custom monthly budgets for specific categories. The UI visually maps your spending, throwing warning toasts when you hit 80% usage and completely blocking overspend when you reach 100%.
- **AI Financial Advisor**: Hooked effortlessly into Anthropics' Claude API (`claude-3-5-sonnet`) to retrieve 3-5 crisp, plain-English observations about your spending habits across the last 30 days.
- **Responsive Architecture**: Fits perfectly on desktops via rich grids, while snapping into horizontal scrollable native app views on mobile devices.
- **Transaction Filtering**: Seamlessly filter thousands of transactions by month natively in the browser.

## 🛠 Tech Stack

- **Frontend**: HTML5, Vanilla CSS (Custom Design System with CSS Variables), Vanilla JavaScript.
- **Charts**: Chart.js (via CDN).
- **Backend & API Logic**: Procedural PHP (RESTful Endpoints).
- **Database**: MySQL via PDO.
- **AI Integrations**: cURL mapping to Anthropics Claude API.

## 🚀 Getting Started

### Prerequisites
- A local server environment like **XAMPP**, WAMP, or Laravel Valet.
- **PHP 8.0+**
- **MySQL** running locally (usually port `3306` or `3307`).

### Installation

1. **Clone or Download** the repository to your local machine.
2. **Configure Database & API Keys**:
   Open `config/config.php` and configure your database host, port, and root credentials:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3307'); // Adjust if yours is 3306
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'expense_tracker');

   // Add your Claude API key here to enable AI forecasts!
   define('CLAUDE_API_KEY', 'sk-ant-xxxxxxxxxxxx');
   ```
3. **Start your PHP Server**:
   Open a terminal in the project root directory and run:
   ```bash
   php -S localhost:8000
   ```
4. **Seed the Database**:
   Navigate to `http://localhost:8000/setup.php` in your browser. This will automatically execute DDL statements to build tables and seed them with 30 days of randomized dummy data!
5. **Launch**:
   Visit `http://localhost:8000/index.php` and start tracking!
