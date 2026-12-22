<?php
session_start();
include("config.php");

if (isset($_POST['login'])) {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $sql = "SELECT * FROM employees 
            WHERE name='$name' 
            AND password='$password'";

    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0){

        $row = mysqli_fetch_assoc($result);

        $_SESSION['employee_id'] = $row['employee_id'];
        $_SESSION['name'] = $row['name'];
        $_SESSION['position'] = $row['position'];

        // 🔥 เช็คตำแหน่ง
        if($row['position'] == "Manager"){
            header("Location: manager_dashboard.php");
            exit();
        }
        else if($row['position'] == "Sales"){
            header("Location: product.php");
            exit();
        }
        else{
            $error = "Position not assigned!";
        }

    } else {
        $error = "Username or Password incorrect!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>AraiiNi | Login</title>

<style>
body {
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg,rgb(0, 0, 0),rgb(71, 78, 121),rgb(0, 0, 0));
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.login-box {
    background: rgb(255, 255, 255);
    padding: 40px;
    width: 380px;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.6);
    text-align: center;
    color: white;
}

.logo {
    width: 120px;
    margin-bottom: 15px;
}

.login-box h2 {
    margin-bottom: 25px;
    color: #455eff;
    letter-spacing: 2px;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border-radius: 8px;
    border: none;
    outline: none;
}

input:focus {
    box-shadow: 0 0 8px #455eff;
}

button {
    width: 100%;
    padding: 12px;
    background: #455eff;
    color: black;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background:rgb(90, 112, 255);
    transform: scale(1.05);
}

.error {
    color: #ff4d4d;
    margin-top: 10px;
}
</style>
</head>

<body>

<div class="login-box">

    <!-- ใส่โลโก้ -->
    <img src="pic/logo.jpg" class="logo">

    <h2>ARAIINI LOGIN</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">LOGIN</button>
    </form>

    <?php if(isset($error)) { ?>
        <div class="error"><?php echo $error; ?></div>
    <?php } ?>

</div>

</body>
</html>