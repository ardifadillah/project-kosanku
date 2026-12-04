<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Kebijakan password minimal: 12 karakter.
        // Dipakai oleh validasi yang memanggil Password::defaults()
        // (reset password & pembuatan akun penghuni).
        PasswordRule::defaults(fn () => PasswordRule::min(12));

        // Email reset password dalam Bahasa Indonesia.
        ResetPassword::toMailUsing(function (mixed $notifiable, string $token): MailMessage {
            $menit = config('auth.passwords.users.expire', 15);
            $menit = is_numeric($menit) ? (int) $menit : 15;

            $user = $notifiable instanceof User ? $notifiable : null;

            $url = route('password.reset', [
                'token' => $token,
                'email' => $user?->getEmailForPasswordReset() ?? '',
            ]);

            return (new MailMessage)
                ->subject('Reset Password Akun Kosanku')
                ->greeting('Halo, '.($user !== null ? $user->name : 'Pengguna').'!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Kosanku Anda.')
                ->action('Atur Ulang Password', $url)
                ->line('Link ini berlaku selama '.$menit.' menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan email ini.');
        });
    }
}
