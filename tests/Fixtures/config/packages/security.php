<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Entity\Delegate;
use Sylament\Tests\Fixtures\Infrastructure\UserProvider;
use Sylament\Tests\Fixtures\Panels\AccountDesk\PendingAccountChecker;
use Sylament\Tests\Fixtures\Panels\SignInDesk\FreshSignInVoter;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Security\Core\User\InMemoryUser;

return static function (ContainerConfigurator $container): void {
    $container->extension('security', [
        'password_hashers' => [
            InMemoryUser::class => 'plaintext',
            Account::class => ['algorithm' => 'bcrypt', 'cost' => 4],
            Delegate::class => ['algorithm' => 'bcrypt', 'cost' => 4],
        ],
        'providers' => [
            'users' => ['id' => UserProvider::class],
            'accounts' => ['entity' => ['class' => Account::class, 'property' => 'email']],
            'desk_users' => [
                'memory' => [
                    'users' => [
                        'ada' => ['password' => 'secret', 'roles' => ['ROLE_ADMIN']],
                        'bob' => ['password' => 'secret', 'roles' => ['ROLE_USER']],
                    ],
                ],
            ],
        ],
        'firewalls' => [
            'signin_desk' => [
                'pattern' => '^/signin-desk',
                'lazy' => true,
                'provider' => 'desk_users',
                'form_login' => [
                    'login_path' => 'sylament.signin-desk.auth.login',
                    'check_path' => 'sylament.signin-desk.auth.login',
                    'enable_csrf' => true,
                ],
                'logout' => [
                    'path' => 'sylament.signin-desk.auth.logout',
                    'target' => 'sylament.signin-desk.auth.login',
                    'enable_csrf' => true,
                ],
                'remember_me' => [
                    'secret' => '%kernel.secret%',
                ],
            ],
            'exit_desk' => [
                'pattern' => '^/exit-desk',
                'lazy' => true,
                'provider' => 'desk_users',
                'logout' => [
                    'path' => 'sylament.exit-desk.sign-out',
                    'enable_csrf' => true,
                ],
            ],
            'account_desk' => [
                'pattern' => '^/(?:account|guests|verified|unruled|profiles)-desk',
                'lazy' => true,
                'provider' => 'accounts',
                'user_checker' => PendingAccountChecker::class,
                'form_login' => [
                    'login_path' => 'sylament.account-desk.auth.login',
                    'check_path' => 'sylament.account-desk.auth.login',
                    'default_target_path' => 'sylament.account-desk.home',
                    'enable_csrf' => true,
                ],
                'logout' => [
                    'path' => 'sylament.account-desk.auth.logout',
                    'target' => 'sylament.account-desk.auth.login',
                    'enable_csrf' => true,
                ],
                'remember_me' => [
                    'secret' => '%kernel.secret%',
                ],
            ],
            'main' => [
                'lazy' => true,
                'provider' => 'users',
            ],
        ],
        'access_control' => [
            ['path' => '^/signin-desk/login', 'roles' => 'PUBLIC_ACCESS'],
            // A lazy firewall runs access_control inside LazyFirewallContext, ahead of its logout listener, so a user the
            // desk's ROLE_ADMIN rule refuses signs out only through this rule, which opens the exact logout path alone.
            ['path' => '^/signin-desk/logout$', 'roles' => 'IS_AUTHENTICATED'],
            ['path' => '^/signin-desk/secure', 'roles' => 'IS_AUTHENTICATED_FULLY'],
            ['path' => '^/signin-desk/fresh', 'roles' => FreshSignInVoter::ATTRIBUTE],
            ['path' => '^/signin-desk', 'roles' => 'ROLE_ADMIN'],
            ['path' => '^/(?:account|guests|verified|profiles)-desk[^/]*/(?:login|register|password-reset)(?:/|$)', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/(?:account|guests|verified|profiles)-desk[^/]*/logout$', 'roles' => 'IS_AUTHENTICATED'],
            ['path' => '^/(?:account|guests|verified|profiles)-desk', 'roles' => 'ROLE_USER'],
            ['path' => '^/gated-desk/open', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/gated-desk/vault', 'roles' => 'ROLE_SUPER'],
            ['path' => '^/gated-desk', 'roles' => 'ROLE_ADMIN'],
        ],
    ]);
};
