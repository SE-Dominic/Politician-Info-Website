<?php
require_once __DIR__ . '/laceSession.php';
startLaceSession();

if (($_SESSION['role'] ?? null) !== 'admin') {
    header('Location: access.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | LACE</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="adminStyles.css">
    <script src="adminNav.js" defer></script>
</head>
<body class="admin-auth-pending" data-admin-protected="true">
    <header class="site-header">
        <nav aria-label="Main navigation">
            <a href="home.html">Home</a>
            <a href="legislator.html">Legislators</a>
            <a href="discussion.html">Discussions</a>
            <a href="compare.html">Compare</a>
            <a href="profile.html">Profile</a>
            <a href="access.html">Login/Register</a>
        </nav>
    </header>

    <main class="admin-dashboard">
        <section class="admin-overview" aria-labelledby="admin-title">
            <div class="admin-overview-copy">
                <h1 id="admin-title">Admin Dashboard</h1>
                <p>Manage users, monitor activity, review reports, and handle escalations.</p>
            </div>
            <div id="metricsBoard">
                <table aria-label="Dashboard metrics">
                    <thead>
                        <tr>
                            <th scope="col">Total Users</th>
                            <th scope="col">Open Tickets</th>
                            <th scope="col">Pending Escalations</th>
                            <th scope="col">Active Moderators</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>0</td>
                            <td>0</td>
                            <td>0</td>
                            <td>0</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="adminUserManagement" aria-labelledby="users-title">
            <h2 id="users-title">User Management</h2>
            <button type="button" onclick="handleCreateUserClick()">+ Create User</button>
            <input type="search" aria-label="Search users" placeholder="Search users by name, email, or username">
            <div id="userFilters">
                <select aria-label="Filter by role">
                    <option value="" selected disabled>All Roles</option>
                </select>
                <select aria-label="Filter by status">
                    <option value="" selected disabled>Select Status</option>
                </select>
                <select aria-label="Filter by time">
                    <option value="" selected disabled>Select Time</option>
                </select>
                <button type="button" onclick="resetFilters()">Reset Filters</button>
            </div>
            <div id="userTable" aria-live="polite"></div>
            <button type="button" aria-label="Previous user page" onclick="filterPageBack()">&lt;</button>
            <button type="button" aria-label="Next user page" onclick="filterPageForward()">&gt;</button>
        </section>

        <section id="adminTechnicalReports" aria-labelledby="reports-title">
            <h2 id="reports-title">Technical Reports</h2>
            <button type="button" onclick="createNewTicket()">+ New Ticket</button>
            <ul>
                <li><a href="#">All Tickets</a></li>
                <li><a href="#">Open</a></li>
                <li><a href="#">In Progress</a></li>
                <li><a href="#">Resolved</a></li>
            </ul>
            <div id="ticketTable" aria-live="polite"></div>
            <button type="button" aria-label="Previous ticket page" onclick="reportPageBack()">&lt;</button>
            <button type="button" aria-label="Next ticket page" onclick="reportPageForward()">&gt;</button>
        </section>

        <section id="moderatorEscalations" aria-labelledby="escalations-title">
            <h2 id="escalations-title" class="visually-hidden">Moderator Escalations</h2>
            <ul>
                <li><button type="button" onclick="showPendingEscalations()">Pending</button></li>
                <li><button type="button" onclick="showInReviewEscalations()">In Review</button></li>
                <li><button type="button" onclick="showResolvedEscalations()">Resolved</button></li>
            </ul>
            <div id="escalationsTable" aria-live="polite"></div>
            <button type="button" aria-label="Previous escalations page" onclick="escalationsPageBack()">&lt;</button>
            <button type="button" aria-label="Next escalations page" onclick="escalationsPageForward()">&gt;</button>
        </section>

        <section id="siteLogsAndActivity" aria-labelledby="activity-title">
            <h2 id="activity-title" class="visually-hidden">Site Logs and Activity</h2>
            <select name="activityTypesDropdown" aria-label="Activity type">
                <option value="" disabled selected>Activity Types</option>
                <option value="test">test</option>
            </select>
            <select name="siteLogsTimeDropDown" aria-label="Activity time">
                <option value="" disabled selected>Time</option>
            </select>
            <button type="button" aria-label="Refresh site logs" onclick="refreshSiteLogs()">&#x21bb;</button>
            <div id="siteLogsTable" aria-live="polite"></div>
            <button type="button" aria-label="Previous activity page" onclick="siteLogsPageBack()">&lt;</button>
            <button type="button" aria-label="Next activity page" onclick="siteLogsPageForward()">&gt;</button>
        </section>
    </main>
</body>
</html>
