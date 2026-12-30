<?php

require_once "app/Http/Controllers/View.php";

$view = new View();

$sections = [
    ["include", "session"],
    ["include", "top"],
    ["content", "edit-product"],
    ["include", "tail"]
];

foreach ($sections as [$type, $name]) {
    $view->loadContent($type, $name);
}
