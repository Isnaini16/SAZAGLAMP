<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

render_header($page, $pageTitle);
require __DIR__ . '/views/' . $view;
render_footer($page, $today);
