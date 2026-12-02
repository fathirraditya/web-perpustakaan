* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f0f5fb;
    color: #24364b;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 235px;
    flex-shrink: 0;
    background: #073b66;
    color: white;
    padding: 25px 15px;
}

.sidebar h3 {
    font-size: 20px;
    line-height: 1.5;
    margin-bottom: 30px;
    padding: 0 10px 20px;
    border-bottom: 1px solid #315b7c;
}

.sidebar small {
    color: #c8e3fa;
    font-size: 13px;
    font-weight: normal;
}

.sidebar a {
    display: block;
    padding: 13px 15px;
    margin-bottom: 8px;
    color: #eaf4ff;
    text-decoration: none;
    border-radius: 8px;
    transition: 0.2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #0879d9;
    color: white;
}

/* Konten utama */
.main {
    flex: 1;
    min-width: 0;
    padding: 25px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    background: white;
    padding: 18px 22px;
    margin-bottom: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #17365d12;
}

.topbar strong {
    color: #073b66;
    font-size: 17px;
}

.topbar span {
    white-space: nowrap;
}

/* Banner sambutan */
.banner {
    background: linear-gradient(120deg, #d9efff, #ffffff);
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 25px;
    border: 1px solid #dcecfb;
}

.banner h2 {
    color: #064477;
    font-size: 27px;
    margin-bottom: 12px;
}

.banner p {
    line-height: 1.7;
    margin-bottom: 18px;
}

.banner span {
    color: #1767a6;
    font-size: 14px;
    font-weight: bold;
}

/* Kartu statistik */
.stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.stat {
    background: white;
    padding: 22px 15px;
    text-align: center;
    border-radius: 13px;
    border: 1px solid #e1eaf4;
    box-shadow: 0 3px 12px #17365d12;
    color: #64748b;
    font-size: 14px;
}

.stat strong {
    display: block;
    color: #07569a;
    font-size: 30px;
    margin: 12px 0 8px;
}

/* Panel dan tabel */
.panels {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin-bottom: 22px;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 13px;
    border: 1px solid #e1eaf4;
    box-shadow: 0 3px 12px #17365d12;
    min-width: 0;
    overflow-x: auto;
}

.panel h3 {
    color: #073b66;
    font-size: 18px;
    margin-bottom: 18px;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

th, td {
    padding: 13px 10px;
    text-align: left;
    border-bottom: 1px solid #e7eef6;
}

th {
    background: #edf6ff;
    color: #064477;
    white-space: nowrap;
}

tbody tr:hover {
    background: #f5faff;
}

.panel > p {
    color: #64748b;
    margin-top: 10px;
    line-height: 1.6;
}

/* Tampilan responsif */
@media (max-width: 1000px) {
    .stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .panels {
        grid-template-columns: 1fr;
    }

    .sidebar {
        width: 200px;
    }
}

@media (max-width: 600px) {
    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        padding: 18px;
    }

    .sidebar h3 {
        margin-bottom: 15px;
    }

    .main {
        padding: 14px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .banner {
        padding: 22px;
    }

    .stats {
        gap: 12px;
    }

    .stat {
        padding: 18px 8px;
    }
}