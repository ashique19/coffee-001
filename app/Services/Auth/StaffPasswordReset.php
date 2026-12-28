<?php

namespace App\Services\Auth;

use App\Models\BusinessSetting;
use App\Models\StaffUser;
use App\Notifications\StaffResetPasswordNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffPasswordReset
{
  public function tokenStorageKey(string $email): string
  {
    return 'staff:'.mb_strtolower(trim($email));
  }

  public function sendResetLink(BusinessSetting $business, string $email): bool
  {
    $normalizedEmail = mb_strtolower(trim($email));
    $user = StaffUser::query()
      ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
      ->first();

    if ($user === null || ! $user->is_active) {
      return true;
    }

    $token = Str::random(64);
    $key = $this->tokenStorageKey($user->email);

    DB::table($this->table())->updateOrInsert(
      ['email' => $key],
      [
        'token' => Hash::make($token),
        'created_at' => Carbon::now('UTC')->toDateTimeString(),
      ],
    );

    $user->notify(new StaffResetPasswordNotification($business, $token));

    return true;
  }

  public function resetPassword(BusinessSetting $business, string $email, string $token, string $password): bool
  {
    if (! $this->tokenIsValid($email, $token)) {
      return false;
    }

    $normalizedEmail = mb_strtolower(trim($email));
    $user = StaffUser::query()
      ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
      ->first();

    if ($user === null || ! $user->is_active) {
      return false;
    }

    $user->forceFill(['password' => $password])->save();

    DB::table($this->table())->where('email', $this->tokenStorageKey($email))->delete();

    return true;
  }

  public function tokenIsValid(string $email, string $token): bool
  {
    $record = DB::table($this->table())
      ->where('email', $this->tokenStorageKey($email))
      ->first();

    if ($record === null) {
      return false;
    }

    if (! Hash::check($token, $record->token)) {
      return false;
    }

    $created = Carbon::parse($record->created_at, 'UTC');
    $expiry = (int) config('auth.passwords.tenant_users.expire', 60);

    return $created->copy()->addMinutes($expiry)->isAfter(Carbon::now('UTC'));
  }

  protected function table(): string
  {
    return (string) config('auth.passwords.tenant_users.table', 'password_reset_tokens');
  }
}
