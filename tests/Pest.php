<?php

use Statamic\Contracts\Auth\User;
use Statamic\Facades;
use Tv2regionerne\StatamicPrivateApi\Tests\TestCase;

uses(TestCase::class)->in('*');

function makeUser()
{
    $user = Facades\User::make()
        ->email('test@test.com');

    $user->makeSuper();

    $user->save();

    return $user;
}

function makeUserWithPermissions(string ...$permissions): User
{
    $user = Facades\User::make()->email('reader@example.test');
    $user->save();

    if ($permissions) {
        $role = Facades\Role::make()->handle('api-test')->permissions($permissions);
        $role->save();
        $user->assignRole($role);
    }

    return $user;
}
