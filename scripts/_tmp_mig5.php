<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries', 'root', '');
$p->exec("ALTER TABLE visitors ADD COLUMN IF NOT EXISTS surname VARCHAR(160) NULL AFTER name");
echo "done\n";
