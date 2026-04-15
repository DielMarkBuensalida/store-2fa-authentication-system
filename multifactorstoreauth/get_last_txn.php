<?php
session_start();
echo $_SESSION['last_txn'] ?? '';