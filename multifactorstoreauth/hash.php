<?php
$defaultPassword = password_hash("Admin@123", PASSWORD_DEFAULT);

echo $defaultPassword; // Run once to get the hash
