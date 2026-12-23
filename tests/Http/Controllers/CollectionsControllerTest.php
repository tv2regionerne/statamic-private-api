<?php

use Illuminate\Support\Facades\Event;
use Statamic\Facades;
use Statamic\Support\Arr;

it('returns 403 for the collection list without permissions', function () {
    $this->actingAs(makeUserWithPermissions())
        ->getJson(route('private.collections.index'))->assertForbidden();
});

it('only paginates collections the user can view', function () {
    Facades\Collection::make('hidden')->save();
    Facades\Collection::make('news')->save();

    $this->actingAs(makeUserWithPermissions('view news entries'))
        ->getJson(route('private.collections.index', ['limit' => 1]))
        ->assertOk()->assertJsonPath('data.0.handle', 'news')->assertJsonPath('meta.total', 1);
});

it('gets collections', function () {
    $collection1 = tap(Facades\Collection::make('test'))->save();
    $collection2 = tap(Facades\Collection::make('blog'))->save();
    $collection3 = tap(Facades\Collection::make('pages'))->save();

    $this->actingAs(makeUser());

    $response = $this->get(route('private.collections.index'));

    $response->assertOk();

    $json = $response->json();

    $this->assertCount(3, $json['data']);

    $this->assertSame('test|blog|pages', collect($json['data'])->pluck('handle')->join('|'));

    $response = $this->get(route('private.collections.index', ['limit' => 2]));
    $json = $response->json();

    $this->assertCount(2, $json['data']);
});

it('respects collection restrictions', function () {
    app('config')->set('private-api.resources.collections', ['none' => true]);

    $collection = tap(Facades\Collection::make('test'))->save();

    $this->actingAs(makeUser());

    $this->get(route('private.collections.show', ['collection' => 'test']))
        ->assertNotFound();

    app('config')->set('private-api.resources.collections', ['test' => true]);

    $this->get(route('private.collections.show', ['collection' => 'test']))
        ->assertOk();
});

it('gets updates a collection', function () {
    $collection = tap(Facades\Collection::make('test')->title('Test'))->save();

    $this->actingAs(makeUser());

    $this->assertSame('Test', $collection->title());

    $response = $this->patch(route('private.collections.update', ['collection' => $collection->handle()]), [
        'title' => 'new title',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertSame('new title', Arr::get($json, 'data.title'));
    $this->assertSame('new title', $collection->title());
});

it('gets deletes a collection', function () {
    $collection = tap(Facades\Collection::make('test'))->save();

    $this->actingAs(makeUser());

    $this->assertCount(1, Facades\Collection::all());

    $response = $this->delete(route('private.collections.destroy', ['collection' => $collection->handle()]));

    $response->assertOk();

    $this->assertCount(0, Facades\Collection::all());
});

it('creates a collection', function () {
    Event::fake();

    $this->actingAs(makeUser());

    $this->assertCount(0, Facades\Collection::all());

    $response = $this->post(route('private.collections.store'), [
        'handle' => 'test',
        'title' => 'test',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertSame('test', Arr::get($json, 'data.title'));
    $this->assertSame('test', Facades\Collection::all()->first()->title());
});

it('returns validation errors when creating a collection', function () {
    Event::fake();

    $this->actingAs(makeUser());

    $this->assertCount(0, Facades\Collection::all());

    $response = $this->post(route('private.collections.store'), [
        'something' => 'test',
    ]);

    $response->assertStatus(422);
    $response->assertSee('The title field is required');
});
