<nav class="sidebar">
    <ul>
        <li><a href="#" class="icon-link"><i class="fas fa-home"></i><span class="tooltip">Home</span></a></li>
        <li><a href="#" class="icon-link"><i class="fas fa-user"></i><span class="tooltip">Patients</span></a></li>
        <li><a href="#" class="icon-link"><i class="fas fa-calendar-check"></i><span class="tooltip">Appointments</span></a></li>
        <li><a href="#" class="icon-link"><i class="fas fa-file-medical"></i><span class="tooltip">Reports</span></a></li>
        <li><a href="#" class="icon-link"><i class="fas fa-cogs"></i><span class="tooltip">Settings</span></a></li>
    </ul>
</nav>

<style>
    .sidebar {
        width: 60px;
        background: #333;
        transition: width 0.3s;
    }
    .sidebar ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .sidebar li {
        text-align: center;
    }
    .icon-link {
        display: block;
        padding: 15px;
        color: #fff;
        text-decoration: none;
        transition: background 0.3s;
    }
    .icon-link:hover {
        background: #575757;
    }
    .tooltip {
        display: none;
        position: absolute;
        background: rgba(0, 0, 0, 0.7);
        color: #fff;
        padding: 5px;
        border-radius: 5px;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        opacity: 0;
        transition: opacity 0.3s;
    }
    .icon-link:hover .tooltip {
        display: block;
        opacity: 1;
    }
</style>