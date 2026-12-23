<?php

use Statamic\Facades;
use Statamic\Support\Arr;

it('returns 403 for global variables without permissions', function () {
    $site = Facades\Site::default()->handle();
    $global = Facades\GlobalSet::make('footer');
    $global->addLocalization($global->makeLocalization($site))->save();
    $this->actingAs(makeUserWithPermissions());

    $this->getJson(route('private.globals.variables.show', ['footer', $site]))->assertForbidden();
    $this->patchJson(route('private.globals.variables.update', ['footer', $site]))->assertForbidden();
});

it('allows editing values with permission for the global set', function () {
    $site = Facades\Site::default()->handle();
    $global = Facades\GlobalSet::make('footer');
    $global->addLocalization($global->makeLocalization($site)->data(['copyright' => 'Before']))->save();

    $this->actingAs(makeUserWithPermissions('edit footer globals'))
        ->patchJson(route('private.globals.variables.update', ['footer', $site]), ['copyright' => 'After'])
        ->assertOk()->assertJsonPath('data.copyright', 'After');
});

it('gets variables', function () {
    Facades\Site::setConfig(['sites' => [
        'en' => ['url' => 'http://domain.com/', 'locale' => 'en'],
    ]]);

    $global1 = tap(Facades\GlobalSet::make('test'))->save();
    $vars = $global1->makeLocalization('en');
    $global1->addLocalization($vars);
    $global1->save();

    $this->actingAs(makeUser());

    $response = $this->getJson(route('private.globals.variables.show', ['globalset' => $global1->handle(), 'site' => 'en']));
    $response->assertOk();

    $json = $response->json();

    $this->assertSame('test', $json['handle']);
});

it('updates a variable', function () {
    $this->actingAs(makeUser());

    Facades\Site::setConfig(['sites' => [
        'en' => ['url' => 'http://domain.com/', 'locale' => 'en'],
    ]]);

    $global1 = tap(Facades\GlobalSet::make('test'))->save();
    $vars = $global1->makeLocalization('en');
    $vars->data(['test' => 'yes']);
    $global1->addLocalization($vars);
    $global1->save();

    $response = $this->patch(route('private.globals.variables.update', ['globalset' => $global1->handle(), 'site' => 'en']), [
        'test' => 'no',
    ]);

    $response->assertOk();

    $json = $response->json();

    $this->assertSame('no', Arr::get($json, 'data.test'));
});
