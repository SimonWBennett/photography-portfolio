<?php

use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->actingAsAdmin();
    $this->first = MenuItem::factory()->create(['text' => 'Alpha', 'position' => 1]);
    $this->second = MenuItem::factory()->create(['text' => 'Bravo', 'position' => 2]);
    MenuItem::factory()->create(['text' => 'Charlie', 'parent_id' => $this->first->id]);
});

it('expands children and keeps the keyboard handle focused through a reorder', function () {
    $expand = '[aria-label="Children of Alpha"]';
    $handle = '[aria-label="Reorder Alpha"]';
    visit('/admin/navigation')->click($expand)->assertVisible('[aria-label="Reorder Charlie"]')
        ->click($expand)->assertAttribute($expand, 'aria-expanded', 'false')
        ->click($expand)->keys($handle, 'ArrowDown')
        ->assertScript('document.querySelector("tbody button").ariaLabel', 'Reorder Bravo')
        ->assertFocused($handle)->assertVisible('[aria-label="Reorder Charlie"]')
        ->assertAttribute($handle, 'draggable', 'true');
    expect($this->first->fresh()->position)->toBe(2);
});

it('recovers when a competing edit invalidates the optimistic order', function () {
    $page = visit('/admin/navigation')->assertSee('Alpha');
    MenuItem::factory()->create(['text' => 'Delta', 'position' => 3]);
    $page->keys('[aria-label="Reorder Alpha"]', 'ArrowDown')->assertSee('Delta')
        ->assertScript('document.querySelector("tbody button").ariaLabel', 'Reorder Alpha');
    expect($this->first->fresh()->position)->toBe(1);
});

it('drags parent rows without changing child membership', function () {
    $page = visit('/admin/navigation')->click('[aria-label="Children of Alpha"]');
    $browser = $page->page();
    // Move above the midpoint, which is the boundary between the two drop positions.
    $browser->locator('[aria-label="Reorder Bravo"]')->dragTo(
        $browser->locator('[aria-label="Reorder Alpha"]'),
        ['targetPosition' => ['x' => 5, 'y' => 2]]
    );
    $page->assertScript('document.querySelector("tbody button").ariaLabel', 'Reorder Bravo')
        ->assertAttribute('[aria-label="Reorder Alpha"]', 'draggable', 'true');
    expect($this->second->fresh()->position)->toBe(1);
    expect(MenuItem::whereText('Charlie')->sole()->parent_id)->toBe($this->first->id);
});

it('creates edits and deletes a menu row', function () {
    visit('/admin/navigation')->click('section:has(table) > button')
        ->type('[aria-label="Text"]', 'Gallery')->type('[aria-label="Href"]', '/gallery')->click('Save')
        ->assertSee('Gallery')->click('[aria-label="Active status for Gallery"]')
        ->assertAttribute('[aria-label="Active status for Gallery"]', 'aria-checked', 'false')
        ->click('tr:has-text("Gallery") button:text-is("Edit")')
        ->type('[aria-label="Text"]', 'Portfolio')->click('Save')
        ->assertSee('Portfolio')->click('tr:has-text("Portfolio") button:text-is("Delete")')
        ->click('Confirm deletion')->assertMissing('[aria-label="Reorder Portfolio"]');
    expect(MenuItem::whereHref('/gallery')->exists())->toBeFalse();
});

it('does not move a child into a different sibling group', function () {
    $page = visit('/admin/navigation')->click('[aria-label="Children of Alpha"]');
    $page->drag('[aria-label="Reorder Charlie"]', '[aria-label="Reorder Bravo"]')
        ->assertVisible('[aria-label="Reorder Charlie"]')
        ->assertScript('document.querySelector("tbody button").ariaLabel', 'Reorder Alpha');
    expect(MenuItem::whereText('Charlie')->sole()->parent_id)->toBe($this->first->id);
});

it('restores the status control when a menu change is rejected', function () {
    MenuItem::updating(fn () => throw ValidationException::withMessages(['is_active' => 'Status rejected.']));
    $control = '[aria-label="Active status for Alpha"]';

    visit('/admin/navigation')->click($control)->assertSee('Could not update menu item status.')
        ->assertAttribute($control, 'aria-checked', 'true')->assertEnabled($control)->assertNoJavaScriptErrors();

    expect($this->first->fresh()->is_active)->toBeTrue();
});

it('retains a menu and its children when deletion is rejected', function () {
    MenuItem::deleting(fn () => throw ValidationException::withMessages(['item' => 'Delete rejected.']));

    visit('/admin/navigation')->click('tr:has-text("Alpha") button:text-is("Delete")')
        ->click('Confirm deletion')->assertSee('Could not delete the menu item.')
        ->assertVisible('[aria-label="Reorder Alpha"]')->assertNoJavaScriptErrors();

    $this->assertModelExists($this->first);
    $this->assertDatabaseHas('menu_items', ['text' => 'Charlie', 'parent_id' => $this->first->id]);
});

it('keeps the page link selected when the selector results change', function () {
    config(['collection-limits.navigation_options' => 1]);
    $matching = Page::factory()->create(['title' => 'Alternate page']);
    $linked = Page::factory()->create(['title' => 'Current linked page']);
    $this->first->update(['href' => null, 'page_id' => $linked->id]);
    $row = 'tr:has([aria-label="Reorder Alpha"])';
    $select = $row.' select[aria-label="Link target"]';

    visit('/admin/navigation')->click($row.' button:text-is("Edit")')
        ->assertValue($select, (string) $linked->id)
        ->select($select, (string) $matching->id)
        ->type('[aria-label="Search page link targets"]', 'Current linked')
        ->assertPresent($select.' option[value="'.$linked->id.'"]')
        ->assertValue($select, (string) $matching->id)
        ->click($row.' button:text-is("Save")')->assertSee('/'.$matching->slug)
        ->assertNoJavaScriptErrors();
    expect($this->first->fresh()->page_id)->toBe($matching->id);
});
