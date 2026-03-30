# IPL Management System — Complete Project Documentation

## 📌 1. PROJECT DESCRIPTION

### What is this system?
The **IPL Management System** is a full-stack database application that manages the
Indian Premier League (IPL) cricket tournament data. It allows administrators to
manage teams, players, matches, stadiums, umpires, sponsors, and player contracts
through a modern browser-based interface.

### Features:
- **Dashboard** with live stats and an IPL Points Table
- **Teams** – view, add, edit, delete all 8 franchise teams
- **Players** – manage player profiles, roles, batting/bowling styles; view player contracts
- **Matches** – record match data with automatic winner calculation
- **Sponsors** – manage sponsors including Title Sponsors; view sponsorship per team
- **Venues** – manage stadiums (capacity, city) and umpires
- **Record Navigation** – First / Prev / Next / Last buttons on each entity
- **Search** – real-time search by name/ID on key sections

---

## 🗄️ 2. DATABASE DESIGN

### Relational Schema (Tables derived from ER Diagram)

| Table           | Primary Key    | Foreign Keys                      | Key Attributes                               |
|-----------------|----------------|-----------------------------------|----------------------------------------------|
| STADIUM         | Stadium_ID     | —                                 | Stadium_Name, City, Capacity                 |
| UMPIRE          | Umpire_ID      | —                                 | Name, Country, Experience                    |
| TEAM            | Team_ID        | —                                 | Team_Name                                    |
| SPONSOR         | Sponsor_ID     | —                                 | Company_Name, Country, Is_Title_Sponsor      |
| MATCH           | Match_ID       | Stadium_ID, Umpire_ID             | Match_Date, Match_Type                       |
| PLAYED          | (Match_ID, Team_ID) | Match_ID, Team_ID           | Team_Runs, Wickets_Lost, Result              |
| PLAYER          | Player_ID      | —                                 | Name, Nationality, Role, Batting/BowlingStyle|
| SIGNS           | (Team_ID, Player_ID) | Team_ID, Player_ID         | (relationship table)                         |
| PLAYER_CONTRACT | Contract_ID    | Player_ID, Team_ID                | Year, Price, Role_In_Team, Retained          |
| SPONSORED_BY    | (Sponsor_ID, Team_ID) | Sponsor_ID, Team_ID       | Sponsor_Amount                               |

### ER-to-Relational Mapping Notes:
- **TITLE_SPONSOR** (subtype of SPONSOR) is collapsed into SPONSOR table using
  `Is_Title_Sponsor` boolean and `Business_Domain` column.
- **HOSTED_AT** (MATCH ↔ STADIUM, 1:N) → Stadium_ID as FK in MATCH table
- **OFFICIATED_BY** (MATCH ↔ UMPIRE, N:1) → Umpire_ID as FK in MATCH table
- **PLAYED** (TEAM ↔ MATCH, M:N) → separate bridge table with match result attributes
- **SIGNS** (TEAM ↔ PLAYER, 1:N) → bridge table for team-player assignment
- **SPONSORED_BY** (SPONSOR ↔ TEAM, 1:N) → bridge table with Sponsor_Amount
- **HAS_CONTRACT** (PLAYER ↔ PLAYER_CONTRACT, 1:N) → FK Player_ID in PLAYER_CONTRACT

---

## 🎨 3. FRONTEND DESIGN

