# Project-only MariaDB on port 3307. Does not touch XAMPP's own databases.
# Stop it with Ctrl+C in this window.
& "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="$env:LOCALAPPDATA\sisiliyana-db\my.ini" --bind-address=127.0.0.1 --console
