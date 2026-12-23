<?php

use Statamic\Facades;
use Statamic\Support\Arr;

it('returns 403 for navigation trees without permissions', function () {
    $site = Facades\Site::default()->handle();
    $nav = tap(Facades\Nav::make('menu'))->save();
    $nav->makeTree($site)->save();
    $this->actingAs(makeUserWithPermissions());

    $this->getJson(route('private.navs.trees.show', ['menu', 'site' => $site]))->assertForbidden();
    $this->patchJson(route('private.navs.trees.update', ['menu']), ['site' => $site])->assertForbidden();
});

it('limits navigation edits to the permitted menu', function () {
    $site = Facades\Site::default()->handle();
    foreach (['menu', 'footer'] as $handle) {
        $nav = tap(Facades\Nav::make($handle))->save();
        $nav->makeTree($site)->save();
    }
    $this->actingAs(makeUserWithPermissions('edit menu nav', 'view footer nav'));

    $this->patchJson(route('private.navs.trees.update', ['menu']), ['site' => $site])->assertOk();
    $this->patchJson(route('private.navs.trees.update', ['footer']), ['site' => $site])->assertForbidden();
});

it('doesnt get a tree from a missing nav', function () {
    $this->actingAs(makeUser());

    $this->get(route('private.navs.trees.show', ['nav' => 'not-found']))
        ->assertNotFound();
});

it('respects nav restrictions', function () {
    app('config')->set('private-api.resources.navs', ['none' => true]);

    $nav = tap(Facades\Nav::make('test'))->save();
    $tree = tap($nav->makeTree('en'))->save();

    $this->actingAs(makeUser());

    $this->get(route('private.navs.trees.show', ['nav' => 'test']))
        ->assertNotFound();

    app('config')->set('private-api.resources.navs', ['test' => true]);

    $this->get(route('private.navs.trees.show', ['nav' => 'test']))
        ->assertOk();
});

it('gets a tree', function () {
    $nav = tap(Facades\Nav::make('test'))->save();
    $tree = tap($nav->makeTree('en'))->save();

    $this->actingAs(makeUser());

    $response = $this->get(route('private.navs.trees.show', ['nav' => $nav->handle()]));

    $response->assertOk();
    $this->assertSame($response->getContent(), '{"pages":[]}');
});

it('updates a tree', function () {
    $nav = tap(Facades\Nav::make('test'))->save();
    $tree = tap($nav->makeTree('en'))->save();

    $this->actingAs(makeUser());

    $response = $this->patch(route('private.navs.trees.update', ['nav' => $nav->handle()]), [
        'pages' => [
            ['id' => 'test2', 'url' => '/', 'children' => []],
            ['id' => 'test1', 'url' => '/test', 'children' => []],
        ],
        'site' => 'en',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertCount(2, Arr::get($json, 'pages'));
    $this->assertSame('test2', Arr::get($json, 'pages.0.id'));
});
