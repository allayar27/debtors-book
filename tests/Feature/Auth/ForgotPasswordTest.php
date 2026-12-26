<?php

namespace Tests\Feature\Auth;

use App\Mail\ForgotPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_mailed_password_is_hashed_and_allows_login(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $newPassword = null;

        $this->post(route('forgot_process'), ['email' => $user->email])->assertRedirect(route('forgot'));
        Mail::assertSent(ForgotPassword::class, function ($mail) use ($user, &$newPassword) {
            $newPassword = $mail->build()->viewData['password'];
            return $mail->hasTo($user->email);
        });

        $this->assertNotNull($newPassword);
        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->post(route('login'), ['email' => $user->email, 'password' => $newPassword])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_email_gets_the_same_response_without_sending_mail(): void
    {
        Mail::fake();
        $known = User::factory()->create();

        $knownResponse = $this->post(route('forgot_process'), ['email' => $known->email]);
        $unknownResponse = $this->post(route('forgot_process'), ['email' => 'missing@example.test']);

        $this->assertSame($knownResponse->headers->get('Location'), $unknownResponse->headers->get('Location'));
        $this->assertSame($knownResponse->getSession()->get('success'), $unknownResponse->getSession()->get('success'));
        Mail::assertSent(ForgotPassword::class, 1);
    }
}
