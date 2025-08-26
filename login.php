<?php
session_start();
include("conexao.php");

$email = $_POST['email'];
$senha = $_POST['password'];

// Consulta para verificar se o e-mail e senha existem
$sql = "SELECT * FROM usuarios WHERE email = '$email' AND senha = '$senha'";
$result = mysqli_query($conexao, $sql);

if(mysqli_num_rows($result) == 1) {
    // Login correto — redireciona
    header("Location: tutorial.html"); 
    exit();
} else {
    // Login incorreto — exibe alerta e volta
    echo "<script>alert('E-mail ou senha incorretos!'); window.location.href='index.html';</script>";
}
?>

<?php
require_once 'vendor/autoload.php';

$client = new Google_Client();
$client->setClientId('SEU_CLIENT_ID');
$client->setClientSecret('SEU_CLIENT_SECRET');
$client->setRedirectUri('http://localhost/Pi/google-callback.php');
$client->addScope("email");
$client->addScope("profile");

$auth_url = $client->createAuthUrl();
header('Location: ' . filter_var($auth_url, FILTER_SANITIZE_URL));
