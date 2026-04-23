<?php
require_once('wp-load.php');

$username = 'novo_admin';
$password = 'SenhaForte123!';
$email = 'seu-email@exemplo.com';

$user_id = wp_create_user($username, $password, $email);

if (is_wp_error($user_id)) {
    echo 'Erro: ' . $user_id->get_error_message();
} else {
    $user = new WP_User($user_id);
    $user->set_role('administrator');
    echo 'Usuário admin criado com sucesso!<br>';
    echo 'Usuário: ' . $username . '<br>';
    echo 'Senha: ' . $password;
}
?>