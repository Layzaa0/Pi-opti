<?php
require_once 'vendor/autoload.php'; // Certifique-se de que o autoload do Composer está aqui

session_start();

$client = new Google_Client();
$client->setClientId('838150750247-gisp7oib7e0i6249aneboqe21rgj2frt.apps.googleusercontent.com');         // coloque seu client ID aqui
$client->setClientSecret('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'); // coloque sua chave secreta aqui
$client->setRedirectUri('http://localhost/Pi/google-callback.php'); // sua URL de callback
$client->addScope('email');
$client->addScope('profile');

if (!isset($_GET['code'])) {
    // Se não recebeu código, gera URL para login no Google e redireciona o usuário
    $authUrl = $client->createAuthUrl();
    header('Location: ' . filter_var($authUrl, FILTER_SANITIZE_URL));
    exit();
} else {
    // Recebe o código de autorização do Google e troca pelo token
    $client->authenticate($_GET['code']);
    $token = $client->getAccessToken();
    $client->setAccessToken($token);

    // Pega informações do perfil do usuário
    $oauth2 = new Google_Service_Oauth2($client);
    $userInfo = $oauth2->userinfo->get();

    // Salva informações na sessão, ou pode salvar no banco
    $_SESSION['user_id'] = $userInfo->id;
    $_SESSION['user_email'] = $userInfo->email;
    $_SESSION['user_name'] = $userInfo->name;

    // Redireciona para página logada, ou home
    header('Location: index.php');
    exit();
}
?>
