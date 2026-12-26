<?php

namespace Tests\Feature\Blade;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;   
    public function test_auth_user_can_view_home_page()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Моя книга');
    }

    public function test_account_actions_are_in_the_navbar_dropdown(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));
        $response->assertOk();

        $document = new \DOMDocument();
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $sidebar = '//aside[contains(@class, "main-sidebar")]';
        $navbar = '//nav[contains(@class, "main-header")]';
        $menu = $navbar . '//*[@aria-labelledby="navbarDropdown"]';

        $this->assertSame(0, $xpath->query($sidebar . '//*[@href="' . route('user.profile') . '" or @action="' . route('logout') . '"]')->length);
        $this->assertSame(1, $xpath->query($menu . '/a[@href="' . route('user.profile') . '" and normalize-space()="Профиль"]')->length);
        $logout = $menu . '/form[last()][@method="POST" and @action="' . route('logout') . '"]';
        $this->assertSame(1, $xpath->query($logout . '/input[@name="_token" and @value!=""]')->length);
        $this->assertSame(1, $xpath->query($logout . '/button[@type="submit" and normalize-space()="Выйти"]')->length);
        $this->assertSame(0, $xpath->query($menu . '//*[normalize-space()="Изменить пароль"]')->length);
        $this->assertSame(0, $xpath->query($navbar . '//button[@form and @type="submit"]')->length);
    }
}
