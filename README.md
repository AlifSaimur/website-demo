# AI Foundry — Role-Based XAMPP PHP & MySQL Prototype (v2)

A full-stack local web prototype for managing enterprise AI project intake, triage, and delivery tracking with **Role-Based Access Control (RBAC)**, built on **XAMPP (Apache + PHP + MySQL)**.

## Role-Based Access Control Overview

1. **`management` Role**
   - Full access to the executive KPI dashboard (`index.php`) showing organization-wide request totals.
   - Can inspect, triage, approve/decline, and update stages/notes on any request (`request.php`).
   - Exclusive access to `users.php` to promote/demote user roles or create new accounts.

2. **`staff` Role**
   - Restricted from viewing the organization-wide management dashboard, triage controls, and user directory.
   - `index.php` dynamically switches to a personal portal displaying **only the requests submitted by that user**.
   - Can submit new AI requests via `submit.php` and view read-only status/feedback on their own submissions.

## Demo Accounts (Pre-Seeded in `database.sql`)

All pre-seeded accounts use the password **`password123`** (and also support 1-click login on `login.php`):

| Name | Email | Role |
| :--- | :--- | :--- |
| Saimur Rahman Alif | `admin@aifoundry.local` | `management` |
| Ujwala Chaudhari | `director@aifoundry.local` | `management` |
| Elena Rostova | `elena.rostova@example.org` | `staff` |
| Marcus Vance | `m.vance@example.org` | `staff` |

## Setup Instructions in XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Extract `ai-foundry-xampp-v2.zip` and move the `ai-foundry-xampp` folder into `htdocs` (`C:\xampp\htdocs\ai-foundry-xampp`).
3. Open `http://localhost/phpmyadmin`, go to **Import**, and import `database.sql` (replaces any earlier `ai_foundry` tables with the updated `users` + `project_requests` schema).
4. Visit `http://localhost/ai-foundry-xampp/` in your browser.
