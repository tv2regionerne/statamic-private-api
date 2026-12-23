<?php

use Illuminate\Support\Facades\Event;
use Statamic\Facades;
use Statamic\Support\Arr;

it('returns 403 for the global set list without permissions', function () {
    $this->actingAs(makeUserWithPermissions())
        ->getJson(route('private.globals.index'))->assertForbidden();
});

it('returns 403 for a global set without permissions and leaves it intact', function () {
    Facades\GlobalSet::make('footer')->save();
    $this->actingAs(makeUserWithPermissions());

    $this->getJson(route('private.globals.show', ['footer']))->assertForbidden();
    $this->deleteJson(route('private.globals.destroy', ['footer']))->assertForbidden();
    expect(Facades\GlobalSet::find('footer'))->not->toBeNull();
});

it('returns 403 when a variable editor tries to delete the set', function () {
    Facades\GlobalSet::make('footer')->save();

    $this->actingAs(makeUserWithPermissions('edit footer globals'))
        ->deleteJson(route('private.globals.destroy', ['footer']))->assertForbidden();
});

it('allows a globals administrator to delete a set', function () {
    Facades\GlobalSet::make('footer')->save();

    $this->actingAs(makeUserWithPermissions('configure globals'))
        ->deleteJson(route('private.globals.destroy', ['footer']))->assertNoContent();
});

it('gets globals', function () {
    $global1 = tap(Facades\GlobalSet::make('test'))->save();
    $global2 = tap(Facades\GlobalSet::make('blog'))->save();
    $global3 = tap(Facades\GlobalSet::make('pages'))->save();

    $this->actingAs(makeUser());

    $response = $this->get(route('private.globals.index'));

    $response->assertOk();

    $json = $response->json();

    $this->assertCount(3, $json['data']);

    $this->assertSame('test|blog|pages', collect($json['data'])->pluck('handle')->join('|'));

    $response = $this->get(route('private.globals.index', ['limit' => 2]));
    $json = $response->json();

    $this->assertCount(2, $json['data']);
});

it('respects global restrictions', function () {
    app('config')->set('private-api.resources.globals', ['none' => true]);

    $form = tap(Facades\GlobalSet::make('test'))->save();

    $this->actingAs(makeUser());

    $this->get(route('private.globals.show', ['globalset' => 'test']))
        ->assertNotFound();

    app('config')->set('private-api.resources.globals', ['test' => true]);

    $this->get(route('private.globals.show', ['globalset' => 'test']))
        ->assertOk();
});

it('updates a global', function () {
    $global = tap(Facades\GlobalSet::make('test')->title('Test'))->save();

    $this->actingAs(makeUser());

    $this->assertSame('Test', $global->title());

    $response = $this->patch(route('private.globals.update', ['globalset' => $global->handle()]), [
        'title' => 'new title',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertSame('new title', Arr::get($json, 'data.title'));
    $this->assertSame('new title', Facades\GlobalSet::find('test')->title());
});

it('deletes a global', function () {
    $global = tap(Facades\GlobalSet::make('test'))->save();

    $this->actingAs(makeUser());

    $this->assertCount(1, Facades\GlobalSet::all());

    $response = $this->delete(route('private.globals.destroy', ['globalset' => $global->handle()]));

    $response->assertStatus(204);

    $this->assertCount(0, Facades\GlobalSet::all());
});

it('creates a global', function () {
    Event::fake();

    $this->actingAs(makeUser());

    $this->assertCount(0, Facades\GlobalSet::all());

    $response = $this->post(route('private.globals.store'), [
        'handle' => 'test',
        'title' => 'test',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertSame('test', Arr::get($json, 'data.title'));
    $this->assertSame('test', Facades\GlobalSet::all()->first()->title());
});

it('returns validation errors when creating a global', function () {
    Facades\GlobalSet::all()->each->delete();

    Event::fake();

    $this->actingAs(makeUser());

    $this->assertCount(0, Facades\GlobalSet::all());

    $response = $this->post(route('private.globals.store'), [
        'something' => 'test',
    ]);

    $response->assertStatus(422);
    $response->assertSee('The title field is required');
});
