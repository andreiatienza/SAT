<?php

$sdgFiles = ['sdg1', 'sdg2', 'sdg3', 'sdg4', 'sdg5', 'sdg6', 'sdg7', 'sdg8', 'sdg9', 'sdg10', 'sdg11', 'sdg12', 'sdg13', 'sdg14', 'sdg15', 'sdg16', 'sdg17'];

foreach ($sdgFiles as $file) {
    $filePath = __DIR__ . '/../components/forms/sdgs/' . $file . '.php';
    include $filePath;
}