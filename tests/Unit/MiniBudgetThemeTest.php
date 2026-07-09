<?php

use App\Support\MiniBudgetTheme;
use Native\Mobile\Edge\Components\Navigation\BottomNav;
use Native\Mobile\Edge\Components\Navigation\TopBar;

test('unknown theme keys resolve to the default theme', function () {
    expect(MiniBudgetTheme::resolve('unknown'))
        ->toBe(MiniBudgetTheme::resolve(MiniBudgetTheme::DEFAULT));
});

test('the installed native top bar serializes theme colors', function () {
    $theme = MiniBudgetTheme::resolve('soft_recovery');

    $topBar = new TopBar(
        title: 'Dashboard',
        showNavigationIcon: false,
        backgroundColor: $theme['native']['top_bar_background'],
        textColor: $theme['native']['top_bar_text'],
        elevation: $theme['native']['top_bar_elevation'],
    );
    $serializer = new ReflectionMethod($topBar, 'toNativeProps');

    expect($serializer->invoke($topBar))->toMatchArray([
        'background_color' => '#ffead5',
        'text_color' => '#3b1d12',
        'elevation' => 0,
    ]);
});

test('the installed native bottom navigation serializes theme appearance', function () {
    $theme = MiniBudgetTheme::resolve('recovery_arcade');

    $bottomNav = new BottomNav(
        dark: $theme['native']['bottom_nav_dark'],
        activeColor: $theme['native']['bottom_nav_active'],
    );
    $serializer = new ReflectionMethod($bottomNav, 'toNativeProps');

    expect($serializer->invoke($bottomNav))->toMatchArray([
        'dark' => true,
        'active_color' => '#38bdf8',
    ]);
});
