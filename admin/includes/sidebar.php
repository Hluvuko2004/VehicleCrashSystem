<!-- Toggle Button -->
<div id="toggleSidebar" onclick="toggleSidebar()" style="position: fixed; top: 20px; left: 20px; z-index: 1100; background: #2c3e50; color: white; padding: 10px 12px; border-radius: 8px; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
    ☰
</div>

<!-- Sidebar -->
<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <h2>Admin Panel</h2>
    <a href="./admin_landing_page.php">📊 <span>Dashboard</span></a>
    <a href="./add_emergency_responder.php">➕ <span>Add Emergency Responder</span></a>
    <a href="./add_important_message.php">📢 <span>Add Important Message</span></a>
    <a href="./view_ambulances.php">🚑 <span>View Ambulances</span></a>
    <a href="./view_users.php">👤 <span>View Users</span></a>
    <a href="./view_crashes.php">💥 <span>View Crashes</span></a>
    <a href="./reactivate.php">🔄 <span>Reactivate Users/Responders</span></a>
    <a href="./maintenance.php">🛠️ <span>Maintenance</span></a> <!-- New Maintenance link -->
    <a href="./logout.php">🚪 <span>Logout</span></a>
</div>


<style>
    .sidebar {
        width: 220px;
        background: rgba(44, 62, 80, 0.9);
        backdrop-filter: blur(10px);
        color: #ecf0f1;
        position: fixed;
        height: 100vh;
        padding: 25px 20px;
        box-shadow: 5px 0 20px rgba(0, 0, 0, 0.3);
        transition: transform 0.3s ease-in-out;
        z-index: 1000;
        border-right: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar.hidden {
        transform: translateX(-100%);
    }

    .sidebar h2 {
        font-size: 22px;
        margin-bottom: 30px;
        color: #ffffff;
        text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
    }

    .sidebar a {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #ecf0f1;
        padding: 12px 10px;
        text-decoration: none;
        border-radius: 6px;
        transition: all 0.3s ease;
        font-weight: 500;
    }

    .sidebar a:hover {
        background-color: rgba(255, 255, 255, 0.1);
        padding-left: 20px;
        box-shadow: inset 3px 0 0 #1abc9c;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar.visible {
            transform: translateX(0);
        }

        #toggleSidebar {
            left: 10px;
        }
    }
</style>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('hidden');
        sidebar.classList.toggle('visible');
    }
</script>
