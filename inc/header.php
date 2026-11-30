<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?? 'SPK Pemilihan Kambing Berkualitas' ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body {
    margin: 0;
    display: flex;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: #212529;    
}

/* Sidebar */
.sidebar {
    width: 260px;
    flex-shrink: 0;
    background: #212529;
    color: #fff;
    display: flex;
    flex-direction: column;
    padding: 60px 15px 20px 15px;
    position: sticky;
    top: 0;
    left: 0;
    height: 100vh;
    overflow-y: auto;
    transition: width 0.3s ease, background 0.3s ease;
    z-index: 1000;
}
.sidebar.collapsed {
    width: 70px;
}

/* Profil */
.sidebar .profile {
    text-align: center;
    margin-bottom: 20px;
    transition: opacity 0.3s;
}
.sidebar.collapsed .profile h5,
.sidebar.collapsed .profile small {
    display: none;
}
.sidebar .profile i {
    font-size: 50px;
    margin-bottom: 10px;
}

/* Link menu */
.sidebar a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    color: #fff;
    text-decoration: none;
    border-radius: 6px;
    margin-bottom: 8px;
    transition: background 0.3s, padding 0.3s;
    white-space: nowrap;
}
.sidebar a i {
    min-width: 20px;
    text-align: center;
}
.sidebar.collapsed a span {
    display: none;
}
.sidebar a:hover {
    background: rgba(255,255,255,0.2);
}
.sidebar a.active {
    background: rgba(255,255,255,0.3);
}

/* Tombol toggle */
.toggle-btn {
    position: absolute;
    top: 15px;
    right: 10px;
    background: #212529;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 2px solid #fff;
    z-index: 1100;
}

/* Content */
.content {
    flex-grow: 1;
    padding: 20px;
    background: #f8f9fa;
    transition: width 0.3s ease, padding 0.3s ease;
    margin-left: 0 !important;
    min-width: 0;
}
</style>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const toggleBtn = document.querySelector(".toggle-btn");
    const sidebar = document.querySelector(".sidebar");

    toggleBtn.addEventListener("click", function() {
        sidebar.classList.toggle("collapsed");
    });
});
</script>
