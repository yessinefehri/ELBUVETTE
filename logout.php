<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logging Out...</title>
</head>
<body style="background: #1a0808; color: #eeddcc; font-family: sans-serif; text-align: center; margin-top: 20%;">
    <h2>Leaving the table...</h2>
    <script>
        try {
            localStorage.removeItem('buvette_username');
        } catch(e) {}
        window.location.href = 'login.html';
    </script>
</body>
</html>
