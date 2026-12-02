<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\EmployeeInvitationNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\OwnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthEmailVerificationAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function extractInvitationActionUrl(EmployeeInvitationNotification $notification, User $user): string
    {
        $mail = $notification->toMail($user);

        return $mail->actionUrl;
    }

    private function extractVerificationActionUrl(VerifyEmailNotification $notification, User $user): string
    {
        $mail = $notification->toMail($user);

        return $mail->actionUrl;
    }

    private function extractResetActionUrl(ResetPasswordNotification $notification, User $user): string
    {
        $mail = $notification->toMail($user);

        return $mail->actionUrl;
    }

    public function test_rule_1_new_customer_must_verify_email_before_login(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'username' => 'pelanggan_baru',
            'email' => 'PelangganBaru@Example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        $customer = User::where('username', 'pelanggan_baru')->firstOrFail();
        $this->assertSame('customer', $customer->role);
        $this->assertSame('pelangganbaru@example.com', $customer->email);
        $this->assertNull($customer->email_verified_at);
        $this->assertTrue($customer->requires_email_verification);

        Notification::assertSentTo($customer, VerifyEmailNotification::class, function ($notification) use ($customer) {
            $verifyUrl = $this->extractVerificationActionUrl($notification, $customer);

            // Sebelum verifikasi, login harus ditolak.
            $blockedLogin = $this->from(route('login'))->post(route('login.process'), [
                'username' => 'pelanggan_baru',
                'password' => 'Password123!',
            ]);
            $blockedLogin->assertRedirect(route('login'));
            $blockedLogin->assertSessionHasErrors('username');
            $this->assertGuest();

            // Klik link verifikasi dari email.
            $verifyResponse = $this->get($verifyUrl);
            $verifyResponse->assertRedirect(route('login'));

            return true;
        });

        $customer->refresh();
        $this->assertNotNull($customer->email_verified_at);
        $this->assertFalse($customer->requires_email_verification);

        // Setelah verifikasi, login berhasil.
        $loginResponse = $this->post(route('login.process'), [
            'username' => 'pelanggan_baru',
            'password' => 'Password123!',
        ]);
        $loginResponse->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_rule_2_new_employee_invited_by_owner_sets_password_and_verifies_email_before_login(): void
    {
        Notification::fake();

        $this->seed(OwnerSeeder::class);
        $primaryOwner = User::where('username', 'owner')->firstOrFail();

        $this->actingAs($primaryOwner);

        $createResponse = $this->post(route('owner.employees.store'), [
            'name' => 'Kasir Baru',
            'username' => 'kasir_baru',
            'email' => 'kasir.baru@example.com',
            'phone' => '081298765432',
        ]);

        $createResponse->assertSessionHas('success');

        $employee = User::where('username', 'kasir_baru')->firstOrFail();
        $this->assertSame('cashier', $employee->role);
        $this->assertTrue($employee->requires_email_verification);
        $this->assertNull($employee->email_verified_at);
        $this->assertNull($employee->invitation_accepted_at);
        $this->assertTrue($employee->hasPendingInvitation());

        $invitationUrl = null;
        Notification::assertSentTo($employee, EmployeeInvitationNotification::class, function ($notification) use ($employee, &$invitationUrl) {
            $invitationUrl = $this->extractInvitationActionUrl($notification, $employee);
            return true;
        });

        $this->assertNotNull($invitationUrl);

        // Logout owner untuk simulasi pegawai membuka link dari email.
        auth()->logout();

        $showForm = $this->get($invitationUrl);
        $showForm->assertOk();
        $showForm->assertSee('Buat Password Akun');

        // Ekstrak signed POST action URL dari halaman undangan.
        $content = $showForm->getContent();
        preg_match('/action="([^"]+)"/', $content, $matches);
        $submitUrl = html_entity_decode($matches[1]);

        $acceptResponse = $this->post($submitUrl, [
            'password' => 'KasirBaru123!',
            'password_confirmation' => 'KasirBaru123!',
        ]);
        $acceptResponse->assertRedirect(route('login'));

        $employee->refresh();
        $this->assertNotNull($employee->email_verified_at);
        $this->assertNotNull($employee->invitation_accepted_at);
        $this->assertFalse($employee->requires_email_verification);
        $this->assertTrue(Hash::check('KasirBaru123!', $employee->password));

        // Token undangan tidak bisa dipakai ulang.
        $reuseResponse = $this->get($invitationUrl);
        $reuseResponse->assertOk();
        $reuseResponse->assertSee('Akun Sudah Diaktivasi');

        // Pegawai bisa login menggunakan password baru.
        $loginResponse = $this->post(route('login.process'), [
            'username' => 'kasir_baru',
            'password' => 'KasirBaru123!',
        ]);
        $loginResponse->assertRedirect(route('cashier.dashboard'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_rule_3_additional_owner_created_by_authorized_owner_must_verify_email(): void
    {
        Notification::fake();

        $this->seed(OwnerSeeder::class);
        $primaryOwner = User::where('username', 'owner')->firstOrFail();

        // Non-owner tidak boleh membuat owner tambahan.
        $customer = User::forceCreate([
            'name' => 'Customer Biasa',
            'username' => 'cust_biasa',
            'email' => 'cust.biasa@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('owner.owners.store'), [
                'name' => 'Owner Palsu',
                'username' => 'owner_palsu',
                'email' => 'palsu@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertForbidden();

        // Owner berwenang membuat Owner tambahan.
        $this->actingAs($primaryOwner)
            ->post(route('owner.owners.store'), [
                'name' => 'Owner Kedua',
                'username' => 'owner_kedua',
                'email' => 'owner2@example.com',
                'phone' => '0811111111',
                'password' => 'OwnerDua123!',
                'password_confirmation' => 'OwnerDua123!',
            ])
            ->assertSessionHas('success');

        $secondOwner = User::where('username', 'owner_kedua')->firstOrFail();
        $this->assertSame('owner', $secondOwner->role);
        $this->assertFalse($secondOwner->is_primary_owner);
        $this->assertTrue($secondOwner->requires_email_verification);
        $this->assertNull($secondOwner->email_verified_at);

        auth()->logout();

        // Sebelum verifikasi, Owner tambahan ditolak login.
        $this->from(route('login'))->post(route('login.process'), [
            'username' => 'owner_kedua',
            'password' => 'OwnerDua123!',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('username');
        $this->assertGuest();

        // Verifikasi email Owner tambahan.
        Notification::assertSentTo($secondOwner, VerifyEmailNotification::class, function ($notification) use ($secondOwner) {
            $url = $this->extractVerificationActionUrl($notification, $secondOwner);
            $this->get($url)->assertRedirect(route('login'));
            return true;
        });

        $secondOwner->refresh();
        $this->assertNotNull($secondOwner->email_verified_at);
        $this->assertFalse($secondOwner->requires_email_verification);

        // Setelah verifikasi, Owner tambahan dapat login.
        $this->post(route('login.process'), [
            'username' => 'owner_kedua',
            'password' => 'OwnerDua123!',
        ])->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($secondOwner);
    }

    public function test_rule_4_first_owner_can_login_without_verification_and_update_verify_email(): void
    {
        Notification::fake();

        $this->seed(OwnerSeeder::class);
        $primaryOwner = User::where('username', 'owner')->firstOrFail();

        $this->assertNull($primaryOwner->email_verified_at);
        $this->assertFalse($primaryOwner->requires_email_verification);
        $this->assertTrue($primaryOwner->isPrimaryOwner());

        // Owner pertama tetap dapat login tanpa verifikasi email.
        $this->post(route('login.process'), [
            'username' => 'owner',
            'password' => 'OwnerLS2026!',
        ])->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($primaryOwner);

        // Melihat anjuran pembaruan & verifikasi email di dashboard.
        $dashboard = $this->get(route('owner.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Perbarui & Verifikasi Email', false);

        // Memperbarui email aktif dan menerima link verifikasi tanpa terblokir.
        $this->put(route('owner.profile.update'), [
            'name' => $primaryOwner->name,
            'username' => $primaryOwner->username,
            'email' => 'owner.aktif@example.com',
            'phone' => $primaryOwner->phone,
        ])->assertRedirect(route('owner.profile.index'));

        $primaryOwner->refresh();
        $this->assertSame('owner.aktif@example.com', $primaryOwner->email);
        $this->assertNull($primaryOwner->email_verified_at);
        $this->assertFalse($primaryOwner->requires_email_verification);

        Notification::assertSentTo($primaryOwner, VerifyEmailNotification::class, function ($notification) use ($primaryOwner) {
            $url = $this->extractVerificationActionUrl($notification, $primaryOwner);
            $this->get($url)->assertRedirect(route('owner.dashboard'));
            return true;
        });

        $primaryOwner->refresh();
        $this->assertNotNull($primaryOwner->email_verified_at);
    }

    public function test_rule_5_legacy_accounts_login_normally_and_data_preserved(): void
    {
        $legacyCustomer = User::forceCreate([
            'name' => 'Customer Lama',
            'username' => 'cust_lama',
            'email' => null,
            'email_verified_at' => null,
            'requires_email_verification' => false,
            'phone' => '081200000001',
            'password' => Hash::make('PasswordLama1!'),
            'role' => 'customer',
            'stamps' => 7,
            'free_wash_balance' => 2,
            'is_active' => true,
        ]);

        $legacyCashier = User::forceCreate([
            'name' => 'Kasir Lama',
            'username' => 'kasir_lama',
            'email' => 'kasirlama@example.com',
            'email_verified_at' => null,
            'requires_email_verification' => false,
            'password' => Hash::make('PasswordLama2!'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        // Customer lama login tanpa verifikasi ulang dan reward tetap utuh.
        $this->post(route('login.process'), [
            'username' => 'cust_lama',
            'password' => 'PasswordLama1!',
        ])->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($legacyCustomer);

        $legacyCustomer->refresh();
        $this->assertSame('customer', $legacyCustomer->role);
        $this->assertSame(7, $legacyCustomer->stamps);
        $this->assertSame(2, $legacyCustomer->free_wash_balance);

        $this->post(route('logout'));

        // Pegawai lama login tanpa verifikasi ulang.
        $this->post(route('login.process'), [
            'username' => 'kasir_lama',
            'password' => 'PasswordLama2!',
        ])->assertRedirect(route('cashier.dashboard'));
        $this->assertAuthenticatedAs($legacyCashier);
    }

    public function test_forgot_and_reset_password_via_email_works_for_customer_employee_and_owner(): void
    {
        Notification::fake();

        $customer = User::forceCreate([
            'name' => 'Cust Reset',
            'username' => 'cust_reset',
            'email' => 'cust.reset@example.com',
            'email_verified_at' => now(),
            'requires_email_verification' => false,
            'password' => Hash::make('OldPass123!'),
            'role' => 'customer',
            'stamps' => 5,
            'free_wash_balance' => 1,
            'is_active' => true,
        ]);

        $cashier = User::forceCreate([
            'name' => 'Kasir Reset',
            'username' => 'kasir_reset',
            'email' => 'kasir.reset@example.com',
            'email_verified_at' => null, // akun lama tetap bisa reset password via email
            'requires_email_verification' => false,
            'password' => Hash::make('OldPass123!'),
            'role' => 'cashier',
            'is_active' => true,
        ]);

        $owner = User::forceCreate([
            'name' => 'Owner Reset',
            'username' => 'owner_reset',
            'email' => 'owner.reset@example.com',
            'email_verified_at' => now(),
            'requires_email_verification' => false,
            'password' => Hash::make('OldPass123!'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        foreach ([$customer, $cashier, $owner] as $user) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertSessionHas('status');

            Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
                $resetUrl = $this->extractResetActionUrl($notification, $user);

                $this->get($resetUrl)->assertOk();

                $this->post(route('password.update'), [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'NewPassword999!',
                    'password_confirmation' => 'NewPassword999!',
                ])->assertRedirect(route('login'));

                return true;
            });

            $originalRole = $user->role;
            $user->refresh();
            $this->assertTrue(Hash::check('NewPassword999!', $user->password));
            $this->assertSame($originalRole, $user->role);
        }

        // Pastikan stamp & reward customer tidak berubah setelah reset password.
        $customer->refresh();
        $this->assertSame(5, $customer->stamps);
        $this->assertSame(1, $customer->free_wash_balance);
    }

    public function test_unverified_customer_cannot_bypass_verification_via_password_reset(): void
    {
        Notification::fake();

        $unverified = User::forceCreate([
            'name' => 'Belum Verif',
            'username' => 'belum_verif',
            'email' => 'belum.verif@example.com',
            'email_verified_at' => null,
            'requires_email_verification' => true,
            'password' => Hash::make('OldPass123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->post(route('password.email'), ['email' => $unverified->email])
            ->assertSessionHasErrors('email');

        Notification::assertNotSentTo($unverified, ResetPasswordNotification::class);
    }
}
