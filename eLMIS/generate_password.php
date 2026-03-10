<?php
echo "user hash:<br>";
echo password_hash('123456', PASSWORD_DEFAULT);
echo "<hr>";
echo "admin hash:<br>";
echo password_hash('admin123', PASSWORD_DEFAULT);