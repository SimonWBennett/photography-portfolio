<?php

use App\Models\MenuItem;
use App\Models\Page;

it('writes and edits a standalone page without a summary and confirms deletion', function () {
    $this->actingAsAdmin();
    visit(route('admin.pages.index', absolute: false))
        ->click('Create Page')->assertMissing('#summary')
        ->type('#title', 'Licensing')
        ->typeSlowly('#body [contenteditable="true"]', '**Terms**', 15)
        ->click('#draft')->click('Save draft')->assertSee('Draft')
        ->click('Licensing')->assertVisible('#body strong')
        ->type('#title', 'Image licensing')->click('#draft')
        ->fill('#published_at', '2020-01-10T09:30')->click('Save changes')
        ->assertSee('Image licensing')->assertNoJavaScriptErrors();

    visit('/licensing')->assertSee('Image licensing')->assertVisible('.markdown-body strong')->assertNoJavaScriptErrors();
    visit('/admin/pages')->click('Delete')->assertSee('Delete page?')
        ->click('Confirm deletion')->assertSee('No pages yet.')->assertNoJavaScriptErrors();
    $this->assertSoftDeleted(Page::class, ['slug' => 'licensing']);
});

it('selects a page target from the navigation editor', function () {
    $this->actingAsAdmin();
    MenuItem::factory()->create();
    $page = Page::factory()->create(['slug' => 'copyright']);
    visit('/admin/navigation')->click('section:has(table) > button')
        ->type('[aria-label="Text"]', 'Rights')->select('[aria-label="Link target"]', (string) $page->id)
        ->click('Save')->assertSee('/copyright (Draft)')->assertNoJavaScriptErrors();
    $this->assertDatabaseHas(MenuItem::class, ['text' => 'Rights', 'page_id' => $page->id, 'href' => null]);
});
