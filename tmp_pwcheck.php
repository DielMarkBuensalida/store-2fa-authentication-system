<?php
$hashes = [
    'admin' => '$2y$10$7pCEhaIgzQ3BGZtKDfzhuebeNgiu3Fx8FbtwsaoyXZ8XaIghxKV8S',
    'staff' => '$2y$10$4KFastxY2e9.U.jzK6pc9.OJr9wPD6iNeVmfF8lNlQE3FAGUUO1Ou',
    'juan' => '$2y$10$7KNwAG5gFqXGX.qGewObTOerUyFmGKU3vTfXloLu/Wv7ziTy8iXxK',
    'Dell' => '$2y$10$dWy.tU0Jx5XacEHB.2Ix6enMjqRLXBkXjBTJL7DTteaWj78DXr7Si'
];
$tests = ['admin','staff','juan','Dell','password','123456','12345678','qwerty','letmein','welcome','admin123','staff123','juan123','dell123','000000','111111','abc123','pass123','1234','12345','login','root','pass','user','system','123456789','password1','admin@123','staff@123','password123'];
foreach ($hashes as $user => $h) {
    foreach ($tests as $pw) {
        if (password_verify($pw, $h)) {
            echo "$user -> $pw\n";
            break;
        }
    }
}
?><?php
$hashes = [
    'admin' => '$2y$10$7pCEhaIgzQ3BGZtKDfzhuebeNgiu3Fx8FbtwsaoyXZ8XaIghxKV8S',
    'staff' => '$2y$10$4KFastxY2e9.U.jzK6pc9.OJr9wPD6iNeVmfF8lNlQE3FAGUUO1Ou',
    'juan' => '$2y$10$7KNwAG5gFqXGX.qGewObTOerUyFmGKU3vTfXloLu/Wv7ziTy8iXxK',
    'Dell' => '$2y$10$dWy.tU0Jx5XacEHB.2Ix6enMjqRLXBkXjBTJL7DTteaWj78DXr7Si'
];
$tests = ['admin','staff','juan','Dell','password','123456','12345678','qwerty','letmein','welcome','admin123','staff123','juan123','dell123','000000','111111','abc123','pass123','1234','12345','login','root','pass','user','system','123456789','password1','admin@123','staff@123','password123'];
foreach ($hashes as $user => $h) {
    foreach ($tests as $pw) {
        if (password_verify($pw, $h)) {
            echo "$user -> $pw\n";
            break;
        }
    }
}
?>
