<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;            // (unused) would force users to verify their email
use App\Notifications\PasswordResetLink;                      // "reset your password" email (existing staff)
use App\Notifications\WelcomeInvitation;                      // "welcome, set your password" email (new staff)
use Database\Factories\UserFactory;                           // creates fake users for testing
use Filament\Facades\Filament;                                // builds Filament's reset-password link
use Filament\Models\Contracts\FilamentUser;                   // Filament's "who can enter the panel" promise
use Filament\Panel;                                           // the panel being entered (used in canAccessPanel)
use Illuminate\Database\Eloquent\Attributes\Fillable;         // lets us list the columns forms may save
use Illuminate\Database\Eloquent\Attributes\Hidden;           // lets us list the columns never shown/sent out
use Illuminate\Database\Eloquent\Factories\HasFactory;        // enables the test-user factory
use Illuminate\Foundation\Auth\User as Authenticatable;       // base class that makes this model able to log in
use Illuminate\Notifications\Notifiable;                      // lets the system send this user emails
use Illuminate\Support\Facades\DB;                            // NEW: to remove the person's logins from the sessions table
use Illuminate\Support\Facades\Password;                      // Laravel's password-link system (creates secure tokens)
use Illuminate\Support\Str;                                   // random strings ("remember me" code)
use Spatie\Permission\Traits\HasRoles;                        // gives users roles and permissions

// Columns forms are allowed to save (password_set_at and must_change_password are deliberately NOT here — only system code sets them)
#[Fillable(['name', 'email', 'password', 'phone', 'designation', 'department', 'is_active'])]
// Columns that are never shown or sent out (passwords and login tokens stay secret)
#[Hidden(['password', 'remember_token'])]
// A staff member who can log in, and who tells Filament who may enter the panel
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;                     // test users, email sending, roles & permissions

    // How some columns are converted when read from the database
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',               // stored date → real date
            'password' => 'hashed',                           // password is always saved scrambled
            'is_active' => 'boolean',                         // stored 1/0 → true/false
            'password_set_at' => 'datetime',                  // when they last chose their own password
            'must_change_password' => 'boolean',              // on a temporary password? 1/0 → true/false
        ];
    }

    // Runs automatically on every save — if the password changed, they chose it themselves, so record that
    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('password')) {
                $user->password_set_at = now();
                $user->must_change_password = false;
            }
        });
    }

    // Filament asks this before letting someone into the panel — only active staff may enter
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    // Never set a password → welcome email (60 min link); otherwise → reset email (30 min link)
    public function sendPasswordLink(): void
    {
        if ($this->password_set_at === null) {
            $token = Password::broker('invitations')->createToken($this);                                    // 60-minute invitation token
            $notification = new WelcomeInvitation($token);
            $notification->url = route('invitation.show', ['token' => $token, 'email' => $this->email]);    // our welcome page
        } else {
            $token = Password::broker('users')->createToken($this);                                          // 30-minute reset token
            $notification = new PasswordResetLink($token);
            $notification->url = Filament::getResetPasswordUrl($token, $this);                              // Filament's reset page
        }

        $this->notify($notification);                                                                        // queue the email for sending
    }

    // CHANGED: readable temporary password (e.g. Xk7m-Qp4r-Tz9w), force a change at next login, and return it so IT can see it once
    public function setTemporaryPassword(): string
    {
        $characters = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';                              // no look-alikes (0 O 1 l I)
        $group = fn () => collect(range(1, 4))->map(fn () => $characters[random_int(0, strlen($characters) - 1)])->implode('');
        $temporary = $group() . '-' . $group() . '-' . $group();                                           // 3 groups of 4

        $this->forceFill(['password' => $temporary, 'must_change_password' => true])        // forceFill = allowed to set non-fillable columns
            ->saveQuietly();                                                                // save WITHOUT the automatic rule (keeps must_change_password on)

        return $temporary;
    }

    // NEW: log this person out on every device — remove their logins and change their "remember me" code
    public function logOutEverywhere(): void
    {
        DB::table('sessions')->where('user_id', $this->id)->delete();                       // ends every current login

        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();              // "remember me" on any device stops working
    }
}