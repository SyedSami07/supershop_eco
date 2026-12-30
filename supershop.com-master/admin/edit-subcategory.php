<?php

require_once "app/Http/Controllers/View.php";

$view = new View();

$contents = [
    ["include", "session"],
    ["include", "top"],
    ["content", "edit-subcategory"],
    ["include", "tail"]
];

foreach ($contents as [$type, $file]) {
    $view->loadContent($type, $file);
}

?>
