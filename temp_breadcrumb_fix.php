<?php
$breadcrumb = [
    'title' => 'Product Catalog',
    'items' => [['label' => 'Products']],
    'buttons' => [
        [
            'label' => 'Add Product',
            'icon' => 'bi bi-plus-lg',
            'onclick' => 'addProduct()',
            'class' => 'btn-action btn-primary-action'
        ]
    ]
];
include __DIR__ . '/../../components/breadcrumb.php';

// Remove the older product-page-header styles and div which was likely at the top.
// I'll use replace_file_content for precision in a moment, but since I previously messed it up, 
// I want to make sure the start of the file is clean.
?>