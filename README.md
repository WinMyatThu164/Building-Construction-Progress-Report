# 🏗️ Building Construction Progress Report System

## 📖 Project Overview

The **Building Construction Progress Report System** is a web-based application developed to manage construction project information and monitor building construction progress.

The system provides a centralized platform for administrators to manage projects, buildings, floors, rooms, and construction progress reports. It also allows administrators to view construction progress history, monitor project locations on an interactive map, and generate reports.

The main purpose of this system is to make construction progress monitoring and information management easier, more organized, and more efficient.

## 🎯 Project Objectives

- To manage construction project information systematically.
- To manage building, floor, and room information.
- To record and monitor construction progress.
- To maintain construction progress records and history.
- To upload and manage construction-related photos and documents.
- To display project locations on an interactive map.
- To generate and export construction progress reports.
- To provide a user-friendly interface with Myanmar and English language support.

## ✨ Main Features

### 🔐 1. Authentication
- Admin Login and Logout.
- Session-based authentication.
- Protected access to system pages.

### 📊 2. Dashboard
- Display project and building statistics.
- Show overall construction progress.
- Display construction progress summaries.
- Visualize progress information using charts.

### 📁 3. Project Management
- Add new construction projects.
- View project details.
- Update project information.
- Delete project information.
- Manage project location using latitude and longitude.
- Manage project status.

**Project Status:**
- 🟣 Planning
- 🔵 Ongoing
- 🟢 Completed
- 🟠 On Hold
- 🔴 Cancelled

### 🏢 4. Building Management
- Add new buildings under projects.
- View building information.
- Update building details.
- Delete building information.
- Manage building construction details.

### 🏬 5. Floor Management
- Add floors to buildings.
- View floor information.
- Update floor details.
- Delete floor information.

### 🚪 6. Room Management
- Add rooms under building floors.
- View room information.
- Update room details.
- Delete room information.

### 📝 7. Progress Reporting
- Create construction progress reports.
- Record construction progress percentages.
- Update progress information.
- Record reasons when construction progress decreases.
- Upload progress-related photos and documents.

### 📜 8. Progress History
- View previous construction progress records.
- Search progress history.
- Filter records by project and building.
- Filter records by progress type and date range.
- View historical construction progress information.

### 🗺️ 9. Map
- Display construction project locations across Myanmar.
- Show project locations using interactive map markers.
- Display project names, locations, statuses, and progress percentages.
- Use different marker colors to represent project statuses.
- Support map zoom and navigation.

### 📑 10. Reports and Export
- Generate construction progress reports.
- Filter reports by project and building.
- Filter reports by reporting period.
- Display construction progress summary information.
- Export reports in CSV and Excel formats.
- Print construction report information.

## 🛠️ Technologies Used

### 💻 Backend
- PHP 8.5
- MySQL 8.4
- PDO (PHP Data Objects)

### 🎨 Frontend
- HTML5
- CSS3
- JavaScript

### 📚 Libraries and APIs
- **Chart.js** – For displaying dashboard charts.
- **Leaflet.js** – For interactive maps.
- **OpenStreetMap** – For map data and visualization.

### ⚙️ Development Tools and Environment
- Visual Studio Code
- Ubuntu on Windows Subsystem for Linux (WSL)
- Nginx Web Server
- PHP-FPM
- MySQL Server
- Git and GitHub

## 🏛️ System Architecture

The system follows the **Model-View-Controller (MVC)** architectural pattern.

- **Model:** Handles database operations and data management.
- **View:** Displays the user interface and system information.
- **Controller:** Handles user requests and connects models with views.

This structure helps organize the application and makes the source code easier to maintain.

## 📂 Project Directory Structure

```text
bcms/
│
├── app/
│   ├── config/
│   ├── controllers/
│   ├── helpers/
│   ├── middleware/
│   ├── models/
│   └── views/
│
├── public/
│   ├── assets/
│   ├── buildings/
│   ├── floors/
│   ├── maps/
│   ├── projects/
│   ├── progress-history/
│   ├── progress-reports/
│   ├── reports/
│   ├── rooms/
│   └── index.php
│
├── storage/
│   └── attachments/
│
└── README.md
```

## 🗄️ Database

The system uses **MySQL** to store and manage construction project information.

Main database tables include:

- `admins`
- `projects`
- `buildings`
- `building_floors`
- `building_rooms`
- `progress_reports`
- `attachments`
- `audit_logs`

Database operations are handled using PDO and prepared statements.

## 🚀 Installation and Setup

### 📋 Requirements

- Ubuntu / Linux environment
- PHP 8.5 or later
- MySQL 8.4 or later
- Nginx Web Server
- PHP-FPM
- PDO MySQL Extension

### Step 1: Clone the Repository

```bash
git clone <your-github-repository-url>
```

### Step 2: Navigate to the Project Directory

```bash
cd bcms
```

### Step 3: Configure the Database

Configure the database connection in:

```text
app/config/database.php
```

Use the existing MySQL database and configure the appropriate database credentials.

Ensure that the required database tables are available before running the application.

### Step 4: Configure the Web Server

Configure Nginx to use the project's `public` directory as the document root and connect PHP requests to PHP-FPM.

### Step 5: Run the Application

Open the application in a web browser:

```text
http://localhost:8080
```

## 👤 User Role

The system is designed for the **Administrator**.

The administrator is responsible for:

- Managing construction projects.
- Managing buildings, floors, and rooms.
- Recording construction progress.
- Managing progress report attachments.
- Reviewing construction progress history.
- Monitoring project locations.
- Generating and exporting reports.

## 🌐 Language Support

The system supports two languages:

- 🇲🇲 Myanmar (မြန်မာဘာသာ)
- 🇬🇧 English

Administrators can switch between the supported languages through the system interface.

## 🔒 Security Features

- Session-based authentication.
- Authentication middleware for protected pages.
- CSRF token protection.
- PDO prepared statements for database operations.
- File upload validation.
- Restricted access to private attachment storage.

## 🏁 Conclusion

The Building Construction Progress Report System provides a centralized solution for managing construction project information and monitoring building construction progress.

By integrating project management, building management, progress reporting, progress history, interactive maps, and report generation, the system helps administrators manage construction information systematically and monitor project progress more effectively.
