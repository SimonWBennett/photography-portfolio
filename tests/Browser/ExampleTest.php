<?php

it('loads the home page without JavaScript errors', function () {
    $page = visit('/');

    $page
        ->assertPathIs('/')
        ->assertNoJavaScriptErrors();
});
