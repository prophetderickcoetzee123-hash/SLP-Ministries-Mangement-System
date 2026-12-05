<?php
$f = __DIR__ . '/../assets/css/app.css';
$css = <<<'CSS'

/* Members directory — compact fit, no horizontal scroll */
.members-table { table-layout: auto; width: 100%; }
.members-table th, .members-table td { padding: 6px 8px !important; font-size: 12px; vertical-align: middle; }
.members-table thead th { font-size: 10.5px; padding: 7px 8px !important; white-space: nowrap; }
.members-table td strong { font-size: 12.5px; }
.members-table code { font-size: 10.5px; padding: 1px 5px; }
.members-table .member-thumb, .members-table .avatar.member-photo { width: 30px !important; height: 30px !important; font-size: 13px !important; }
.members-table select { max-width: 130px; padding: 3px 5px !important; font-size: 11.5px !important; }
.members-table td:nth-child(3) { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.members-table .btn-sm { padding: 4px 8px !important; font-size: 11px !important; }
.members-table .badge { font-size: 10px; padding: 2px 7px; }
@media(max-width:1100px){ .members-table td:nth-child(3), .members-table td:nth-child(8) { display:none; } }
CSS;
file_put_contents($f, file_get_contents($f) . $css);
echo "css appended\n";
