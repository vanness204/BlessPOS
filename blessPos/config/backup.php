<?php

return [
    'path' => env('DB_BACKUP_PATH', storage_path('app/private/backups')),
    'mysql_dump_binary' => env('MYSQL_DUMP_BINARY', 'mysqldump'),
];
