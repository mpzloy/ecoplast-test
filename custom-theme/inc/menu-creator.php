<?php

add_action('after_setup_theme', function () {
    register_nav_menus([
        'header_menu' => 'Header menu',
        'footer_menu' => 'Footer menu'
    ]);
});

add_filter('nav_menu_item_id', function ($id, $item, $args, $depth) {
  return '';
}, 10, 4);

add_filter('nav_menu_css_class', function ($classes, $item, $args, $depth) {

  if ($args->theme_location === 'header_menu' || $args->theme_location === 'footer_menu') {
    $classes = ['nav-item'];
  }
  if (in_array('menu-item-has-children', $item->classes)) {
    $classes['classes'] = 'nav-item-has-children';
  }

  return $classes;
}, 10, 4);

add_filter('nav_menu_link_attributes', function ($attrs, $item, $args, $depth) {
  if ($args->theme_location === 'header_menu' || $args->theme_location === 'footer_menu') {
    if (!isset($attrs['class'])) {
      $attrs['class'] = '';
    }

    $attrs['class'] .= ' nav-link';

    if ($attrs['aria-current'] === 'page') {
      $attrs['class'] .= ' active-link';
    }

    $attrs['class'] = trim($attrs['class']);
  }

  return $attrs;
}, 10, 4);