### Technology:
- Pure HTML5, CSS3, Vanilla JavaScript (no frameworks)
- Google Fonts: Rajdhani (display) + Nunito (body)
- Color theme: Deep Navy (#0a0e1f) + Gold (#f5a623) + Orange accent

### Pages / Sections:
1. **Dashboard** – stats cards + live IPL points table
2. **Teams** – table with search, navigation, add/edit/delete modals
3. **Players** – full player table with team assignment and contract viewer
4. **Matches** – match records with auto-winner badge
5. **Sponsors** – sponsor table + sponsorship-per-team breakdown
6. **Venues** – stadiums and umpires side-by-side

### UI Components:
- Toast notifications (success/error/info)
- Animated modal popups for forms
- Badge components (Win/Loss/Tie/Role/Nationality)
- Responsive table with mobile data-label support
- Gold scrollbar styling

---

## ⚙️ 4. BACKEND (PHP) — File Structure

```
/project
  /php
    db_connect.php    — PDO connection + helpers
    teams.php         — CRUD for TEAM
    players.php       — CRUD for PLAYER
    matches.php       — CRUD for MATCH + performance logic
    sponsors.php      — CRUD for SPONSOR + amount summary
    stadiums.php      — CRUD for STADIUM
    helpers.php       — Dropdown data + dashboard stats
  /css
    style.css         — Full stylesheet
  /js
    app.js            — All frontend logic & API calls
  index.html          — Main SPA page
  schema.sql          — Full database schema + sample data
```

### Security measures:
- All queries use **PDO Prepared Statements** (parameterized) — prevents SQL injection
- Input trimming and validation on all POST/PUT handlers
- HTTP method checking with fallthrough to 405 response
- CORS headers set for development flexibility

---

## 🔁 5. NAVIGATION FEATURES

All major entities (Teams, Players, Matches) support:

| Button | Action |
|--------|--------|
| ⏮ First | Loads record with lowest ID |
| ◀ Prev | Loads previous record; wraps to last if at beginning |
| Next ▶ | Loads next record; wraps to first if at end |
| Last ⏭ | Loads record with highest ID |

Navigation state is tracked per section in `navState` object in `app.js`.

---

## 📊 6. APPLICATION LOGIC IMPLEMENTATION

### Feature 1: Auto Match Winner Calculation (matches.php)
When adding a match with both team scores:
```php
// Compare runs to determine winner automatically
$t1Result = $t1Runs > $t2Runs ? 'Win' : ($t1Runs < $t2Runs ? 'Loss' : 'Tie');
$t2Result = $t2Runs > $t1Runs ? 'Win' : ($t2Runs < $t1Runs ? 'Loss' : 'Tie');
```
User enters Team 1 Runs + Team 2 Runs → backend inserts correct Win/Loss/Tie
automatically into the PLAYED table. No manual result selection needed.

### Feature 2: IPL Points Table / Team Performance Summary
SQL query in `matches.php?action=performance`:
```sql
SELECT Team_Name,
  COUNT(CASE WHEN Result='Win' THEN 1 END) AS Wins,
  COUNT(CASE WHEN Result='Win' THEN 1 END) * 2 AS Points,
  ROUND(AVG(Team_Runs), 2) AS Avg_Runs
FROM TEAM JOIN PLAYED ...
ORDER BY Points DESC, Avg_Runs DESC
```
Displayed on Dashboard as a ranked points table with playoff zone highlighting (Top 4).
Net Run Rate (NRR) is computed in JS as `(avg_runs - 150) / 10` for illustration.

### Feature 3: Sponsor Amount Summary per Team
```sql
SELECT Team_Name,
  GROUP_CONCAT(Company_Name) AS Sponsors,
  SUM(Sponsor_Amount) AS Total_Sponsorship
FROM TEAM JOIN SPONSORED_BY JOIN SPONSOR
GROUP BY Team_Name ORDER BY Total_Sponsorship DESC
```
Shown in the Sponsors section as a ranked breakdown table.

---

## 📸 7. SAMPLE OUTPUT / DATA

### Dashboard shows:
```
Teams: 8    Players: 10    Matches: 6    Sponsors: 5    Stadiums: 5
Total Sponsorship: ₹228.00 Cr

Points Table:
#1 Mumbai Indians    6M  4W  2L  8Pts  +0.66
#2 Chennai Super Kings  6M  3W  3L  6Pts  +0.52
...
```

### Matches table shows:
```
ID | Date         | Type   | Venue               | Teams                         | Result
1  | 22 Mar 2024  | League | Wankhede, Mumbai    | Mumbai Indians vs CSK         | 🏆 Mumbai Indians
2  | 24 Mar 2024  | League | Eden Gardens, KKR   | RCB vs KKR                    | 🏆 RCB
6  | 26 May 2024  | Final  | Narendra Modi, Ahm  | Mumbai Indians vs CSK         | 🏆 Mumbai Indians
```

### Player Contracts:
```
Virat Kohli      | RCB     | 2024 | ₹21.00 Cr | Captain    | ❌ Not Retained
Ravindra Jadeja  | CSK     | 2024 | ₹18.00 Cr | All-Rounder| ✅ Retained
Rohit Sharma     | MI      | 2024 | ₹16.00 Cr | Captain    | ✅ Retained
```

---

## 🚀 SETUP INSTRUCTIONS

### Requirements:
- PHP 7.4+ with PDO extension
- MySQL 5.7+ or MariaDB 10.3+
- Any local server: XAMPP, WAMP, MAMP, or Laragon

### Steps:
1. Copy `/project` folder into your web server's root (e.g., `htdocs/` for XAMPP)
2. Open `phpMyAdmin` or MySQL CLI
3. Run `schema.sql` to create the database and insert sample data
4. Open `php/db_connect.php` and set your DB username/password
5. Open browser → `http://localhost/project/`

### Quick Start (XAMPP):
```
1. Start Apache + MySQL in XAMPP Control Panel
2. Copy project to C:\xampp\htdocs\project\
3. Go to http://localhost/phpmyadmin → Import schema.sql
4. Open http://localhost/project/index.html
```

---

## 📁 COMPLETE FILE LIST

```
project/
├── index.html              ← Main application (SPA)
├── schema.sql              ← Database schema + sample data
├── README.md               ← This file
├── css/
│   └── style.css           ← Full stylesheet (IPL theme)
├── js/
│   └── app.js              ← All frontend JavaScript
└── php/
    ├── db_connect.php      ← Database connection (PDO)
    ├── teams.php           ← Teams CRUD API
    ├── players.php         ← Players CRUD API
    ├── matches.php         ← Matches CRUD + Performance Logic
    ├── sponsors.php        ← Sponsors CRUD + Amount Logic
    ├── stadiums.php        ← Stadiums CRUD
    └── helpers.php         ← Dropdown data + Dashboard stats
```

Total: 9 source files, ~1,800+ lines of code
