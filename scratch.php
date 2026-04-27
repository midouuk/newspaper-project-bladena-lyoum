<?php
require 'includes/functions.php';
$html = '<img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=" alt="test">';
echo "HTML: " . cleanHTML($html) . "\n";
