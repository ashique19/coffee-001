<?php

use App\Models\StaffUser;
use App\Notifications\StaffResetPasswordNotification;
use Database\Seeders\DemoFancyCoffeeSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('forgot-password and reset-password work end-to-end with Asia/Riyadh timezone and mixed-case email', function (): void {
    $this->withoutVite();
    (new DemoFancyCoffeeSeeder)->run();
    Notification::fake();

    $owner = StaffUser::query()->where('email', 'owner@fancy-coffee.test')->firstOrFail();

    $this->get(route('admin.password.request'))
        ->assertOk();

    // Request reset using uppercase email
    $this->post(route('admin.password.email'), ['email' => strtoupper($owner->email)])
        ->assertRedirect()
        ->assertSessionHas('status');

    $capturedToken = null;
    Notification::assertSentTo($owner, StaffResetPasswordNotification::class, function (StaffResetPasswordNotification $notification) use (&$capturedToken) {
        $capturedToken = $notification->token;

        return true;
    });

    expect($capturedToken)->not->toBeNull();

    // Reset page renders with locked readonly email
    $this->get(route('admin.password.reset', ['token' => $capturedToken, 'email' => $owner->email]))
        ->assertOk()
        ->assertSee('readonly', false);

    // Submit new password immediately
    $this->post(route('admin.password.update'), [
        'token' => $capturedToken,
        'email' => $owner->email,
        'password' => 'NewPass!2026',
        'password_confirmation' => 'NewPass!2026',
    ])
        ->assertRedirect(route('admin.login'))
        ->assertSessionHas('status');

    expect(Hash::check('NewPass!2026', $owner->fresh()->password))->toBeTrue();
});
