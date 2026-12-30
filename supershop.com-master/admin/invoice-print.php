<?php

require_once "app/Http/Controllers/View.php";

$view = new View();

$contents = [
    ["include", "session"],
    ["content", "invoice-print"]
];

foreach ($contents as [$type, $file]) {
    $view->loadContent($type, $file);
}

?>
